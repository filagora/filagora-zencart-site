<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Asks a signed-in member for their password again before a change to how the account is signed in
 * to. The number of wrong ones is limited.
 */
class PasswordConfirmation
{
    private const FAILURES_PER_WINDOW = 5;

    private const WINDOW_SECONDS = 600;

    /**
     * @param  string  $tab  The profile tab to go back to.
     *
     * @throws ValidationException
     */
    public function assert(User $user, #[SensitiveParameter] mixed $password, string $errorBag, string $tab): void
    {
        $key = 'password-confirmation:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, self::FAILURES_PER_WINDOW)
            || RateLimiter::increment($key, self::WINDOW_SECONDS) > self::FAILURES_PER_WINDOW) {
            $this->fail(__('auth.errors.throttle', [
                'bucket' => 'password confirmation',
                'seconds' => max(1, RateLimiter::availableIn($key)),
            ]), $errorBag, $tab);
        }

        if (! is_string($password) || ! Hash::check($password, (string) $user->password)) {
            $this->fail(__('profile.errors.current_password_incorrect'), $errorBag, $tab);
        }

        RateLimiter::decrement($key, self::WINDOW_SECONDS);
    }

    private function fail(string $message, string $errorBag, string $tab): never
    {
        throw ValidationException::withMessages(['current_password' => $message])
            ->errorBag($errorBag)
            ->redirectTo(route('profile.show', ['tab' => $tab]));
    }
}
