<?php

namespace Tests\Feature;

use App\Models\RegistrationEmailSendCounter;
use App\Models\User;
use Filament\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class VerificationMailLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_one_account_can_only_ask_for_a_few_verification_mails_a_day(): void
    {
        $user = User::factory()->unverified()->create();

        foreach (range(1, 8) as $attempt) {
            $this->actingAs($user)->post('/email/verification-notification');
            $this->travel(11)->minutes();
        }

        Notification::assertSentToTimes($user, VerifyEmail::class, 5);

        $this->travel(1)->days();
        $this->actingAs($user)->post('/email/verification-notification');

        Notification::assertSentToTimes($user, VerifyEmail::class, 6);
    }

    public function test_an_email_change_counts_towards_the_sites_daily_limit(): void
    {
        $user = $this->member();

        $this->changeEmail($user, 'new@example.com')->assertSessionHasNoErrors();

        $this->assertSame(1, RegistrationEmailSendCounter::sentCountFor(now()->toDateString()));
    }

    public function test_an_email_change_is_refused_once_the_daily_limit_is_used_up(): void
    {
        config(['registration.verification_send_limit.daily_max' => 0]);
        $user = $this->member();

        $this->changeEmail($user, 'new@example.com')->assertSessionHasErrors(['email'], null, 'details');

        $this->assertSame('old@example.com', $user->fresh()->email);
        Notification::assertNothingSent();
    }

    public function test_an_email_change_keeps_to_the_approved_addresses(): void
    {
        config(['registration.email_allowlist.enabled' => true, 'registration.email_allowlist.domains' => ['example.org']]);
        $user = $this->member();

        $this->changeEmail($user, 'new@example.com')->assertSessionHasErrors(['email'], null, 'details');

        $this->assertSame('old@example.com', $user->fresh()->email);
        Notification::assertNothingSent();
    }

    private function member(): User
    {
        return User::factory()->create([
            'email' => 'old@example.com',
            'password' => Hash::make('current-password-1'),
            'email_verified_at' => now(),
        ]);
    }

    private function changeEmail(User $user, string $email): TestResponse
    {
        return $this->actingAs($user)->post('/profile/details', [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $email,
            'current_password' => 'current-password-1',
        ]);
    }
}
