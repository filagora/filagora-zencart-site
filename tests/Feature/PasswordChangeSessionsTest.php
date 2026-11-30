<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PendingTwoFactorLogin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class PasswordChangeSessionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_another_session_ends_when_the_password_changes(): void
    {
        $user = $this->member();
        $this->signIn($user, 'old-password-1');
        $this->get('/profile')->assertOk();

        // As changed from somewhere else: another device, a reset, or staff.
        $user->fresh()->forceFill(['password' => 'new-password-2'])->save();
        Auth::forgetGuards();

        $this->get('/profile')->assertRedirect();
        $this->assertGuest();
    }

    public function test_the_session_that_changes_the_password_stays_signed_in(): void
    {
        $user = $this->member();
        $this->signIn($user, 'old-password-1');

        $this->post('/profile/password', [
            'current_password' => 'old-password-1',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect('/profile?tab=password');

        Auth::forgetGuards();
        $this->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_remembered_device_stays_remembered_after_changing_its_own_password(): void
    {
        $user = $this->member();
        $recaller = Auth::guard('web')->getRecallerName();
        $cookie = $this->post('/login', ['username' => $user->username, 'password' => 'old-password-1', 'remember' => '1'])
            ->getCookie($recaller);

        $changed = $this->withCookie($recaller, $cookie->getValue())->post('/profile/password', [
            'current_password' => 'old-password-1',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $renewed = $changed->getCookie($recaller);
        $this->assertNotNull($renewed);
        $this->assertNotSame($cookie->getValue(), $renewed->getValue());
    }

    public function test_a_session_without_a_stored_password_mark_is_not_signed_out(): void
    {
        // Sessions that were open before this check existed.
        $user = $this->member();

        $this->actingAs($user)->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_can_still_act_as_a_member_and_return(): void
    {
        $staff = $this->member();
        $this->grantEntitlement($staff, 'operator.users.act_as');
        $target = $this->member();
        $this->signIn($staff, 'old-password-1');

        $this->post(route('staff.impersonation.start', ['user' => $target]))->assertRedirect();
        Auth::forgetGuards();
        $this->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($target);

        $this->post(route('staff.impersonation.stop'))->assertRedirect();
        Auth::forgetGuards();
        $this->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($staff);
    }

    public function test_changing_the_password_revokes_api_keys(): void
    {
        $user = $this->member();
        $user->createToken('cli', ['user:read']);

        $this->actingAs($user)->post('/profile/password', [
            'current_password' => 'old-password-1',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_resetting_the_password_revokes_api_keys(): void
    {
        $user = $this->member();
        $user->createToken('cli', ['user:read']);

        $this->post('/password/reset', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect(route('login'));

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_other_changes_to_an_account_keep_its_api_keys(): void
    {
        $user = $this->member();
        $user->createToken('cli', ['user:read']);

        $user->forceFill(['name' => 'Renamed'])->save();

        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_the_first_sign_in_with_an_old_forum_password_keeps_api_keys(): void
    {
        $user = $this->member();
        $user->forceFill([
            'legacy_password_hash' => md5(md5('forum-password-1').'salt'),
            'legacy_password_salt' => 'salt',
            'legacy_password_algo' => 'vb3_md5_double',
        ])->save();
        $user->createToken('cli', ['user:read']);

        $this->signIn($user, 'forum-password-1');

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_a_half_finished_sign_in_ends_when_the_password_changes(): void
    {
        $user = $this->member();
        $user->enableTwoFactor(app(Google2FA::class)->generateSecretKey(32));
        $user->save();
        $this->post('/login', ['username' => $user->username, 'password' => 'old-password-1']);

        $user->fresh()->forceFill(['password' => 'new-password-2'])->save();

        $this->post('/login/two-factor', ['otp' => app(Google2FA::class)->getCurrentOtp((string) $user->getTwoFactorSecret())])
            ->assertStatus(419);
        $this->assertGuest();
        $this->assertNull(session(PendingTwoFactorLogin::SESSION_KEY));
    }

    private function member(): User
    {
        return User::factory()->create([
            'password' => Hash::make('old-password-1'),
            'email_verified_at' => now(),
        ]);
    }

    private function signIn(User $user, string $password): void
    {
        $this->post('/login', ['username' => $user->username, 'password' => $password])->assertSessionHasNoErrors();
    }
}
