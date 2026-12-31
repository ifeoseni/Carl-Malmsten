<?php

namespace App\Support;

use App\Mail\Notice;
use App\Models\Appointment;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

/**
 * One zip holds everything needed to rebuild the site's content: pages and settings,
 * booking records and every uploaded picture and video. With a backup password it is
 * AES-256 encrypted, which is required before anything is emailed.
 */
class Backup
{
    private const BOOKING = ['booking_services', 'availability_hours', 'blocked_periods', 'client_types', 'appointment_payments'];

    /** Gmail and most mailboxes refuse attachments much above this. */
    public const MAIL_LIMIT = 18 * 1024 * 1024;

    public static function folder(): string
    {
        return storage_path('app/backups');
    }

    /** @return list<string> newest first */
    public static function all(): array
    {
        return collect(File::glob(static::folder().'/{backup,before-restore}-*.zip', GLOB_BRACE))
            ->sortByDesc(fn ($p) => File::lastModified($p))->values()->all();
    }

    public static function make(bool $media = true, string $prefix = 'backup'): string
    {
        File::ensureDirectoryExists(static::folder());
        $path = static::folder().'/'.$prefix.'-'.now()->setTimezone(Booking::timezone())->format('Y-m-d_His').'.zip';
        $password = Secrets::get('backup_password');
        $booking = [];

        foreach (self::BOOKING as $table) {
            $booking[$table] = DB::table($table)->orderBy('id')->get()->all();
        }
        // Read through the model: names and emails are decrypted here, so a restore onto a new
        // server with a new APP_KEY still works. The zip password protects them.
        $booking['appointments'] = Appointment::orderBy('id')->get()->map(fn ($a) => array_merge($a->getAttributes(), ['name' => $a->name, 'email' => $a->email, 'phone' => $a->phone]))->all();

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The backup file could not be created.');
        }
        if ($password) {
            $zip->setPassword($password);
        }

        $add = function (string $name) use ($zip, $password) {
            if ($password) {
                $zip->setEncryptionName($name, ZipArchive::EM_AES_256);
            }
        };
        foreach (['content.json' => Content::toJson(), 'booking.json' => json_encode($booking, JSON_THROW_ON_ERROR)] as $name => $data) {
            $zip->addFromString($name, $data);
            $add($name);
        }

        foreach ($media ? static::mediaFolders() : [] as $prefix => $folder) {
            foreach (File::isDirectory($folder) ? File::allFiles($folder) : [] as $file) {
                $name = $prefix.str_replace('\\', '/', $file->getRelativePathname());
                $zip->addFile($file->getPathname(), $name);
                $add($name);
            }
        }

        if (! $zip->close()) {
            throw new RuntimeException('The backup file could not be written.');
        }

        // Copy backups off the server as well.
        // Each copy holds every picture and video, so only so many are kept.
        foreach (['backup' => 10, 'before-restore' => 3] as $kind => $keep) {
            collect(File::glob(static::folder()."/$kind-*.zip"))->sortDesc()->skip($keep)->each(fn ($old) => File::delete($old));
        }

        return $path;
    }

    /** Where the pictures and videos live: the owner's uploads, and the generated scene pictures. */
    private static function mediaFolders(): array
    {
        return ['uploads/' => storage_path('app/public/uploads'), 'scenes/' => public_path(config('imagery.dir'))];
    }

    public static function email(string $path): void
    {
        $to = SiteSetting::get('backup_email');

        if (! $to || ! Secrets::get('backup_password')) {
            throw new RuntimeException('Set a backup email address and a backup password first.');
        }

        $note = 'Your website backup is attached. Open it with your backup password.';
        $send = $path;
        $smaller = null;

        if (File::size($path) > self::MAIL_LIMIT) {
            $send = $smaller = static::make(media: false, prefix: 'email');
            $note = 'Your pictures and videos are too large to email, so the attached backup holds the database only. '
                .'Download the full backup from the website admin under Backups.';
        }

        try {
            if (File::size($send) > self::MAIL_LIMIT) {
                $send = null;
                $note = 'The backup is now too large to email. Download it from the website admin under Backups.';
            }
            Mail::to($to)->send(new Notice('Website backup '.now()->format('Y-m-d'), $note, $send));
        } finally {
            if ($smaller) {
                File::delete($smaller);
            }
        }
    }

    /** Whether the owner's chosen interval has passed. */
    public static function due(): bool
    {
        $every = max(1, (int) (SiteSetting::get('backup_every') ?: 1));
        $hour = (int) (SiteSetting::get('backup_hour') ?? 23);
        $local = now()->setTimezone(Booking::timezone());
        $last = SiteSetting::get('backup_last');

        return $local->hour >= $hour
            && (! $last || Carbon::parse($last)->setTimezone(Booking::timezone())->startOfDay()->diffInDays($local->copy()->startOfDay()) >= $every);
    }

    /** @param  string|null  $password  for a backup made under a different password, such as on another server */
    public static function restore(string $path, ?string $password = null): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('That file is not a backup zip. Nothing was changed.');
        }
        if ($password = $password ?: Secrets::get('backup_password')) {
            $zip->setPassword($password);
        }

        $content = $zip->getFromName('content.json');
        $booking = json_decode((string) $zip->getFromName('booking.json'), true);

        if ($content === false || ! is_array($booking)) {
            $zip->close();
            throw new InvalidArgumentException('The backup could not be read. Check the backup password. Nothing was changed.');
        }

        // Backups made before payments had their own record still carry them on the appointment.
        if (! isset($booking['appointment_payments'])) {
            $booking['appointment_payments'] = collect($booking['appointments'] ?? [])->filter(fn ($a) => in_array($a['payment_status'] ?? '', ['paid', 'refunded'], true))
                ->map(fn ($a) => [
                    'appointment_id' => $a['id'], 'method' => $a['payment_method'] ?? 'cash', 'external_id' => $a['square_payment_id'] ?? null,
                    'amount_cents' => (int) ($a['paid_cents'] ?? $a['price_cents'] ?? 0),
                    'refunded_cents' => $a['payment_status'] === 'refunded' ? (int) ($a['paid_cents'] ?? $a['price_cents'] ?? 0) : 0,
                    'paid_at' => Carbon::parse($a['paid_at'] ?? 'now')->format('Y-m-d H:i:s'),
                ])->values()->all();
        }

        // Checked before anything changes, so a restore cannot stop halfway.
        foreach (static::mediaFolders() as $folder) {
            File::ensureDirectoryExists($folder);
            if (! is_writable($folder)) {
                $zip->close();
                throw new RuntimeException('The server cannot write to '.$folder.'. Nothing was changed.');
            }
        }

        DB::transaction(function () use ($content, $booking) {
            app()->forgetInstance('booking.tiers');
            Content::restore($content);

            foreach (self::BOOKING as $table) {
                DB::table($table)->delete();
                foreach (array_chunk($booking[$table] ?? [], 50) as $rows) {
                    DB::table($table)->insert($rows);
                }
            }
            DB::table('appointments')->delete();
            foreach ($booking['appointments'] ?? [] as $row) {
                (new Appointment)->forceFill($row)->save(['timestamps' => false]);
            }
        });

        // Only known media folders, and never a name that could climb out of them.
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            $folders = static::mediaFolders();
            $prefix = strstr($name, '/', true).'/';

            if (! isset($folders[$prefix]) || str_contains($name, '..') || str_ends_with($name, '/')
                || ! preg_match('/\.(jpe?g|png|webp|gif|svg|ico|mp4|webm|pdf)$/i', $name)) {
                continue;
            }
            $data = $zip->getFromIndex($i);
            if ($data !== false) {
                File::ensureDirectoryExists(dirname($target = $folders[$prefix].'/'.substr($name, strlen($prefix))));
                File::put($target, $data);
            }
        }

        // A new server has the files but not yet the link that serves them.
        if (! file_exists(public_path('storage'))) {
            Artisan::call('storage:link');
        }
        $zip->close();
    }
}
