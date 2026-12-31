<?php

use App\Models\BookingService;
use App\Models\User;
use App\Support\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-01 12:00', 'UTC'));
    $this->owner = User::factory()->create();
    $this->assistant = User::factory()->create(['role' => 'bookings']);
    $this->editor = User::factory()->create(['role' => 'editor']);
    $service = BookingService::create(['name' => 'Session', 'minutes' => 50, 'price_cents' => 15000]);
    Booking::book($service, CarbonImmutable::parse('2027-01-04 09:00', Booking::timezone()), ['name' => 'Private Client', 'email' => 'p@example.com', 'phone' => null], byOwner: true);
});

/** Which levels besides the owner may use an admin route. Anything not listed is the owner's alone. */
function whoElse(string $name): array
{
    return match (true) {
        $name === 'admin.dashboard', str_starts_with($name, 'admin.profile'), str_starts_with($name, 'admin.mfa') => ['bookings', 'editor'],
        str_starts_with($name, 'admin.appointments') => ['bookings'],
        (bool) preg_match('/^admin\.(customize|services|menus|pages)/', $name) => ['editor'],
        default => [],
    };
}

test('every admin address is closed to the levels that should not have it', function () {
    $checked = 0;

    foreach (Route::getRoutes() as $route) {
        $name = (string) $route->getName();
        if (! str_starts_with($name, 'admin.') || preg_match('/^admin\.(login|logout|two-factor)/', $name)) {
            continue;
        }
        $url = '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());

        foreach (['bookings' => $this->assistant, 'editor' => $this->editor] as $role => $user) {
            if (! in_array($role, whoElse($name), true)) {
                $status = $this->actingAs($user)->call($route->methods()[0], $url)->status();
                expect([$name, $role, in_array($status, [403, 404], true)])->toBe([$name, $role, true]);
                $checked++;
            }
        }
    }

    expect($checked)->toBeGreaterThan(30);
});

test('each level sees its own dashboard and nothing private', function () {
    $this->actingAs($this->assistant)->get('/admin')->assertOk()->assertSee('Private Client')->assertDontSee('Backups')->assertDontSee('My website pages');
    $this->get(route('admin.appointments'))->assertOk();

    $this->actingAs($this->editor)->get('/admin')->assertOk()->assertDontSee('Private Client')->assertDontSee('awaiting payment')->assertSee('My website pages');
    $this->get(route('admin.pages.index'))->assertOk();
    $this->get(route('admin.customize', ['tab' => 'home']))->assertOk();
    $this->get(route('admin.customize', ['tab' => 'booking']))->assertNotFound();
    $this->post(route('admin.customize.update', 'booking'), [])->assertForbidden();
});

test('the owner adds a person who chooses their own password, changes their level and removes them', function () {
    Notification::fake();
    config(['mail.default' => 'smtp']);
    $this->actingAs($this->owner);

    $new = ['name' => 'Sam', 'email' => 'sam@example.com', 'role' => 'bookings'];
    $this->post(route('admin.accounts.store'), $new + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
    $this->post(route('admin.accounts.store'), $new + ['current_password' => 'password'])->assertSessionHasNoErrors();
    $sam = User::where('email', 'sam@example.com')->first();
    expect($sam->role)->toBe('bookings');
    Notification::assertSentTo($sam, ResetPassword::class);

    $this->get(route('admin.accounts'))->assertOk()->assertSee('sam@example.com');
    $this->put(route('admin.accounts.update', $sam), ['role' => 'editor', 'current_password' => 'password']);
    expect($sam->fresh()->role)->toBe('editor');
    $this->delete(route('admin.accounts.destroy', $sam), ['current_password' => 'password']);
    expect(User::find($sam->id))->toBeNull();

    $this->delete(route('admin.accounts.destroy', $this->owner), ['current_password' => 'password'])->assertForbidden();
    $this->put(route('admin.accounts.update', $this->owner), ['role' => 'editor', 'current_password' => 'password'])->assertForbidden();
});

test('nobody can raise their own level from their profile', function () {
    $this->actingAs($this->editor)->put(route('admin.profile.update'), ['name' => 'E', 'email' => 'e@example.com', 'role' => 'owner']);

    expect($this->editor->fresh()->role)->toBe('editor');
});
