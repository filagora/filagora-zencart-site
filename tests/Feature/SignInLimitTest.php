<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Sign-in limits counted by account and by address.
 */
class SignInLimitTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'current-password-1';

    public function test_wrong_passwords_for_one_account_are_limited_across_addresses(): void
    {
        $user = $this->member();

        foreach (range(1, 20) as $attempt) {
            $this->signIn($user->username, 'wrong', "203.0.113.{$attempt}");
        }

        $this->signIn($user->username, self::PASSWORD, '203.0.113.200')->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->travel(61)->minutes();

        $this->signIn($user->username, self::PASSWORD, '203.0.113.201')->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_address_the_member_has_signed_in_from_is_not_locked_out(): void
    {
        $user = $this->member();
        $this->signIn($user->username, self::PASSWORD, '198.51.100.7')->assertSessionHasNoErrors();
        Auth::guard('web')->logout();

        foreach (range(1, 20) as $attempt) {
            $this->signIn($user->username, 'wrong', "203.0.113.{$attempt}");
        }

        $this->signIn($user->username, self::PASSWORD, '198.51.100.7')->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_sign_ins_do_not_use_up_the_allowance(): void
    {
        $user = $this->member();

        foreach (range(1, 22) as $attempt) {
            $this->signIn($user->username, self::PASSWORD, "203.0.113.{$attempt}")->assertSessionHasNoErrors();
            Auth::guard('web')->logout();
        }
    }

    public function test_resetting_the_password_lifts_the_account_limit(): void
    {
        $user = $this->member();

        foreach (range(1, 20) as $attempt) {
            $this->signIn($user->username, 'wrong', "203.0.113.{$attempt}");
        }

        $this->post('/password/reset', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect(route('login'));

        $this->signIn($user->username, 'newpassword123', '203.0.113.200')->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_addresses_in_one_ipv6_network_share_a_limit(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->signIn('nobody-'.$attempt, 'wrong', "2001:db8:1:2::{$attempt}")->assertRedirect();
        }

        $this->signIn('nobody-11', 'wrong', '2001:db8:1:2:ffff:ffff:ffff:ffff')->assertTooManyRequests();
        $this->signIn('nobody-12', 'wrong', '2001:db8:1:3::1')->assertRedirect();
    }

    public function test_mapped_ipv4_addresses_do_not_share_a_limit(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->signIn('nobody-'.$attempt, 'wrong', '::ffff:203.0.113.1')->assertRedirect();
        }

        $this->signIn('nobody-11', 'wrong', '::ffff:203.0.113.2')->assertRedirect();
    }

    public function test_wrong_codes_for_one_account_are_limited_across_addresses(): void
    {
        $user = $this->twoFactorMember();
        $secret = (string) $user->getTwoFactorSecret();
        $this->signIn($user->username, self::PASSWORD, '203.0.113.1');
        Log::spy();

        foreach (range(1, 10) as $attempt) {
            $this->sendCode('aaaaaaaaaa-bbbbbbbbbb', "203.0.113.{$attempt}");
        }

        $this->sendCode($this->code($secret), '203.0.113.200')->assertSessionHasErrors('otp');
        $this->assertGuest();
        Log::shouldHaveReceived('warning')->with('two_factor_code_rejected', ['user_id' => $user->id])->atLeast()->once();
    }

    public function test_each_code_works_once(): void
    {
        $user = $this->twoFactorMember();
        $code = $this->code((string) $user->getTwoFactorSecret());

        $this->signIn($user->username, self::PASSWORD, '203.0.113.1');
        $this->sendCode($code, '203.0.113.1')->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
        Auth::guard('web')->logout();

        $this->signIn($user->username, self::PASSWORD, '203.0.113.2');
        $this->sendCode($code, '203.0.113.2')->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    private function member(): User
    {
        return User::factory()->create([
            'password' => Hash::make(self::PASSWORD),
            'email_verified_at' => now(),
        ]);
    }

    private function twoFactorMember(): User
    {
        $user = $this->member();
        $user->enableTwoFactor(app(Google2FA::class)->generateSecretKey(32));
        $user->save();

        return $user;
    }

    private function code(string $secret): string
    {
        return app(Google2FA::class)->getCurrentOtp($secret);
    }

    private function signIn(string $username, string $password, string $ip): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/login', ['username' => $username, 'password' => $password]);
    }

    private function sendCode(string $code, string $ip): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/login/two-factor', ['otp' => $code]);
    }
}
