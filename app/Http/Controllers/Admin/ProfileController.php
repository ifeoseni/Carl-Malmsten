<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show()
    {
        return view('admin.profile', ['user' => Auth::user()]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
        ]);
        $old = $user->email;

        // Whoever holds the sign-in email can reset the password, so changing it is proven first.
        if (strcasecmp($old, $data['email']) !== 0) {
            $request->validate(['current_password' => 'required|current_password']);
        }
        $user->update($data);

        if (strcasecmp($old, $data['email']) !== 0) {
            DB::table('password_reset_tokens')->where('email', $old)->delete();
            Booking::notify($old, 'Your sign-in email was changed', 'The sign-in email of your website account was changed to '.$data['email'].'. If that was not you, contact the owner or your developer at once.');
        }

        return back()->with('success', 'Profile updated.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        Auth::user()->update(['password' => Hash::make($request->input('password'))]);
        Auth::logoutOtherDevices($request->input('password'));

        return back()->with('success', 'Password changed.');
    }
}
