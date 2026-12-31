<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function challenge(Request $request)
    {
        return $this->pending($request) ? view('admin.auth.two-factor') : redirect()->route('admin.login');
    }

    public function verify(Request $request)
    {
        $code = str_replace(' ', '', (string) $request->validate(['code' => 'required|string|max:40'])['code']);
        $user = $this->pending($request);

        if (! $user) {
            return redirect()->route('admin.login');
        }

        $recovery = $user->two_factor_recovery ?? [];

        if ($step = Totp::verify($user->two_factor_secret, $code, $user->two_factor_step)) {
            $user->forceFill(['two_factor_step' => $step])->save();
        } elseif (in_array($recoveryCode = Str::lower($code), $recovery, true)) {
            $user->forceFill(['two_factor_recovery' => array_values(array_diff($recovery, [$recoveryCode]))])->save();
        } else {
            throw ValidationException::withMessages(['code' => 'That code is not valid. Try the newest code from your app.']);
        }

        Auth::login($user, (bool) $request->session()->get('mfa.remember'));
        $request->session()->forget('mfa');
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    /** Who has given the right password in the last ten minutes and still owes a code. */
    private function pending(Request $request): ?User
    {
        if (now()->timestamp - (int) $request->session()->get('mfa.at') > 600) {
            $request->session()->forget('mfa');
        }

        return User::find($request->session()->get('mfa.user'));
    }

    /** Start set-up: a new secret that only counts once a code confirms it. */
    public function enable(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password']);
        abort_if($request->user()->two_factor_confirmed_at !== null, 403);
        // Sessions and "remember me" cookies from before two-step sign-in stop working.
        Auth::logoutOtherDevices($request->input('current_password'));
        $request->user()->forceFill(['two_factor_secret' => Totp::secret()])->save();

        return redirect()->route('admin.profile');
    }

    public function confirm(Request $request)
    {
        $user = $request->user();
        $code = str_replace(' ', '', (string) $request->validate(['code' => 'required|string'])['code']);
        $step = $user->two_factor_secret ? Totp::verify($user->two_factor_secret, $code) : null;

        if (! $step) {
            throw ValidationException::withMessages(['code' => 'That code is not valid. Try the newest code from your app.']);
        }

        $codes = collect(range(1, 8))->map(fn () => Str::lower(Str::random(10)))->all();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_step' => $step, 'two_factor_recovery' => $codes])->save();

        return redirect()->route('admin.profile')->with('success', 'Two-step sign-in is on.')->with('recovery_codes', $codes);
    }

    public function disable(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password']);
        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null, 'two_factor_step' => 0])->save();

        return redirect()->route('admin.profile')->with('success', 'Two-step sign-in is off.');
    }
}
