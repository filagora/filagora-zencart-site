<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\IntendedPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RedirectTargetTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function offSiteTargets(): array
    {
        return [
            'protocol relative' => ['//evil.example/x'],
            'backslash' => ['/\\evil.example/x'],
            'tab' => ["/\t/evil.example/x"],
            'own host, protocol relative path' => ['{site}//evil.example/x'],
            'own host twice' => ['{site}//{host}//evil.example/x'],
            'own host, backslash path' => ['{site}/\\evil.example/x'],
        ];
    }

    #[DataProvider('offSiteTargets')]
    public function test_a_target_that_leaves_the_site_is_dropped(string $target): void
    {
        $this->assertNull(IntendedPath::sanitize($this->onThisSite($target)));
    }

    #[DataProvider('offSiteTargets')]
    public function test_signing_in_never_leaves_the_site(string $target): void
    {
        $user = User::factory()->create(['password' => Hash::make('current-password-1'), 'email_verified_at' => now()]);

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'current-password-1',
            'intended' => $this->onThisSite($target),
        ])->assertRedirect(route('home'));
    }

    public function test_paths_on_the_site_are_kept(): void
    {
        $this->assertSame('/profile?tab=details', IntendedPath::sanitize('/profile?tab=details'));
        $this->assertSame('/threads/1', IntendedPath::sanitize(url('/threads/1')));
        $this->assertSame('/', IntendedPath::sanitize(url('/')));
    }

    private function onThisSite(string $target): string
    {
        return str_replace(['{site}', '{host}'], [rtrim(url('/'), '/'), (string) parse_url(url('/'), PHP_URL_HOST)], $target);
    }
}
