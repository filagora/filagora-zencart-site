<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Entitlements\Models\UserEntitlementGrant;
use Filagora\Plugins\Enums\PluginStatus;
use Filagora\Plugins\Filament\Resources\PluginReleases\Pages\EditPluginRelease;
use Filagora\Plugins\Models\PluginType;
use Filagora\Plugins\Release\ReleaseInput;
use Filagora\Plugins\Services\Releases;
use Filagora\PluginsSecurity\Jobs\ScanReleaseJob;
use Filagora\ZenCart\Plugins\ManifestPluginId;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class ReplacePluginReleaseFileTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_moderator_replaces_the_file_of_a_release_from_the_dashboard(): void
    {
        Storage::fake((string) config('filagora-plugins.storage.disk'));
        Queue::fake();
        config(['filagora-plugins-security.scanner.dispatch_on_upload' => true]);

        $moderator = User::factory()->create(['email_verified_at' => now()]);
        foreach (['operator.plugin.moderate', 'operator.plugin.auto_publish'] as $key) {
            UserEntitlementGrant::query()->create(['user_id' => $moderator->id, 'entitlement_key' => $key, 'grant_type' => 'manual', 'starts_at' => now()->subMinute()]);
        }
        $this->actingAs($moderator);
        Filament::setCurrentPanel(Filament::getPanel('dashboard'));

        $type = PluginType::query()->create(['name' => 'Replace Type', 'slug' => 'replace-type', 'is_active' => true, 'position' => 10]);
        $release = app(Releases::class)->submitPlugin(
            $moderator,
            ['name' => 'Replace Me', 'plugin_type_id' => $type->id],
            new ReleaseInput('1.0.0', $this->zip('first'), extra: ['encapsulated' => 'yes']),
        );
        $oldPath = $release->zip_path;
        Queue::fake();

        Livewire::test(EditPluginRelease::class, ['record' => $release->getKey()])
            ->callAction('replaceFile', ['zip_file' => $this->zip('second')])
            ->assertHasNoActionErrors()
            ->assertNotified('The file was replaced.');

        $release->refresh();
        $disk = Storage::disk((string) config('filagora-plugins.storage.disk'));
        $path = $disk->path($release->zip_path);

        $this->assertNotSame($oldPath, $release->zip_path);
        $disk->assertMissing($oldPath);
        $this->assertSame(PluginStatus::ACTIVE, $release->status);
        $this->assertSame($release->plugin->versionCheckId(), (new ManifestPluginId)->read($path));
        $this->assertSame(hash_file('sha256', $path), $release->checksum_sha256);
        Queue::assertPushed(ScanReleaseJob::class, fn (ScanReleaseJob $job): bool => $job->releaseId === $release->id);
    }

    private function zip(string $marker): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'replace-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('zc_plugins/replace_me/v1.0.0/manifest.php', "<?php\n\nreturn [\n    'pluginName' => '{$marker}',\n    'pluginId' => 0,\n];\n");
        $zip->close();

        return UploadedFile::fake()->createWithContent("{$marker}.zip", (string) file_get_contents($path));
    }
}
