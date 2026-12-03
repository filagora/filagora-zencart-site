<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\User;
use Filagora\Newsletters\Enums\NewsletterSubscriberStatus;
use Filagora\Newsletters\Services\Subscribers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A member subscribing to or leaving the newsletter from their profile.
 */
class NewsletterConsentController extends Controller
{
    public function __construct(private readonly Subscribers $subscribers) {}

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $validated = $request->validateWithBag('newsletter', [
            'newsletter_subscribed' => ['required', 'boolean'],
            'newsletter_consent' => ['exclude_unless:newsletter_subscribed,1', 'required', 'accepted'],
        ]);

        if ((bool) $validated['newsletter_subscribed']) {
            if (! $this->subscribers->signupsOpen()) {
                // Someone already on the list may stay; no one new joins while signups are closed.
                return $this->subscribers->forUser($user)?->status === NewsletterSubscriberStatus::Subscribed
                    ? redirect()->back()->with('profile_status', __('profile.flash.newsletter_subscribed'))
                    : redirect()->back()->withErrors(['newsletter_subscribed' => __('profile.flash.newsletter_closed')], 'newsletter');
            }

            $this->subscribers->subscribeFromProfile($user, $request->ip(), (string) $request->userAgent());

            return redirect()->back()->with('profile_status', __('profile.flash.newsletter_subscribed'));
        }

        $this->subscribers->unsubscribeFromProfile($user);

        return redirect()->back()->with('profile_status', __('profile.flash.newsletter_unsubscribed'));
    }
}
