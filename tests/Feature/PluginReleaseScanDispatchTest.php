<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SecurityMailNotification;
use Filagora\Plugins\Enums\PluginStatus;
use Filagora\Plugins\Models\PluginType;
use Filagora\PluginsSecurity\Analysis\AnalyzerResult;
use Filagora\PluginsSecurity\Analysis\Analyzers;
use Filagora\PluginsSecurity\Analysis\ScanContext;
use Filagora\PluginsSecurity\Contracts\ReleaseAnalyzer;
use Filagora\PluginsSecurity\Enums\ScanTrigger as SecurityScanTrigger;
use Filagora\PluginsSecurity\Jobs\ScanReleaseJob;
use Filagora\ZenCart\Models\Plugin;
use Filagora\ZenCart\Models\PluginRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;
use ZipArchive;

class PluginReleaseScanDispatchTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config()->set('filagora-plugins-security.scanner.dispatch_on_upload', true);
    }

    private function zipUpload(array $entries, string $filename = 'plugin.zip'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'scan-dispatch-').'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($entries as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();

        return new UploadedFile($path, $filename, 'application/zip', null, true);
    }

    public function test_new_plugin_submission_queues_a_security_scan_for_the_first_release(): void
    {
        Bus::fake([ScanReleaseJob::class]);

        $user = User::factory()->create();
        $type = PluginType::query()->create(['name' => 'Layout', 'slug' => 'layout', 'is_active' => true]);

        $this->actingAs($user)->post(route('plugins.store'), [
            'accept_terms' => '1',
            'name' => 'Scanned Plugin',
            'plugin_type_id' => $type->id,
            'release_version' => '1.0.0',
            'release_encapsulated' => 'unknown',
            'release_zip_file' => $this->zipUpload(['my-plugin/index.php' => "<?php return true;\n"]),
        ])->assertRedirect();

        $release = PluginRelease::query()->firstOrFail();

        Bus::assertDispatched(
            ScanReleaseJob::class,
            fn (ScanReleaseJob $job): bool => $job->releaseId === $release->id
                && $job->trigger === SecurityScanTrigger::UPLOAD
                && $job->triggeredById === $user->id,
        );
    }

    public function test_adding_a_release_to_an_existing_plugin_queues_a_scan(): void
    {
        Bus::fake([ScanReleaseJob::class]);

        $owner = User::factory()->create();
        $type = PluginType::query()->create(['name' => 'Layout', 'slug' => 'layout', 'is_active' => true]);
        $plugin = Plugin::query()->create([
            'name' => 'Existing',
            'slug' => 'existing',
            'plugin_type_id' => $type->id,
            'owner_id' => $owner->id,
            'status' => PluginStatus::ACTIVE->value,
        ]);

        $this->actingAs($owner)->post(route('plugins.release.store', $plugin), [
            'accept_terms' => '1',
            'version' => '2.0.0',
            'encapsulated' => 'unknown',
            'zip_file' => $this->zipUpload(['existing/x.php' => "<?php return 1;\n"]),
        ])->assertRedirect();

        $release = $plugin->releases()->where('version', 'v2.0.0')->firstOrFail();

        Bus::assertDispatched(
            ScanReleaseJob::class,
            fn (ScanReleaseJob $job): bool => $job->releaseId === $release->id,
        );
    }

    public function test_a_live_upload_is_held_when_its_scan_does_not_finish(): void
    {
        Notification::fake();
        config()->set('filagora-plugins.mail.support_email', 'support@example.test');
        app(Analyzers::class)->register(new class implements ReleaseAnalyzer
        {
            public function name(): string
            {
                return 'stops';
            }

            public function version(): string
            {
                return '1';
            }

            public function isAvailable(): bool
            {
                return true;
            }

            public function analyze(ScanContext $context): AnalyzerResult
            {
                return AnalyzerResult::failed('stopped');
            }
        });

        // A moderator's own upload goes live at once.
        $moderator = User::factory()->create();
        $this->grantEntitlement($moderator, 'operator.plugin.moderate');
        $type = PluginType::query()->create(['name' => 'Layout', 'slug' => 'layout', 'is_active' => true]);

        $this->actingAs($moderator)->post(route('plugins.store'), [
            'accept_terms' => '1',
            'name' => 'Half Checked Plugin',
            'plugin_type_id' => $type->id,
            'release_version' => '1.0.0',
            'release_encapsulated' => 'unknown',
            'release_zip_file' => $this->zipUpload(['my-plugin/index.php' => "<?php return true;\n"]),
        ])->assertRedirect();

        $release = PluginRelease::query()->firstOrFail();
        $this->assertSame(PluginStatus::QUARANTINED, $release->status);
        $this->assertSame(PluginStatus::ACTIVE->value, $release->status_before_quarantine);
        Notification::assertSentOnDemand(SecurityMailNotification::class, fn (SecurityMailNotification $n): bool => $n->kind === 'scan_incomplete');
    }
}
