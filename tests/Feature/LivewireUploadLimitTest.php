<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Entitlements\Models\UserEntitlementGrant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LivewireUploadLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_plugin_moderator_may_upload_a_file_as_large_as_a_member_may_submit(): void
    {
        $moderator = User::factory()->create();
        UserEntitlementGrant::query()->create([
            'user_id' => $moderator->id,
            'entitlement_key' => 'operator.plugin.moderate',
            'grant_type' => 'manual',
            'starts_at' => now()->subMinute(),
        ]);

        $this->actingAs($moderator);

        $this->upload(20 * 1024)->assertOk();
        $this->upload(102401)->assertUnprocessable();
    }

    public function test_everyone_else_keeps_the_default_limit(): void
    {
        $this->upload(20 * 1024)->assertUnprocessable();

        $this->actingAs(User::factory()->create());

        $this->upload(20 * 1024)->assertUnprocessable();
        $this->upload(1024)->assertOk();
    }

    private function upload(int $kilobytes): TestResponse
    {
        Storage::fake('tmp-for-tests');

        return $this->post(
            URL::temporarySignedRoute('livewire.upload-file', now()->addMinute(), absolute: false),
            ['files' => [UploadedFile::fake()->create('plugin.zip', $kilobytes, 'application/zip')]],
            ['Accept' => 'application/json'],
        );
    }
}
