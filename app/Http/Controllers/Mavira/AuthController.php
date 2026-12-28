<?php

namespace App\Http\Controllers\Mavira;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\Mavira\VerifyEmailNotification;
use App\Services\Mavira\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login / register / logout for the Mavira Health care app (/care). Separate from the ScanLink portal
 * login. Signing up creates an owner account; users only come in through an owner's invitation.
 */
class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('mavira.dashboard');
        }

        return view('mavira.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'mavira-login:'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (! Auth::validate($credentials)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        RateLimiter::clear($key);

        /** @var User $user */
        $user = Auth::getLastAttempted();

        // Two-factor on: the password alone does not log in. Park the user id and finish the
        // login on the code page (TwoFactorController::verifyChallenge).
        if (app(TwoFactor::class)->isEnabled($user)) {
            $request->session()->regenerate();
            $request->session()->put(TwoFactorController::PENDING_KEY, [
                'user_id' => $user->getKey(),
                'remember' => $request->boolean('remember'),
                'expires_at' => now()->addMinutes(10)->getTimestamp(),
            ]);

            return redirect()->route('mavira.two-factor.challenge');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('mavira.dashboard'));
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('mavira.dashboard');
        }

        return view('mavira.auth.register', ['email' => (string) $request->query('email', '')]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'email.unique' => 'An account with this email already exists. Log in instead, or use another email.',
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'user_type' => UserType::Portal,
            'care_account' => User::CARE_OWNER,
        ]);

        $user->notify(new VerifyEmailNotification);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(EmailVerificationController::SENT_KEY, now()->getTimestamp());

        // EnsureCareAccountReady holds them on the "confirm your email" page until they click the link;
        // the intended URL (e.g. an invitation) is kept for after that.
        return redirect()->intended(route('mavira.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('marketing.home');
    }
}
