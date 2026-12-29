<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Entitlements\Models\UserEntitlementGrant;
use Filagora\Plugins\Enums\PluginStatus;
use Filagora\Plugins\Models\PluginType;
use Filagora\ZenCart\Models\Plugin;
use Filagora\ZenCart\Models\PluginRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;
use ZipArchive;

class PluginPublishingRulesTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Notification::fake();
    }

    public function test_someone_elses_waiting_release_is_neither_offered_for_replacement_nor_replaced(): void
    {
        [$plugin, $owner] = $this->plugin();
        $waiting = $this->waiting($plugin, $owner);
        $stranger = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($stranger)
            ->get(route('plugins.release.new', $plugin))
            ->assertOk()
            ->assertDontSee('name="supersede_pending_releases"', false);

        $this->actingAs($stranger)
            ->post(route('plugins.release.store', $plugin), $this->payload('1.2.0') + ['supersede_pending_releases' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(PluginStatus::MODERATED, $waiting->refresh()->status);
        $this->assertSame(PluginStatus::MODERATED, PluginRelease::query()->where('version', 'v1.2.0')->firstOrFail()->status);
    }

    public function test_auto_publish_holds_a_release_of_someone_elses_plugin_for_review(): void
    {
        [$plugin] = $this->plugin();
        $trusted = User::factory()->create(['email_verified_at' => now()]);
        UserEntitlementGrant::query()->create(['user_id' => $trusted->id, 'entitlement_key' => 'operator.plugin.auto_publish', 'grant_type' => 'manual']);

        $this->actingAs($trusted)
            ->get(route('plugins.release.new', $plugin))
            ->assertOk()
            ->assertSeeText('New releases are pending review before they go live.');

        $this->actingAs($trusted)
            ->post(route('plugins.release.store', $plugin), $this->payload('1.2.0'))
            ->assertSessionHas('plugin_success', __('plugin.flash.release_pending_review'));

        $this->assertSame(PluginStatus::MODERATED, PluginRelease::query()->where('version', 'v1.2.0')->firstOrFail()->status);
    }

    public function test_a_release_needs_the_terms_ticked_and_the_form_links_to_them(): void
    {
        [$plugin, $owner] = $this->plugin();
        $url = 'https://docs.zen-cart.com/dev/plugins/rules/#addoncontribution-requirements';

        $this->actingAs($owner)
            ->get(route('plugins.release.new', $plugin))
            ->assertOk()
            ->assertSee('name="accept_terms"', false)
            ->assertSee($url, false)
            ->assertSee('https://docs.zen-cart.com/dev/plugins/github/#github-links-in-support-threads', false);

        $payload = $this->payload('1.2.0');
        unset($payload['accept_terms']);

        $this->actingAs($owner)
            ->post(route('plugins.release.store', $plugin), $payload)
            ->assertSessionHasErrors('accept_terms');

        $this->assertSame(0, PluginRelease::query()->where('version', 'v1.2.0')->count());
    }

    public function test_a_new_plugin_needs_the_terms_ticked_and_the_form_links_to_them(): void
    {
        [, $owner] = $this->plugin();

        $this->actingAs($owner)
            ->get(route('plugins.submit'))
            ->assertOk()
            ->assertSee('name="accept_terms"', false)
            ->assertSee('https://docs.zen-cart.com/dev/plugins/rules/#addoncontribution-requirements', false)
            ->assertSee('https://docs.zen-cart.com/dev/plugins/github/#github-links-in-support-threads', false);

        $this->actingAs($owner)
            ->post(route('plugins.store'), ['name' => 'Terms Plugin'])
            ->assertSessionHasErrors('accept_terms');

        $this->assertSame(0, Plugin::query()->where('name', 'Terms Plugin')->count());
    }

    public function test_web_uploads_are_limited_for_each_member_but_not_for_moderators(): void
    {
        [$plugin] = $this->plugin();
        $member = User::factory()->create(['email_verified_at' => now()]);
        $moderator = User::factory()->create(['email_verified_at' => now()]);
        UserEntitlementGrant::query()->create(['user_id' => $moderator->id, 'entitlement_key' => 'operator.plugin.moderate', 'grant_type' => 'manual']);

        // Both upload forms share the one allowance; a refused upload counts too.
        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $route = $attempt % 2 === 0 ? route('plugins.store') : route('plugins.release.store', $plugin);
            $this->actingAs($member)->post($route)->assertSessionHasErrors();
        }

        $this->actingAs($member)->post(route('plugins.release.store', $plugin))->assertTooManyRequests();
        $this->actingAs($member)->post(route('plugins.store'))->assertTooManyRequests();

        for ($attempt = 1; $attempt <= 22; $attempt++) {
            $this->actingAs($moderator)->post(route('plugins.release.store', $plugin))->assertSessionHasErrors();
        }
    }

    /**
     * @return array{0: Plugin, 1: User}
     */
    private function plugin(): array
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $type = PluginType::query()->create(['name' => 'Rules Type', 'slug' => 'rules-type', 'is_active' => true, 'position' => 10]);
        $plugin = Plugin::query()->create(['name' => 'Rules Plugin', 'slug' => 'rules-plugin', 'plugin_type_id' => $type->id, 'owner_id' => $owner->id, 'status' => PluginStatus::ACTIVE->value]);

        return [$plugin, $owner];
    }

    private function waiting(Plugin $plugin, User $uploader): PluginRelease
    {
        return PluginRelease::query()->create(['plugin_id' => $plugin->id, 'uploaded_by_id' => $uploader->id, 'version' => 'v1.1.0', 'zip_path' => 'plugins/rules.zip', 'zip_filename' => 'rules.zip', 'status' => PluginStatus::MODERATED->value, 'encapsulated' => 'unknown']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $version): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'plugin-rules-zip-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('rules_plugin/manifest.json', '{}');
        $zip->close();

        return ['accept_terms' => '1', 'version' => $version, 'zip_file' => new UploadedFile($path, 'rules.zip', 'application/zip', null, true), 'encapsulated' => 'unknown'];
    }
}
