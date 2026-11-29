<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Filagora\Ai\Models\AiChatConversation;
use Filagora\Ai\Models\AiChatMessage;
use Filagora\Ai\Models\AiChatUsage;
use Filagora\Compliance\Models\PrivacyRequest;
use Filagora\Compliance\Services\PersonalDataExport;
use Filagora\Compliance\Services\PrivacyRequests;
use Filagora\Newsletters\Models\NewsletterSubscriber;
use Filagora\Newsletters\Services\Subscribers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ErasureCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_export_and_erasure_cover_newsletters_profile_text_and_the_old_forum_link(): void
    {
        $member = User::factory()->create(['email_verified_at' => now()]);
        $member->forceFill(['biography' => 'About me', 'location' => 'Leeds', 'interests' => 'Carts', 'occupation' => 'Developer', 'user_title' => 'Regular'])->save();
        DB::table('legacy_import_user_maps')->insert(['legacy_user_id' => 900001, 'user_id' => $member->id, 'legacy_username' => 'old name', 'legacy_email' => 'old-forum@example.test']);

        $subscribers = app(Subscribers::class);
        $first = $member->email;
        $subscribers->subscribeFromProfile($member);
        $member->forceFill(['email' => 'second-address@example.test'])->save();
        $subscribers->unlinkUserForEmailChange($member, $first);
        $subscribers->subscribeFromProfile($member);

        $export = app(PersonalDataExport::class)->build($member);

        $this->assertCount(2, $export['newsletters']['subscriptions']);
        $this->assertSame('old name', $export['old_forum']['accounts'][0]['link']['legacy_username']);

        $viewer = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($viewer)->get(route('members.show', $member))->assertOk()->assertSee('Leeds');

        $request = PrivacyRequest::query()->create(['user_id' => $member->id, 'type' => 'erasure', 'request_details' => 'Please'])->refresh();
        app(PrivacyRequests::class)->fulfilErasure($request, User::factory()->create());

        $this->assertSame(2, NewsletterSubscriber::query()->where('email', 'like', 'erased-subscriber-%')->count());
        $this->assertSame(0, NewsletterSubscriber::query()->sendable()->count());
        $this->assertFalse(DB::table('legacy_import_user_maps')->where('user_id', $member->id)->exists());

        $member->refresh();

        foreach (['biography', 'location', 'interests', 'occupation', 'user_title'] as $column) {
            $this->assertNull($member->getAttribute($column), $column);
        }

        $this->actingAs($viewer)->get(route('members.show', $member))->assertOk()->assertDontSee('Leeds')->assertDontSee('About me');
    }

    public function test_an_export_and_erasure_cover_access_contacts_notifications_and_chats(): void
    {
        $member = User::factory()->create(['email_verified_at' => now(), 'username' => 'leaving-member']);
        $friend = User::factory()->create(['email_verified_at' => now()]);
        $member->assignRole('super_admin');
        $friend->assignRole('super_admin');
        $member->createToken('Build server', ['plugins:read']);
        $friend->createToken('Friend key', ['plugins:read']);
        Contact::query()->create(['user_id' => $member->id, 'contact_user_id' => $friend->id]);
        Contact::query()->create(['user_id' => $friend->id, 'contact_user_id' => $member->id]);

        foreach ([[$member, $friend, 'to the member'], [$friend, $member, 'about the member'], [$friend, $friend, 'kept']] as [$to, $actor, $title]) {
            $to->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'bell', 'data' => ['title' => $title, 'actor_id' => $actor->id]]);
        }

        $conversation = AiChatConversation::query()->create(['user_id' => $member->id, 'title' => 'My question']);
        AiChatMessage::query()->create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => 'How do I ship?']);
        AiChatUsage::query()->create(['conversation_id' => $conversation->id, 'user_id' => $member->id, 'provider' => 'fake', 'model' => 'm', 'context' => 'ai_chat_reply', 'input_tokens' => 1, 'output_tokens' => 1, 'estimated_cost_usd' => 0.1, 'cost_basis' => 'estimated', 'succeeded' => true]);

        $export = app(PersonalDataExport::class)->build($member);

        $this->assertSame('leaving-member', $export['user']['username']);
        $this->assertSame(['super_admin'], $export['account']['roles']);
        $this->assertSame('Build server', $export['account']['api_keys'][0]['name']);
        $this->assertSame('to the member', $export['account']['notifications'][0]['data']['title']);
        $this->assertSame('How do I ship?', $export['ai']['conversations'][0]['messages'][0]['content']);

        $request = PrivacyRequest::query()->create(['user_id' => $member->id, 'type' => 'erasure', 'request_details' => 'Please'])->refresh();
        app(PrivacyRequests::class)->fulfilErasure($request, User::factory()->create());

        $erased = User::query()->findOrFail($member->id);
        $this->assertSame(0, $erased->tokens()->count());
        $this->assertFalse($erased->hasRole('super_admin'));
        $this->assertSame(0, $erased->notifications()->count());
        $this->assertSame(0, Contact::query()->where('user_id', $member->id)->orWhere('contact_user_id', $member->id)->count());
        $this->assertSame(['kept'], $friend->notifications()->get()->pluck('data.title')->all());
        $this->assertSame(1, $friend->tokens()->count());
        $this->assertTrue(User::query()->findOrFail($friend->id)->hasRole('super_admin'));
        $this->assertFalse(AiChatConversation::query()->exists());
        $this->assertFalse(AiChatMessage::query()->exists());
        $this->assertSame(1, AiChatUsage::query()->whereNull('user_id')->count());
    }
}
