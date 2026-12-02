<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\BugReportUpdatedNotification;
use App\Notifications\EntitlementRequestMailNotification;
use App\Notifications\PostReportSubmittedNotification;
use App\Notifications\PrivacyMailNotification;
use Filagora\Core\Models\Setting;
use Filagora\Core\Settings\SettingsRegistry;
use Filagora\Logs\Models\EmailLog;
use Filagora\Messages\Notifications\MessageReceivedNotification;
use Filagora\Newsletters\Notifications\ConfirmSubscription;
use Filament\Auth\Notifications\ResetPassword as FilamentResetPassword;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailLogBodiesConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_bodies_are_off_unless_switched_on(): void
    {
        $this->assertFalse(config('filagora-logs.bodies.enabled'));
    }

    public function test_every_never_store_entry_is_a_real_class(): void
    {
        $classes = config('filagora-logs.bodies.never_store');

        foreach ($classes as $class) {
            $this->assertTrue(class_exists($class), "{$class} does not exist, so its mail would be stored.");
        }
    }

    public function test_sensitive_mail_is_never_stored(): void
    {
        $classes = config('filagora-logs.bodies.never_store');

        foreach ([
            ResetPassword::class,
            VerifyEmail::class,
            PrivacyMailNotification::class,
            MessageReceivedNotification::class,
            PostReportSubmittedNotification::class,
            ConfirmSubscription::class,
            EntitlementRequestMailNotification::class,
            BugReportUpdatedNotification::class,
        ] as $sensitive) {
            $this->assertContains($sensitive, $classes);
        }
    }

    public function test_the_dashboard_password_reset_link_is_never_stored_even_with_bodies_on(): void
    {
        config(['filagora-logs.bodies.enabled' => true, 'mail.default' => 'array']);
        Setting::query()->updateOrCreate(['key' => 'mail_log_sending'], ['value' => '1', 'value_type' => 'boolean']);
        app(SettingsRegistry::class)->flush();
        $user = User::factory()->create();

        $notification = new FilamentResetPassword('secret-reset-token');
        $notification->url = 'https://example.test/dashboard/password-reset/reset?token=secret-reset-token&signature=abc123';
        $user->notify($notification);

        $log = EmailLog::query()->where('notification_class', FilamentResetPassword::class)->firstOrFail();

        $this->assertNull($log->body);
    }

    public function test_a_signed_link_is_never_stored_whatever_the_mail_class(): void
    {
        config(['filagora-logs.bodies.enabled' => true, 'mail.default' => 'array']);
        Setting::query()->updateOrCreate(['key' => 'mail_log_sending'], ['value' => '1', 'value_type' => 'boolean']);
        app(SettingsRegistry::class)->flush();

        Mail::raw('Open https://example.test/x?expires=1&signature=abc123 now', fn ($message) => $message->to('someone@example.test')->subject('Link'));

        $this->assertNull(EmailLog::query()->latest('id')->firstOrFail()->body);
    }
}
