<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Support\ClientAddress;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Limits wrong passwords for one account, however many addresses they come from. The limit per
 * address is ThrottleAuthEndpoints'. An address the member has signed in from is not held to the
 * account's limit, so that someone else's guessing does not lock the member out.
 */
class SignInLimiter
{
    private const FAILURES_PER_WINDOW = 20;

    private const WINDOW_SECONDS = 3600;

    private const KNOWN_ADDRESS_SECONDS = 30 * 86400;

    /**
     * Counts an attempt before the password is checked, so that attempts arriving together are all
     * counted. Hand the result to release() when the password was right.
     *
     * @return string|null The key counted against, if any.
     */
    public function claim(?User $user, string $username, string $errorField): ?string
    {
        if ($user !== null && RateLimiter::attempts($this->knownAddressKey($user)) > 0) {
            return null;
        }

        // By account where there is one: the database matches more than one spelling of a name.
        $key = $user !== null
            ? $this->accountKey($user)
            : 'sign-in-name:'.sha1(mb_strtolower(trim($username)));

        if (RateLimiter::tooManyAttempts($key, self::FAILURES_PER_WINDOW)
            || RateLimiter::increment($key, self::WINDOW_SECONDS) > self::FAILURES_PER_WINDOW) {
            throw ValidationException::withMessages([
                $errorField => __('auth.errors.throttle', [
                    'bucket' => 'sign-in',
                    'seconds' => max(1, RateLimiter::availableIn($key)),
                ]),
            ]);
        }

        return $key;
    }

    public function release(?string $key): void
    {
        if ($key !== null) {
            RateLimiter::decrement($key, self::WINDOW_SECONDS);
        }
    }

    public function rememberAddress(User $user): void
    {
        $key = $this->knownAddressKey($user);

        RateLimiter::clear($key);
        RateLimiter::hit($key, self::KNOWN_ADDRESS_SECONDS);
    }

    public function forgetFailures(User $user): void
    {
        RateLimiter::clear($this->accountKey($user));
    }

    private function accountKey(User $user): string
    {
        return 'sign-in-account:'.$user->getKey();
    }

    private function knownAddressKey(User $user): string
    {
        return 'sign-in-known:'.$user->getKey().':'.sha1(ClientAddress::group(request()->ip()));
    }
}
