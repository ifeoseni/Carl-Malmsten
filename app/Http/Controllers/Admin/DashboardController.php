<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Support\Booking;
use App\Support\Secrets;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Nothing is read that the signed-in account may not see.
        $user = $request->user();
        $bookings = $user->allows('appointments');

        return view('admin.dashboard', [
            'pages' => $user->allows('content') ? Page::orderByDesc('updated_at')->limit(5)->get() : collect(),
            'upcoming' => $bookings ? Appointment::where('status', 'booked')->where('ends_at', '>=', now())->orderBy('starts_at')->limit(5)->get() : collect(),
            'unpaid' => $bookings ? Appointment::where('status', '!=', 'cancelled')->whereIn('payment_status', ['unpaid', 'part_paid'])->count() : 0,
            'health' => $user->isOwner() ? $this->health() : [],
        ]);
    }

    /** Sends one message to the signed-in owner and says plainly whether it left. */
    public function testEmail(Request $request)
    {
        if (! $this->emailSetUp()) {
            return back()->withErrors(['email' => 'Email is not set up yet: messages are only written to a log on the server.']);
        }

        try {
            Mail::raw('This is a test from your website. Email is working.', fn ($m) => $m->to($request->user()->email)->subject('Website email test'));
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['email' => 'The test email could not be sent. Check the mail settings.']);
        }

        return back()->with('success', 'Test email sent to '.$request->user()->email.'.');
    }

    private function emailSetUp(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    /** @return list<array{string, bool, string}> what it is, whether it is fine, and where to fix it */
    private function health(): array
    {
        $ago = fn (?string $at) => $at ? CarbonImmutable::parse($at)->diffForHumans() : null;
        $seen = SiteSetting::get('scheduler_seen');
        $backup = SiteSetting::get('backup_last');
        $failed = SiteSetting::get('outside_failed');
        $error = SiteSetting::get('backup_error');
        $every = max(1, (int) (SiteSetting::get('backup_every') ?: 1));
        if (! $error && $backup && CarbonImmutable::parse($backup)->lt(now()->subDays($every + 1))) {
            $error = 'The last backup was '.$ago($backup).', longer ago than you chose.';
        }

        return array_values(array_filter([
            [Booking::enabled() ? 'Online booking is on.' : 'Online booking is off.', Booking::enabled(), route('admin.booking')],
            [$this->emailSetUp() ? 'Email is set up.' : 'Email is not set up, so clients get no confirmations or reminders.', $this->emailSetUp(), route('admin.booking')],
            ...(SiteSetting::get('mail_failed_at') ? [['An email could not be sent '.$ago(SiteSetting::get('mail_failed_at')).'. Check the mail settings.', false, route('admin.booking')]] : []),
            ...(Secrets::get('backup_password') ? [] : [['Backups hold client details and are not encrypted: set a backup password.', false, route('admin.backups')]]),
            [$seen && CarbonImmutable::parse($seen)->gt(now()->subMinutes(15)) ? 'Automatic tasks are running.' : 'Automatic tasks are not running'.($seen ? ' (last seen '.$ago($seen).')' : '').', so reminders, calendar updates and backups are paused.',
                $seen && CarbonImmutable::parse($seen)->gt(now()->subMinutes(15)), route('admin.backups')],
            [$error ?: ($backup ? 'Last backup '.$ago($backup).'.' : 'No backup has been made yet.'), ! $error && (bool) $backup, route('admin.backups')],
            $failed ? [$failed.' could not be read just now. It is tried again automatically.', false, route('admin.appointments')] : null,
        ]));
    }
}
