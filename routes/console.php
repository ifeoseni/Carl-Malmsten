<?php

use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Backup;
use App\Support\Booking;
use App\Support\ExampleData;
use App\Support\Imagery;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

// Needs GEMINI_API_KEY in .env. Makes paid API calls: one per picture.
Artisan::command('site:images {slots?* : Which pictures to make} {--from= : Use files from this folder (named after the slot) instead of Gemini} {--force : Replace existing pictures}', function () {
    $all = config('imagery.slots');
    $slots = $this->argument('slots') ?: array_keys($all);
    $key = config('services.gemini.key');

    if (! $this->option('from') && ! $key) {
        $this->error('Add GEMINI_API_KEY=your-key to .env first.');

        return 1;
    }

    foreach ($slots as $slot) {
        if (! isset($all[$slot])) {
            $this->error("Unknown picture: $slot");

            return 1;
        }

        if (Imagery::exists($slot) && ! $this->option('force')) {
            $this->line("$slot: already made (use --force to replace)");

            continue;
        }

        if ($folder = $this->option('from')) {
            $file = collect(File::glob(rtrim($folder, '/\\')."/$slot.{jpg,jpeg,png,webp}", GLOB_BRACE))->first();
            if (! $file) {
                $this->warn("$slot: no file in that folder");

                continue;
            }
            $bytes = File::get($file);
        } else {
            $response = Http::withHeaders(['x-goog-api-key' => $key, 'Api-Revision' => '2026-05-20'])->timeout(180)
                ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                    'model' => config('services.gemini.image_model'),
                    'input' => $all[$slot]['prompt'],
                    'response_format' => ['type' => 'image', 'aspect_ratio' => '16:9', 'image_size' => '2K'],
                ]);
            $data = collect($response->json('steps', []))->flatMap(fn ($step) => $step['content'] ?? [])
                ->firstWhere('type', 'image')['data'] ?? null;

            if (! $data) {
                $this->error("$slot: Gemini returned no picture (HTTP {$response->status()}) ".$response->json('error.message'));

                return 1;
            }
            $bytes = base64_decode($data);
        }

        Imagery::save($slot, $bytes);
        $this->info("$slot: saved ".config("imagery.slots.$slot.file").' in '.count(Imagery::SIZES).' sizes');
    }

    return 0;
})->purpose('Create the atmosphere pictures and their screen sizes');

// For a lost password or phone, run on the server after the owner approves. Never changes content.
Artisan::command('site:admin-reset {email}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error('No administrator has that email.');

        return 1;
    }

    $password = Str::password(20, symbols: false);
    $user->forceFill(['password' => $password, 'two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null, 'two_factor_step' => 0, 'remember_token' => null])->save();

    $this->info("Temporary password: $password");
    $this->line('Give it to the owner privately. They must change it and set up two-step sign-in again.');

    return 0;
})->purpose('Restore an administrator who lost their password or phone');

Artisan::command('site:backup {--scheduled : Only when the chosen interval has passed, then email it}', function () {
    if ($this->option('scheduled') && ! Backup::due()) {
        return 0;
    }

    try {
        $path = Backup::make();
    } catch (Throwable $e) {
        report($e);
        SiteSetting::set('backup_error', 'The last backup could not be made. Check that the server has free disk space.', 'backup');
        $this->error('The backup could not be made.');

        return 1;
    }
    $this->info('Backup written to '.$path);

    if ($this->option('scheduled')) {
        SiteSetting::set('backup_last', now()->toIso8601String(), 'backup');
        SiteSetting::set('backup_error', null, 'backup');

        if (SiteSetting::get('backup_email')) {
            try {
                retry(3, fn () => Backup::email($path), 5000);
                SiteSetting::set('backup_error', null, 'backup');
                $this->info('Backup emailed.');
            } catch (Throwable $e) {
                report($e);
                SiteSetting::set('backup_error', 'The last backup was saved but could not be emailed. Download it from this page and check the email settings.', 'backup');
                $this->error('The backup was saved but could not be emailed.');

                return 1;
            }
        }
    }

    return 0;
})->purpose('Back up content, bookings, pictures and videos');

Artisan::command('site:restore {file : A backup zip} {--force} {--password= : The password of that backup, if it differs from the current one}', function (string $file) {
    if (! File::exists($file)) {
        $this->error('No such file: '.$file);

        return 1;
    }

    if (! $this->option('force') && ! $this->confirm('Replace all current website content and bookings with this backup?')) {
        return 1;
    }

    Backup::restore($file, $this->option('password'));
    $this->info('Restored.');

    return 0;
})->purpose('Restore from a backup zip');

// Run on the server after a deploy: how fast it answers, and whether files are compressed and kept by browsers.
Artisan::command('site:speed {url? : Defaults to APP_URL}', function (?string $url = null) {
    $base = rtrim($url ?: config('app.url'), '/');
    $rows = [];
    $slow = false;

    foreach (['/', '/resources', '/admin/login'] as $path) {
        $times = [];
        for ($i = 0; $i < 5; $i++) {
            $response = Http::timeout(20)->get($base.$path);
            $times[] = (int) round(($response->handlerStats()['starttransfer_time'] ?? 0) * 1000);
        }
        sort($times);
        $slow = $slow || $times[2] > 300;
        $rows[] = [$path, $response->status(), $times[2].' ms'];
    }
    $this->table(['Page', 'Status', 'First byte (middle of 5)'], $rows);

    $files = [];
    $unready = false;
    foreach (['/css/site.css?v=1', '/vendor/toastui/editor.min.js?v=1', '/vendor/toastui/editor.min.css?v=1'] as $path) {
        $response = Http::withOptions(['decode_content' => false])->withHeaders(['Accept-Encoding' => 'gzip, br'])->get($base.$path);
        $packed = $response->header('Content-Encoding');
        $kept = $response->header('Cache-Control');
        $unready = $unready || ! $packed || ! str_contains($kept, 'max-age');
        $files[] = [$path, (int) round(strlen($response->body()) / 1024).' KB', $packed ?: 'NOT compressed', $kept ?: 'NOT cached'];
    }
    $this->table(['File', 'Sent', 'Compression', 'Browser cache'], $files);

    if ($slow) {
        $this->warn('Pages are slow to answer: check that OPcache is on and run php artisan optimize.');
    }
    if ($unready) {
        $this->warn('Set compression and cache times on the web server (docs/LAUNCH.md).');
    }

    return $slow || $unready ? 1 : 0;
})->purpose('Measure server speed, compression and browser caching');

Artisan::command('booking:example', function () {
    ExampleData::fill();
    $this->info('Example sessions, hours and e-transfer wording added where there was none. Replace them in Booking Setup.');
})->purpose('Add made-up booking data for testing');

Schedule::command('site:backup --scheduled')->hourly();
Schedule::call(fn () => Booking::housekeeping())->everyFiveMinutes()->name('booking-reminders')->withoutOverlapping(10); // a killed run frees itself in ten minutes
