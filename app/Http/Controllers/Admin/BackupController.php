<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\Backup;
use App\Support\Secrets;
use Illuminate\Http\Request;
use Throwable;

class BackupController extends Controller
{
    public function show()
    {
        return view('admin.backups', ['files' => array_map('basename', Backup::all())]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'backup_email' => 'nullable|email|max:200',
            'backup_every' => 'required|integer|min:1|max:90',
            'backup_hour' => 'required|integer|min:0|max:23',
            'password' => 'nullable|string|min:12|max:100',
            'current_password' => 'required|current_password',
        ]);

        if (! empty($data['password'])) {
            Secrets::set('backup_password', $data['password']);
        }
        if (! empty($data['backup_email']) && ! Secrets::get('backup_password')) {
            return back()->withErrors(['password' => 'Choose a backup password before backups can be emailed.']);
        }
        foreach (['backup_email', 'backup_every', 'backup_hour'] as $key) {
            SiteSetting::set($key, isset($data[$key]) ? (string) $data[$key] : null, 'backup');
        }

        return back()->with('success', 'Backup settings saved.');
    }

    public function create(Request $request)
    {
        try {
            $path = Backup::make();
            if ($request->boolean('email')) {
                Backup::email($path);
            }
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['backup' => 'The backup did not finish: '.$e->getMessage()]);
        }

        return back()->with('success', $request->boolean('email') ? 'Backup made and emailed.' : 'Backup made.');
    }

    public function download(string $file)
    {
        return response()->download($this->path($file));
    }

    /** Replaces the site's content, so it asks for the password and keeps a copy of today first. */
    public function restore(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'file' => 'required_without:upload|nullable|string',
            'upload' => 'nullable|file|mimes:zip|max:102400',
            'backup_file_password' => 'nullable|string|max:100',
        ]);
        $path = $request->file('upload')?->getRealPath() ?? $this->path($request->input('file'));

        try {
            // Worked from a copy: making the safety backup may remove the oldest file on the server.
            $copy = tempnam(sys_get_temp_dir(), 'restore');
            copy($path, $copy);
            try {
                Backup::make(prefix: 'before-restore');
                Backup::restore($copy, $request->input('backup_file_password'));
            } finally {
                @unlink($copy);
            }
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['backup' => $e->getMessage()]);
        }

        return back()->with('success', 'Restored. A copy of what was there before is saved on the server.');
    }

    private function path(string $file): string
    {
        $path = collect(Backup::all())->first(fn ($p) => basename($p) === $file);
        abort_unless($path, 404);

        return $path;
    }
}
