<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Plugins\Enums\PluginStatus;
use Filagora\Plugins\Models\PluginType;
use Filagora\ZenCart\Models\Plugin;
use Filagora\ZenCart\Models\PluginRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

class PluginTopContributorsTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_a_plugin_counts_once_however_many_releases_it_has(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now(), 'username' => 'frequent_updater']);
        $other = User::factory()->create(['email_verified_at' => now(), 'username' => 'steady_author']);

        $busy = $this->plugin($owner, 'busy-plugin');
        foreach (['1.0.0', '1.0.1', '1.0.2', '1.0.3'] as $version) {
            $this->release($busy, $owner, $version);
        }

        $quiet = $this->plugin($other, 'quiet-plugin');
        $this->release($quiet, $other, '1.0.0');
        $second = $this->plugin($other, 'second-plugin');
        $this->release($second, $other, '1.0.0');

        // A release of someone else's plugin earns a point for that plugin, once.
        $this->release($quiet, $owner, '1.1.0');
        $this->release($quiet, $owner, '1.1.1');

        // Work that is not live earns nothing.
        $this->release($busy, $other, '9.9.9', PluginStatus::MODERATED);

        $counts = collect($this->get(route('plugins.index'))->assertOk()->viewData('topContributors'))
            ->pluck('count', 'label')
            ->sortKeys()
            ->all();

        $this->assertSame(['frequent_updater' => 2, 'steady_author' => 2], $counts);
    }

    private function plugin(User $owner, string $slug): Plugin
    {
        $type = PluginType::query()->firstOrCreate(['slug' => 'contrib-type'], ['name' => 'Contrib Type', 'is_active' => true, 'position' => 10]);

        return Plugin::query()->create(['name' => ucfirst($slug), 'slug' => $slug, 'plugin_type_id' => $type->id, 'owner_id' => $owner->id, 'status' => PluginStatus::ACTIVE->value]);
    }

    private function release(Plugin $plugin, User $uploader, string $version, PluginStatus $status = PluginStatus::ACTIVE): PluginRelease
    {
        return PluginRelease::query()->create(['plugin_id' => $plugin->id, 'uploaded_by_id' => $uploader->id, 'version' => 'v'.$version, 'zip_path' => 'plugins/x.zip', 'zip_filename' => 'x.zip', 'status' => $status->value, 'encapsulated' => 'unknown']);
    }
}
