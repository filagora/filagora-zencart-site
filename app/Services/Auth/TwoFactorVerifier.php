<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;
use SensitiveParameter;

/**
 * Checks a two-factor or recovery code, wherever one is asked for. Each code works once, and an
 * account gets a limited number of wrong ones an hour.
 */
class TwoFactorVerifier
{
    private const FAILURES_PER_WINDOW = 10;

    private const WINDOW_SECONDS = 3600;

    private const CODE_WINDOW = 2;

    /** Longer than a code can stay valid. */
    private const USED_CODE_SECONDS = 600;

    public function __construct(private readonly Google2FA $google2fa) {}

    /**
     * @throws ValidationException
     */
    public function assertValid(User $user, #[SensitiveParameter] string $code, string $errorField, string $errorBag = 'default'): void
    {
        $key = 'two-factor-account:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, self::FAILURES_PER_WINDOW)
            || RateLimiter::increment($key, self::WINDOW_SECONDS) > self::FAILURES_PER_WINDOW) {
            $this->fail($errorField, $errorBag, __('auth.errors.throttle', [
                'bucket' => 'authentication code',
                'seconds' => max(1, RateLimiter::availableIn($key)),
            ]));
        }

        if ($this->isRecoveryCodeFormat($code)) {
            $valid = $this->redeemRecoveryCode($user, $code);
        } else {
            $secret = $user->getTwoFactorSecret();

            if ($secret === null) {
                $this->fail($errorField, $errorBag, __('auth.errors.two_factor_unavailable'));
            }

            $valid = $this->matchesOnce($user, $secret, $code);
        }

        if (! $valid) {
            Log::warning('two_factor_code_rejected', ['user_id' => $user->getKey()]);

            $this->fail($errorField, $errorBag, __('auth.errors.authentication_code_invalid'));
        }

        RateLimiter::decrement($key, self::WINDOW_SECONDS);
    }

    /**
     * Whether the code is one the secret gives now and has not been accepted before.
     */
    public function matchesOnce(User $user, #[SensitiveParameter] string $secret, #[SensitiveParameter] string $code): bool
    {
        // Asking for a code newer than step 0 makes the library return the step that matched.
        $step = $this->google2fa->verifyKeyNewer($secret, $code, 0, self::CODE_WINDOW);

        if ($step === false) {
            return false;
        }

        $used = 'two-factor-used:'.$user->getKey().':'.sha1($secret).':'.$step;

        return RateLimiter::increment($used, self::USED_CODE_SECONDS) === 1;
    }

    /**
     * Under a row lock, so that a code is spent once.
     */
    private function redeemRecoveryCode(User $user, #[SensitiveParameter] string $code): bool
    {
        $redeemed = DB::transaction(function () use ($user, $code): bool {
            $locked = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if (! $locked->redeemRecoveryCode($code)) {
                return false;
            }

            return $locked->save();
        });

        if ($redeemed) {
            $user->refresh();
        }

        return $redeemed;
    }

    /**
     * Recovery codes are generated as two 10-character alphanumeric segments
     * joined by a hyphen (see User::generateRecoveryCodes()) - distinct
     * enough from a 6-digit TOTP code that both can share the same input.
     */
    private function isRecoveryCodeFormat(string $code): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9]{10}-[A-Za-z0-9]{10}$/', $code);
    }

    private function fail(string $errorField, string $errorBag, string $message): never
    {
        throw ValidationException::withMessages([$errorField => $message])->errorBag($errorBag);
    }
}
