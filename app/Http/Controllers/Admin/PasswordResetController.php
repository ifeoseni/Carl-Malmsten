<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as Rules;

/** A forgotten password, reset by emailed link. Two-step sign-in still applies afterwards. */
class PasswordResetController extends Controller
{
    public function request()
    {
        return view('admin.auth.password');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        // Sent after the reply, so the wait does not reveal whether the address has an account.
        $email = $request->only('email');
        defer(function () use ($email) {
            Password::sendResetLink($email);
        });

        // The same answer either way, so nobody can find out which addresses have an account.
        return back()->with('status', 'If that address has an account, a reset link is on its way. It works for one hour.');
    }

    public function edit(Request $request, string $token)
    {
        return view('admin.auth.password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', Rules::min(8)]]);

        $status = Password::reset($data + ['password_confirmation' => $request->input('password_confirmation')], function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('admin.login')->with('status', 'Password changed. Sign in with the new one.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'That link is no longer valid. Ask for a new one.']);
    }
}
