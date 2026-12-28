<?php

namespace App\Services\Mavira;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use SensitiveParameter;

/**
 * Authenticator-app (TOTP) two-factor for care users.
 *
 * Uses the same users columns as the admin panel's Filament MFA
 * (app_authentication_secret encrypted, app_authentication_recovery_codes = hashed codes),
 * so one authenticator set-up works in both places.
 */
class TwoFactor
{
    public const RECOVERY_CODE_COUNT = 8;

    // Accept the previous/next 30-second step too (clock drift on phones).
    private const WINDOW = 1;

    public function __construct(private readonly Google2FA $google2fa = new Google2FA) {}

    public function isEnabled(User $user): bool
    {
        return filled($user->app_authentication_secret);
    }

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function otpauthUri(User $user, #[SensitiveParameter] string $secret): string
    {
        return $this->google2fa->getQRCodeUrl((string) config('mavira.brand.name', 'Mavira Health'), $user->email, $secret);
    }

    public function qrSvg(User $user, #[SensitiveParameter] string $secret): string
    {
        return app(QrCodeService::class)->svg($this->otpauthUri($user, $secret), 200);
    }

    /** Current code - for tests and local debugging only. */
    public function currentCode(#[SensitiveParameter] string $secret): string
    {
        return $this->google2fa->getCurrentOtp($secret);
    }

    /** Verifies a 6-digit code and refuses to accept the same code twice. */
    public function verify(#[SensitiveParameter] string $secret, #[SensitiveParameter] string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $key = 'mavira.2fa.used.'.hash('sha256', $secret);
        $timestamp = $this->google2fa->verifyKeyNewer($secret, $code, Cache::get($key), self::WINDOW);

        if ($timestamp === false) {
            return false;
        }

        Cache::put($key, $timestamp === true ? $this->google2fa->getTimestamp() : $timestamp, now()->addMinutes(5));

        return true;
    }

    /** Turns 2FA on and returns the plain recovery codes (shown to the user once). @return list<string> */
    public function enable(User $user, #[SensitiveParameter] string $secret): array
    {
        $user->app_authentication_secret = $secret;
        $codes = $this->newRecoveryCodes($user);
        $user->save();

        return $codes;
    }

    public function disable(User $user): void
    {
        $user->app_authentication_secret = null;
        $user->app_authentication_recovery_codes = null;
        $user->save();
    }

    /** Replaces the recovery codes and returns the new plain ones. @return list<string> */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->newRecoveryCodes($user);
        $user->save();

        return $codes;
    }

    public function remainingRecoveryCodes(User $user): int
    {
        return count((array) ($user->app_authentication_recovery_codes ?? []));
    }

    /** Uses up one recovery code. */
    public function useRecoveryCode(User $user, #[SensitiveParameter] string $code): bool
    {
        $code = trim($code);
        if ($code === '') {
            return false;
        }

        $remaining = [];
        $matched = false;
        foreach ((array) ($user->app_authentication_recovery_codes ?? []) as $hash) {
            if (! $matched && Hash::check($code, $hash)) {
                $matched = true;

                continue;
            }
            $remaining[] = $hash;
        }

        if ($matched) {
            $user->app_authentication_recovery_codes = $remaining;
            $user->save();
        }

        return $matched;
    }

    /** @return list<string> */
    private function newRecoveryCodes(User $user): array
    {
        $codes = [];
        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $codes[] = Str::lower(Str::random(5).'-'.Str::random(5));
        }

        $user->app_authentication_recovery_codes = array_map(fn (string $c): string => Hash::make($c), $codes);

        return $codes;
    }
}
