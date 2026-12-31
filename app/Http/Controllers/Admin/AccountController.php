<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Who may sign in, and how much of the admin they see. Only the owner gets here, and every change
 * asks for the owner's password. Nobody can change or remove their own account here, so there is
 * always at least one owner.
 */
class AccountController extends Controller
{
    public function index()
    {
        return view('admin.accounts', ['users' => User::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'current_password' => 'required|current_password',
        ]);

        // Nobody ever knows this password: the new person chooses their own from the emailed link.
        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => Str::random(48)]);
        $user->forceFill(['role' => $data['role']])->save();

        return $this->invite($user);
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403);
        $data = $request->validate([
            'role' => ['required_without:invite', Rule::in(array_keys(User::ROLES))],
            'current_password' => 'required|current_password',
        ]);

        if ($request->boolean('invite')) {
            return $this->invite($user);
        }

        $user->forceFill(['role' => $data['role']])->save();

        return back()->with('success', $user->name.' is now: '.User::ROLES[$data['role']][0].'.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403);
        $request->validate(['current_password' => 'required|current_password']);

        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();

        return back()->with('success', $user->name.' can no longer sign in.');
    }

    private function invite(User $user)
    {
        $sent = false;

        if (! in_array(config('mail.default'), ['log', 'array', null], true)) {
            try {
                $sent = Password::sendResetLink(['email' => $user->email]) === Password::RESET_LINK_SENT;
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $sent
            ? back()->with('success', 'Account ready. '.$user->email.' has been emailed a link to choose a password. It works for one hour.')
            : back()->withErrors(['email' => 'The account is saved, but the invitation email was not sent. Once email works, press "Send sign-in link", or they can use "Forgot your password?".']);
    }
}
