<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * A moderator can ban from a member's page, without deleting a post first. Who may be banned, and
 * for how long, is covered with the other banning paths in ModeratorBanRulesTest.
 */
class MemberProfileBanTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_a_moderator_is_offered_a_ban_on_a_members_page(): void
    {
        $member = User::factory()->create(['username' => 'spammer']);

        $this->actingAs($this->moderator())->get(route('members.show', $member))
            ->assertOk()
            ->assertSee('action="'.route('members.ban', $member).'"', false)
            ->assertSee('Ban spammer');
    }

    public function test_a_member_is_offered_no_ban_and_cannot_post_one(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('members.show', $member))
            ->assertOk()
            ->assertDontSee(route('members.ban', $member), false);
        $this->actingAs($other)->post(route('members.ban', $member), ['ban_duration' => 'permanent'])->assertForbidden();

        $this->assertFalse((bool) $member->fresh()->is_banned);
    }

    public function test_a_moderator_cannot_ban_themselves(): void
    {
        $moderator = $this->moderator();

        $this->actingAs($moderator)->get(route('members.show', $moderator))
            ->assertOk()
            ->assertDontSee(route('members.ban', $moderator), false);
        $this->actingAs($moderator)->post(route('members.ban', $moderator), ['ban_duration' => 'permanent'])->assertForbidden();

        $this->assertFalse((bool) $moderator->fresh()->is_banned);
    }

    public function test_the_ban_keeps_its_reason_and_length_and_shows_on_the_page(): void
    {
        $member = User::factory()->create(['username' => 'spammer']);
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->post(route('members.ban', $member), ['ban_duration' => '7d', 'ban_reason' => 'Spam links'])
            ->assertRedirect(route('members.show', $member))
            ->assertSessionHas('members_status', 'spammer has been banned.');

        $fresh = $member->fresh();
        $this->assertTrue($fresh->isCurrentlyBanned());
        $this->assertSame('Spam links', $fresh->ban_reason);
        $this->assertSame(now()->addDays(7)->toDateString(), $fresh->banned_until->toDateString());

        $this->actingAs($moderator)->get(route('members.show', $member))->assertSee('Banned until');
    }

    public function test_only_moderators_see_that_a_member_is_banned(): void
    {
        $member = User::factory()->create(['is_banned' => true, 'banned_at' => now(), 'banned_until' => null]);

        $this->actingAs($this->moderator())->get(route('members.show', $member))->assertSee('Banned permanently');
        $this->actingAs(User::factory()->create())->get(route('members.show', $member))->assertDontSee('Banned permanently');
    }

    public function test_a_custom_ban_needs_a_future_end_date_and_the_form_stays_open(): void
    {
        $member = User::factory()->create();

        $this->actingAs($this->moderator())
            ->from(route('members.show', $member))
            ->followingRedirects()
            ->post(route('members.ban', $member), ['ban_duration' => 'custom'])
            ->assertSee('Choose an end date for a custom-length ban.')
            ->assertSee('data-member-ban open', false);

        $this->assertFalse((bool) $member->fresh()->is_banned);
    }

    private function moderator(): User
    {
        $moderator = User::factory()->create();
        $this->grantEntitlement($moderator, 'operator.forum.moderate_frontend');

        return $moderator;
    }
}
