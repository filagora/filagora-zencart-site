<?php

namespace Tests\Feature;

use App\Actions\BanUserAction;
use App\Models\User;
use Filagora\Entitlements\Models\UserEntitlementGrant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Support\PostsLivewireUpdates;
use Tests\TestCase;

class BannedAccountAccessTest extends TestCase
{
    use PostsLivewireUpdates;
    use RefreshDatabase;

    public function test_a_banned_members_api_key_is_refused(): void
    {
        $user = User::factory()->create();
        $key = $user->createToken('cli', ['user:read'])->plainTextToken;

        $this->ban($user);

        $this->withToken($key)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_a_banned_members_key_is_refused_by_the_plugin_api(): void
    {
        $user = User::factory()->create();
        $this->grantEntitlement($user, 'api.plugins.read');
        $key = $user->createToken('cli', ['plugins:read'])->plainTextToken;

        $this->withToken($key)->getJson('/api/v1/plugins')->assertOk();

        $this->ban($user);
        Auth::forgetGuards();

        $this->withToken($key)->getJson('/api/v1/plugins')->assertUnauthorized();
    }

    public function test_a_key_works_again_once_a_ban_has_ended(): void
    {
        $user = User::factory()->create();
        $this->grantEntitlement($user, 'api.plugins.read');
        $key = $user->createToken('cli', ['plugins:read'])->plainTextToken;

        $this->ban($user, '1d');
        $this->withToken($key)->getJson('/api/v1/plugins')->assertUnauthorized();

        $this->travel(2)->days();
        Auth::forgetGuards();

        $this->withToken($key)->getJson('/api/v1/plugins')->assertOk();
    }

    public function test_an_expired_key_is_nobody_to_the_plugin_api(): void
    {
        $user = User::factory()->create();
        $this->grantEntitlement($user, 'api.plugins.read');
        $key = $user->createToken('cli', ['plugins:read'], now()->subMinute())->plainTextToken;

        $this->withToken($key)->getJson('/api/v1/plugins')->assertUnauthorized();
    }

    public function test_a_banned_member_is_signed_out_of_signed_in_only_pages(): void
    {
        $user = User::factory()->create();
        $this->ban($user);

        $this->actingAs($user)->get('/staff/cms/blocks/1/preview')->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_dashboard_page_updates_follow_a_ban(): void
    {
        $staff = $this->staff();
        $snapshot = $this->actingAs($staff)->pageSnapshot('/dashboard', 'dashboard');

        $this->ban($staff);
        Auth::forgetGuards();

        $this->actingAs($staff->fresh())->postLivewireUpdate($snapshot)->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_dashboard_page_updates_follow_current_access(): void
    {
        $staff = $this->staff();
        $snapshot = $this->actingAs($staff)->pageSnapshot('/dashboard', 'dashboard');

        UserEntitlementGrant::query()->where('user_id', $staff->id)->get()->each->delete();
        $this->app->forgetScopedInstances();
        Auth::forgetGuards();

        $this->actingAs($staff->fresh())->postLivewireUpdate($snapshot)->assertRedirect(route('home'));
    }

    private function staff(): User
    {
        $staff = User::factory()->create();
        $this->grantEntitlement($staff, 'operator.dashboard.access');

        return $staff;
    }

    private function ban(User $user, string $duration = 'permanent'): void
    {
        $administrator = User::factory()->create();
        $administrator->assignRole('super_admin');

        app(BanUserAction::class)->execute($administrator, $user, 'Test.', $duration);
    }
}
