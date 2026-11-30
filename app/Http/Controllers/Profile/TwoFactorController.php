<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\PasswordConfirmation;
use App\Services\Auth\TwoFactorVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;

/**
 * Setting up, confirming and switching off two-factor sign-in, and the recovery codes.
 */
class TwoFactorController extends Controller
{
    public function __construct(
        private readonly Google2FA $google2fa,
        private readonly PasswordConfirmation $passwordConfirmation,
        private readonly TwoFactorVerifier $verifier,
    ) {}

    public function start(Request $request): RedirectResponse
    {
        $user = $this->member($request);

        if ($user->hasTwoFactorEnabled()) {
            return $this->back(__('auth.messages.two_factor_already_enabled'));
        }

        $user->setTwoFactorPendingSecret($this->google2fa->generateSecretKey(32));
        $user->save();

        return $this->back(__('auth.messages.two_factor_setup_started'));
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $this->member($request);

        $validated = $request->validateWithBag('twoFactor', [
            'current_password' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
        ]);

        $this->passwordConfirmation->assert($user, $validated['current_password'], 'twoFactor', 'two-factor');

        $pending = $user->getTwoFactorPendingSecret();

        if (! is_string($pending) || $pending === '') {
            return redirect()->route('profile.show', ['tab' => 'two-factor'])
                ->withErrors(['code' => __('auth.errors.two_factor_setup_not_initialized')], 'twoFactor');
        }

        if (! $this->verifier->matchesOnce($user, $pending, $validated['code'])) {
            return redirect()->route('profile.show', ['tab' => 'two-factor'])
                ->withErrors(['code' => __('auth.errors.authentication_code_invalid')], 'twoFactor');
        }

        $user->enableTwoFactor($pending);
        $codes = $user->generateRecoveryCodes();
        $user->save();

        return $this->back(__('auth.messages.two_factor_enabled'))->with('new_recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $this->member($request);

        if (! $user->hasTwoFactorEnabled()) {
            return $this->back(__('auth.errors.two_factor_unavailable'));
        }

        $this->confirmOwner($request, $user);

        $user->disableTwoFactor();
        $user->save();

        return $this->back(__('auth.messages.two_factor_disabled'));
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $user = $this->member($request);

        if (! $user->hasTwoFactorEnabled()) {
            return $this->back(__('auth.errors.two_factor_unavailable'));
        }

        $this->confirmOwner($request, $user);

        $codes = $user->generateRecoveryCodes();
        $user->save();

        return $this->back(__('auth.messages.two_factor_recovery_codes_regenerated'))->with('new_recovery_codes', $codes);
    }

    /**
     * The password and a current code (or a recovery code), before the protection is changed.
     */
    private function confirmOwner(Request $request, User $user): void
    {
        $validated = $request->validateWithBag('twoFactor', [
            'current_password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:32'],
        ]);

        $this->passwordConfirmation->assert($user, $validated['current_password'], 'twoFactor', 'two-factor');
        $this->verifier->assertValid($user, trim($validated['code']), 'code', 'twoFactor');
    }

    private function member(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function back(string $status): RedirectResponse
    {
        return redirect()->route('profile.show', ['tab' => 'two-factor'])->with('profile_status', $status);
    }
}
