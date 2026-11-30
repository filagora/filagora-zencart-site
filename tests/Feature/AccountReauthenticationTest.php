<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EmailAddressChangedNotification;
use App\Support\UserImpersonation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * A signed-in session alone is not enough to change how an account is signed in to.
 */
class AccountReauthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'current-password-1';

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_changing_the_email_address_needs_the_password(): void
    {
        $user = $this->member();

        foreach ([[], ['current_password' => 'wrong']] as $extra) {
            $this->actingAs($user)->post('/profile/details', $this->details($user, 'new@example.com') + $extra)
                ->assertSessionHasErrors(['current_password'], null, 'details');
        }

        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_the_old_address_is_told_of_an_email_change(): void
    {
        $user = $this->member();

        $this->actingAs($user)->post('/profile/details', $this->details($user, 'new@example.com') + ['current_password' => self::PASSWORD])
            ->assertSessionHasNoErrors();

        $this->assertSame('new@example.com', $user->fresh()->email);
        Notification::assertSentOnDemand(
            EmailAddressChangedNotification::class,
            fn ($notification, array $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === 'old@example.com',
        );
    }

    public function test_the_notice_to_the_old_address_does_not_name_the_new_one(): void
    {
        $mail = (string) (new EmailAddressChangedNotification)->toMail(new AnonymousNotifiable)->render();

        $this->assertStringContainsString('contact the site staff', $mail);
        $this->assertStringNotContainsString('@example.com', $mail);
    }

    public function test_other_details_change_without_the_password(): void
    {
        $user = $this->member();

        $this->actingAs($user)->post('/profile/details', ['location' => 'Elsewhere'] + $this->details($user, 'OLD@example.com'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Elsewhere', $user->fresh()->location);
        Notification::assertNothingSent();
    }

    public function test_switching_two_factor_on_needs_the_password(): void
    {
        $user = $this->member();
        $this->actingAs($user)->post('/profile/2fa/setup');
        $code = $this->code((string) $user->fresh()->getTwoFactorPendingSecret());

        $this->actingAs($user)->post('/profile/2fa/confirm', ['code' => $code, 'current_password' => 'wrong'])
            ->assertSessionHasErrors(['current_password'], null, 'twoFactor');

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_switching_two_factor_off_needs_the_password_and_a_code(): void
    {
        $user = $this->twoFactorMember();
        $code = $this->code((string) $user->getTwoFactorSecret());

        foreach ([
            [],
            ['current_password' => self::PASSWORD],
            ['current_password' => 'wrong', 'code' => $code],
            ['current_password' => self::PASSWORD, 'code' => 'aaaaaaaaaa-bbbbbbbbbb'],
        ] as $input) {
            $this->actingAs($user)->post('/profile/2fa/disable', $input)->assertSessionHasErrors(errorBag: 'twoFactor');
            $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
        }

        $this->actingAs($user)->post('/profile/2fa/disable', ['current_password' => self::PASSWORD, 'code' => $code])
            ->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_new_recovery_codes_need_the_password_and_a_code(): void
    {
        $user = $this->twoFactorMember();
        $codes = $user->two_factor_recovery_codes;

        $this->actingAs($user)->post('/profile/2fa/recovery-codes/regenerate')
            ->assertSessionHasErrors(errorBag: 'twoFactor');
        $this->assertSame($codes, $user->fresh()->two_factor_recovery_codes);

        $this->actingAs($user)->post('/profile/2fa/recovery-codes/regenerate', ['current_password' => self::PASSWORD, 'code' => $codes[0]])
            ->assertSessionHasNoErrors();
        $this->assertEmpty(array_intersect($codes, (array) $user->fresh()->two_factor_recovery_codes));
    }

    public function test_a_new_api_key_needs_the_password(): void
    {
        $user = $this->member();
        $this->grantEntitlement($user, 'api.plugins.read');
        $input = ['name' => 'CLI', 'abilities' => ['plugins:read']];

        $this->actingAs($user)->post('/profile/api-keys', $input)
            ->assertSessionHasErrors(['current_password'], null, 'apiToken');
        $this->assertSame(0, $user->tokens()->count());

        $this->actingAs($user)->post('/profile/api-keys', $input + ['current_password' => self::PASSWORD])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_password_confirmations_are_limited(): void
    {
        $user = $this->member();

        foreach (range(1, 5) as $attempt) {
            $this->actingAs($user)->post('/profile/details', $this->details($user, 'new@example.com') + ['current_password' => 'wrong-'.$attempt]);
        }

        $this->actingAs($user)->post('/profile/details', $this->details($user, 'new@example.com') + ['current_password' => self::PASSWORD])
            ->assertSessionHasErrors(['current_password'], null, 'details');
        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_staff_acting_as_a_member_cannot_change_how_the_account_is_signed_in_to(): void
    {
        $user = $this->twoFactorMember();
        $this->grantEntitlement($user, 'api.plugins.read');
        $acting = [UserImpersonation::SESSION_ORIGINAL_USER_ID => User::factory()->create()->getKey()];
        $confirmed = ['current_password' => self::PASSWORD, 'code' => $this->code((string) $user->getTwoFactorSecret())];

        foreach ([
            '/profile/password' => $confirmed + ['password' => 'newpassword123', 'password_confirmation' => 'newpassword123'],
            '/profile/2fa/setup' => [],
            '/profile/2fa/confirm' => $confirmed,
            '/profile/2fa/disable' => $confirmed,
            '/profile/2fa/recovery-codes/regenerate' => $confirmed,
            '/profile/api-keys' => $confirmed + ['name' => 'CLI', 'abilities' => ['plugins:read']],
        ] as $path => $input) {
            $this->actingAs($user)->withSession($acting)->post($path, $input)->assertForbidden();
        }

        $this->actingAs($user)->withSession($acting)
            ->post('/profile/details', $this->details($user, 'new@example.com') + $confirmed)
            ->assertSessionHasErrors(['email'], null, 'details');

        $fresh = $user->fresh();
        $this->assertSame('old@example.com', $fresh->email);
        $this->assertTrue($fresh->hasTwoFactorEnabled());
        $this->assertTrue(Hash::check(self::PASSWORD, (string) $fresh->password));
        $this->assertSame(0, $fresh->tokens()->count());
    }

    private function member(): User
    {
        return User::factory()->create([
            'email' => 'old@example.com',
            'password' => Hash::make(self::PASSWORD),
            'email_verified_at' => now(),
        ]);
    }

    private function twoFactorMember(): User
    {
        $user = $this->member();
        $user->enableTwoFactor(app(Google2FA::class)->generateSecretKey(32));
        $user->generateRecoveryCodes();
        $user->save();

        return $user;
    }

    private function code(string $secret): string
    {
        return app(Google2FA::class)->getCurrentOtp($secret);
    }

    /**
     * @return array<string, mixed>
     */
    private function details(User $user, string $email): array
    {
        return ['name' => $user->name, 'username' => $user->username, 'email' => $email];
    }
}
