<?php

namespace App\Http\Controllers\Mavira;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\Mavira\ResetPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * Forgot / reset password for care users. Uses Laravel's password broker (password_reset_tokens,
 * 60-minute tokens) with a Mavira Health email. Never says whether an email has an account.
 */
class PasswordResetController extends Controller
{
    public const SENT_MESSAGE = 'If an account exists for that email, we have sent a link to reset the password.';

    public function request(): View
    {
        return view('mavira.auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        // Throttled per address by the broker (auth.passwords.users.throttle) and per IP by the route.
        Password::broker('users')->sendResetLink(
            ['email' => $data['email']],
            function (User $user, string $token): void {
                $user->notify(new ResetPasswordNotification($token));
            },
        );

        return back()->with('status', self::SENT_MESSAGE);
    }

    public function edit(Request $request, string $token): View
    {
        return view('mavira.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::broker('users')->reset(
            $data,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This reset link is invalid or has expired. Please request a new one.']);
        }

        // Not logged in automatically: the next login still goes through two-factor if it is on.
        return redirect()->route('mavira.login')->with('status', 'Your password has been reset. Please log in.');
    }
}
