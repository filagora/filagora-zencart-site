<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Newsletters\Enums\NewsletterSubscriberStatus;
use Filagora\Newsletters\Models\NewsletterSubscriber;
use Filagora\Newsletters\Notifications\ConfirmSubscription;
use Filagora\Newsletters\Services\Subscribers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * No newsletter is being sent for now, so the site takes no new signups: the page sends visitors home
 * and the profile offers no opt-in, while the links in mail already sent keep working.
 */
class NewsletterSignupClosedTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_the_site_ships_with_signups_closed(): void
    {
        $this->assertFalse(app(Subscribers::class)->signupsOpen());
    }

    public function test_the_signup_page_sends_visitors_home(): void
    {
        $this->get('/newsletter')->assertRedirect('/');
    }

    public function test_the_signup_form_takes_nothing(): void
    {
        Notification::fake();

        $this->post(route('newsletter.store'), ['email' => 'late@example.test', 'newsletter_consent' => '1'])->assertRedirect('/');

        $this->assertDatabaseMissing('newsletter_subscribers', ['normalized_email' => 'late@example.test']);
        Notification::assertNotSentTo(new AnonymousNotifiable, ConfirmSubscription::class);
    }

    public function test_a_signed_unsubscribe_link_still_works_and_offers_no_new_signup(): void
    {
        $subscriber = NewsletterSubscriber::query()->create(['email' => 'on@example.test', 'normalized_email' => 'on@example.test', 'status' => NewsletterSubscriberStatus::Subscribed]);

        $this->get(app(Subscribers::class)->signedUnsubscribeUrl($subscriber))
            ->assertOk()
            ->assertSee('You are unsubscribed.')
            ->assertDontSee('Newsletter Signup');

        $this->assertSame(NewsletterSubscriberStatus::Unsubscribed, $subscriber->refresh()->status);
    }

    public function test_the_profile_offers_no_newsletter_opt_in_to_someone_not_subscribed(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get(route('profile.show'))->assertOk()->assertDontSee('Newsletter Consent');
    }

    public function test_the_profile_still_lets_a_subscribed_member_leave(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        app(Subscribers::class)->subscribeFromProfile($user);

        $this->actingAs($user)->get(route('profile.show'))->assertOk()->assertSee('Newsletter Consent');

        $this->actingAs($user)->post(route('profile.newsletter.update'), ['newsletter_subscribed' => '0'])->assertRedirect();

        $this->assertSame(NewsletterSubscriberStatus::Unsubscribed, app(Subscribers::class)->forUser($user)?->status);
    }

    public function test_a_member_cannot_subscribe_from_the_profile(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->post(route('profile.newsletter.update'), ['newsletter_subscribed' => '1', 'newsletter_consent' => '1'])
            ->assertSessionHasErrorsIn('newsletter', 'newsletter_subscribed');

        $this->assertNull(app(Subscribers::class)->forUser($user));
    }
}
