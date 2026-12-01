<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Mailgun\MailgunWebhookHandler;
use App\Services\Mailtrap\MailtrapWebhookHandler;
use Filagora\Newsletters\Enums\NewsletterSendStatus;
use Filagora\Newsletters\Enums\NewsletterStatus;
use Filagora\Newsletters\Enums\NewsletterSubscriberStatus;
use Filagora\Newsletters\Models\Newsletter;
use Filagora\Newsletters\Models\NewsletterSend;
use Filagora\Newsletters\Models\NewsletterSubscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A bounce or a complaint concerns the address, whichever mail it was about, so it always reaches
 * the member's account. An unsubscribe from a campaign ends only the newsletter.
 */
class NewsletterDeliveryEventsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string, string|null}>
     */
    public static function events(): array
    {
        return [
            'Mailtrap bounce' => ['mailtrap', 'bounce', 'bounced'],
            'Mailtrap rejection' => ['mailtrap', 'reject', 'bounced'],
            'Mailtrap complaint' => ['mailtrap', 'spam', 'complained'],
            'Mailtrap unsubscribe' => ['mailtrap', 'unsubscribe', null],
            'Mailgun permanent failure' => ['mailgun', 'failed', 'bounced'],
            'Mailgun complaint' => ['mailgun', 'complained', 'complained'],
            'Mailgun unsubscribe' => ['mailgun', 'unsubscribed', null],
        ];
    }

    #[DataProvider('events')]
    public function test_an_event_about_account_mail_reaches_the_member_and_leaves_old_campaigns_alone(string $provider, string $event, ?string $status): void
    {
        [$user, $send] = $this->memberSentACampaign();

        $this->deliver($provider, $event, $user->email, $provider === 'mailtrap' ? ['message_id' => 'account-mail'] : ['message' => ['headers' => ['message-id' => 'account-mail']]]);

        $user->refresh();
        $this->assertFalse((bool) $user->receives_email);

        if ($status !== null) {
            $this->assertSame($status, $user->email_status);
        }

        $this->assertSame(NewsletterSendStatus::Sent, $send->refresh()->status);
        $this->assertSame(NewsletterSubscriberStatus::Subscribed, $send->subscriber()->firstOrFail()->status);
    }

    #[DataProvider('events')]
    public function test_an_event_about_a_campaign(string $provider, string $event, ?string $status): void
    {
        [$user, $send] = $this->memberSentACampaign();

        $tag = ['newsletter_send_id' => (string) $send->id];
        $result = $this->deliver($provider, $event, $user->email, $provider === 'mailtrap' ? ['custom_variables' => $tag] : ['user-variables' => $tag]);

        $this->assertSame('Newsletter event recorded.', $result);
        $this->assertNotSame(NewsletterSubscriberStatus::Subscribed, $send->subscriber()->firstOrFail()->status);

        $user->refresh();

        if ($status === null) {
            $this->assertTrue((bool) $user->receives_email);
        } else {
            $this->assertFalse((bool) $user->receives_email);
            $this->assertSame($status, $user->email_status);
        }
    }

    public function test_a_temporary_failure_of_a_campaign_leaves_the_member_alone(): void
    {
        [$user, $send] = $this->memberSentACampaign();
        $tag = ['newsletter_send_id' => (string) $send->id];

        $this->deliver('mailtrap', 'soft bounce', $user->email, ['custom_variables' => $tag]);
        $this->deliver('mailgun', 'failed', $user->email, ['severity' => 'temporary', 'user-variables' => $tag]);

        $this->assertTrue((bool) $user->refresh()->receives_email);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function deliver(string $provider, string $event, string $email, array $extra): string
    {
        if ($provider === 'mailtrap') {
            return app(MailtrapWebhookHandler::class)->handle(['event' => $event, 'email' => $email, ...$extra]);
        }

        return app(MailgunWebhookHandler::class)->handle(['event' => $event, 'recipient' => $email, 'severity' => 'permanent', 'reason' => 'bounce', ...$extra]);
    }

    /**
     * @return array{0: User, 1: NewsletterSend}
     */
    private function memberSentACampaign(): array
    {
        $user = User::factory()->create(['email' => 'member@example.test', 'receives_email' => true]);
        $newsletter = Newsletter::query()->create(['title' => 'T', 'subject' => 'S', 'body_html' => '', 'status' => NewsletterStatus::Sent]);
        $subscriber = NewsletterSubscriber::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'normalized_email' => $user->email,
            'status' => NewsletterSubscriberStatus::Subscribed,
            'source' => 'profile',
        ]);
        $send = NewsletterSend::query()->create([
            'newsletter_id' => $newsletter->id,
            'newsletter_subscriber_id' => $subscriber->id,
            'email' => $user->email,
            'normalized_email' => $user->email,
            'status' => NewsletterSendStatus::Sent,
            'sent_at' => now()->subMonths(3),
        ]);

        return [$user, $send];
    }
}
