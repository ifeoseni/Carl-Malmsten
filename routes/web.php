<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BookingSetupController;
use App\Http\Controllers\Admin\CustomizeController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\AllowArea;
use App\Http\Middleware\RequireMfa;
use App\Support\Content;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Public site: read-only, so no session or cookies are set for visitors.
Route::withoutMiddleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
    ->controller(SiteController::class)
    ->group(function () {
        Route::get('/', 'home')->name('home');
        Route::get('/individual-counselling', 'service')->defaults('service', 'individual')->name('individual');
        Route::get('/couples-counselling', 'service')->defaults('service', 'couples')->name('couples');
        Route::get('/mens-counselling', 'service')->defaults('service', 'men')->name('men');
        Route::get('/about', 'about')->name('about');
        Route::get('/fees-booking', 'fees')->name('fees');
        Route::get('/privacy', 'privacy')->name('privacy');
        // POST so that search engines and link previews never open a payment page.
        Route::post('/pay', 'pay')->middleware('throttle:6,1,pay')->name('pay');
        Route::get('/terms', 'terms')->name('terms');

        // Landing pages: MensWork funnel, and programs for other topics. Nothing is public until published.
        Route::get('/menswork/{slug}', 'landing')->name('landing');
        Route::get('/programs/{slug}', 'landing')->name('program');
        Route::get('/resources', 'resources')->name('resources');
        Route::get('/resources/{slug}', 'resource')->name('resources.show');

        Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
        Route::get('/robots.txt', 'robots');
        Route::get('/llms.txt', 'llms');
        Route::get('/llms-full.txt', 'llmsFull');
        Route::get('/ai.txt', 'ai');
    });

// Booking needs a session for form protection, so it sits outside the cookie-free group above.
Route::controller(BookingController::class)->group(function () {
    Route::get('/book', 'index')->name('book');
    Route::post('/book', 'store')->middleware('throttle:8,10,book')->name('book.store');
    Route::get('/book/{reference}/{token}', 'manage')->name('book.manage');
    Route::get('/book/{reference}/{token}/calendar.ics', [BookingController::class, 'calendar'])->name('book.calendar');
    Route::post('/book/{reference}/{token}/cancel', 'cancel')->middleware('throttle:6,1,book-change')->name('book.cancel');
    Route::post('/book/{reference}/{token}/move', 'reschedule')->middleware('throttle:6,1,book-change')->name('book.reschedule');
    Route::post('/book/{reference}/{token}/pay', 'pay')->middleware('throttle:6,1,book-pay')->name('book.pay');
});
// Square signs this request itself, so it carries no session or CSRF token.
Route::post('/webhooks/square', [BookingController::class, 'webhook'])
    ->withoutMiddleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
    ->name('square.webhook');

Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('admin.login.submit');
Route::controller(PasswordResetController::class)->middleware('guest')->group(function () {
    Route::get('/admin/forgot', 'request')->name('password.request');
    Route::post('/admin/forgot', 'email')->middleware('throttle:5,10,password')->name('password.email');
    Route::get('/admin/reset/{token}', 'edit')->name('password.reset');
    Route::post('/admin/reset', 'update')->middleware('throttle:6,10,password-reset')->name('password.update');
});
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');
Route::get('/admin/two-factor', [TwoFactorController::class, 'challenge'])->name('admin.two-factor');
Route::post('/admin/two-factor', [TwoFactorController::class, 'verify'])->middleware('throttle:two-factor')->name('admin.two-factor.verify');

foreach (config('redirects', []) as $from => $to) {
    Route::permanentRedirect($from, $to);
}

Route::get('/login', fn () => redirect()->route('admin.login'))->name('login');

// auth.session signs out other sessions once the password hash changes.
Route::middleware(['auth', 'auth.session', RequireMfa::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware(AllowArea::class.':appointments')->group(function () {
        Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
        Route::put('/appointments/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update');
    });

    Route::middleware(AllowArea::class.':content')->group(function () {
        Route::get('/customize', [CustomizeController::class, 'index'])->name('customize');
        Route::post('/customize/{tab}', [CustomizeController::class, 'update'])->name('customize.update');

        Route::get('/menus', [MenuController::class, 'index'])->name('menus');
        Route::post('/menus', [MenuController::class, 'save'])->name('menus.save');

        Route::get('/services', [ServiceController::class, 'index'])->name('services');
        Route::post('/services', [ServiceController::class, 'save'])->name('services.save');

        Route::post('/pages/images', [PageController::class, 'image'])->name('pages.images');
        Route::post('/pages/videos', [PageController::class, 'video'])->name('pages.videos');
        Route::get('/pages/{page}/preview', [PageController::class, 'preview'])->name('pages.preview');
        Route::resource('pages', PageController::class)->except('show');
    });

    Route::middleware(AllowArea::class.':owner')->group(function () {
        Route::post('/test-email', [DashboardController::class, 'testEmail'])->middleware('throttle:5,10,test-email')->name('test-email');

        Route::get('/booking', [BookingSetupController::class, 'show'])->name('booking');
        Route::post('/booking/example', [BookingSetupController::class, 'example'])->name('booking.example');
        Route::put('/booking', [BookingSetupController::class, 'update'])->name('booking.update');

        Route::get('/backups', [BackupController::class, 'show'])->name('backups');
        Route::put('/backups', [BackupController::class, 'update'])->middleware('throttle:10,1,backups')->name('backups.update');
        Route::post('/backups', [BackupController::class, 'create'])->name('backups.create');
        Route::get('/backups/{file}', [BackupController::class, 'download'])->name('backups.download');
        Route::post('/backups/restore', [BackupController::class, 'restore'])->middleware('throttle:5,1,restore')->name('backups.restore');

        // 404 unless STRIPE_PAYMENTS is turned on (config/payments.php).
        Route::get('/payments', [PaymentController::class, 'show'])->name('payments');
        Route::put('/payments', [PaymentController::class, 'update'])->middleware('throttle:10,1')->name('payments.update');

        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts');
        Route::post('/accounts', [AccountController::class, 'store'])->middleware('throttle:10,10,accounts')->name('accounts.store');
        Route::put('/accounts/{user}', [AccountController::class, 'update'])->middleware('throttle:10,10,accounts')->name('accounts.update');
        Route::delete('/accounts/{user}', [AccountController::class, 'destroy'])->middleware('throttle:10,10,accounts')->name('accounts.destroy');

        Route::get('/export', fn () => response()->streamDownload(fn () => print (Content::toJson()), 'website-content-'.now()->format('Y-m-d').'.json', ['Content-Type' => 'application/json']))->name('export');
    });

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::post('/two-factor/enable', [TwoFactorController::class, 'enable'])->name('mfa.enable');
    Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('mfa.confirm');
    Route::delete('/two-factor', [TwoFactorController::class, 'disable'])->name('mfa.disable');
});
