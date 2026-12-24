<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Plugins\Models\PluginType;
use Filagora\PluginsSecurity\Analysis\ArchiveExtractor;
use Filagora\ZenCart\Models\Plugin;
use Filagora\ZenCart\Models\ZcVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;
use ZipArchive;

class PluginArchiveCheckTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_a_plugin_upload_and_a_scan_hold_an_archive_to_what_it_really_unpacks_to(): void
    {
        Notification::fake();
        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);
        $type = PluginType::query()->create(['name' => 'Payment Modules', 'slug' => 'payment-modules', 'is_active' => true, 'position' => 10]);
        $version = ZcVersion::query()->create(['version' => '2.0.0', 'is_active' => true, 'position' => 10]);

        $submit = fn (string $name, UploadedFile $file) => $this->actingAs($user)->post(route('plugins.store'), [
            'accept_terms' => '1',
            'name' => $name,
            'plugin_type_id' => $type->id,
            'description' => 'A plugin',
            'github_repository_url' => 'https://github.com/example/plugin',
            'release_version' => '1.0.0',
            'release_zip_file' => $file,
            'release_changelog' => 'Initial release',
            'release_encapsulated' => 'unknown',
            'release_zc_versions' => [$version->id],
        ]);

        $refused = [
            'Wrong Size' => $this->zip(declare: 10),
            'Other Compression' => $this->zip(method: ZipArchive::CM_BZIP2),
        ];

        foreach ($refused as $name => $file) {
            $submit($name, $file)->assertSessionHasErrors('release_zip_file');
            $this->assertFalse(Plugin::query()->where('name', $name)->exists(), $name);

            $before = glob(sys_get_temp_dir().'/filagora-scan-*');

            try {
                app(ArchiveExtractor::class)->extract($file->getPathname());
                $this->fail("{$name} was unpacked.");
            } catch (RuntimeException) {
                $this->assertSame($before, glob(sys_get_temp_dir().'/filagora-scan-*'));
            }
        }

        $good = $this->zip();
        $extracted = app(ArchiveExtractor::class)->extract($good->getPathname());
        $this->assertSame(200_000, filesize($extracted['path'].'/plugin/data.txt'));
        $extracted['cleanup']();

        $submit('Ordinary Plugin', $good)->assertSessionHasNoErrors()->assertRedirect(route('plugins.index'));
        $this->assertTrue(Plugin::query()->where('name', 'Ordinary Plugin')->exists());
    }

    public function test_a_plugin_upload_is_refused_when_its_paths_cannot_all_be_unpacked(): void
    {
        Notification::fake();
        Storage::fake('public');
        $user = User::factory()->create(['email_verified_at' => now()]);
        $type = PluginType::query()->create(['name' => 'Payment Modules', 'slug' => 'payment-modules', 'is_active' => true, 'position' => 10]);
        $path = (string) tempnam(sys_get_temp_dir(), 'plugin-check-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('plugin/data', 'x');
        $zip->addFromString('plugin/data/more.txt', 'x');
        $zip->close();

        $this->actingAs($user)->post(route('plugins.store'), [
            'accept_terms' => '1',
            'name' => 'Tangled Plugin',
            'plugin_type_id' => $type->id,
            'release_version' => '1.0.0',
            'release_encapsulated' => 'unknown',
            'release_zip_file' => new UploadedFile($path, 'plugin.zip', 'application/zip', null, true),
        ])->assertSessionHasErrors('release_zip_file');

        $this->assertFalse(Plugin::query()->where('name', 'Tangled Plugin')->exists());
    }

    /**
     * A ZIP with one 200,000 byte file. `$declare` rewrites the size the archive says it has.
     */
    private function zip(int $method = ZipArchive::CM_DEFLATE, ?int $declare = null): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'plugin-check-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('plugin/data.txt', str_repeat('a', 200_000));
        $zip->setCompressionName('plugin/data.txt', $method);
        $zip->close();

        if ($declare !== null) {
            $archive = (string) file_get_contents($path);
            $archive = substr_replace($archive, pack('V', $declare), strpos($archive, "PK\x03\x04") + 22, 4);
            $archive = substr_replace($archive, pack('V', $declare), strpos($archive, "PK\x01\x02") + 24, 4);
            file_put_contents($path, $archive);
        }

        return new UploadedFile($path, 'plugin.zip', 'application/zip', null, true);
    }
}
