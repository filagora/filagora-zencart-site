<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CheckSignaturesCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function signatures(): array
    {
        return [
            'plain text' => ['Happy to be Zenning today.', []],
            'one business link' => ['[My shop](https://shop.example.com)', []],
            'exactly 250 characters' => [str_repeat('é', 250), []],
            '251 characters' => [str_repeat('é', 251), ['length']],
            'line breaks count once' => [str_repeat('a', 124)."\r\n".str_repeat('a', 125), []],
            'markdown image' => ['![logo](https://shop.example.com/a.png)', ['images']],
            'shortcut image' => ["![logo]\n\n[logo]: https://shop.example.com/a.png", ['images']],
            'image with brackets in its text' => ['![a [b]](https://shop.example.com/a.png)', ['images']],
            'bbcode image' => ['[IMG]https://shop.example.com/a.png[/IMG]', ['images']],
            'html image' => ['<img src="x.png">', ['images']],
            'attachment' => ['[ATTACH=CONFIG]12[/ATTACH]', ['images']],
            'affiliate parameter' => ['https://host.example.com/?aff=123', ['affiliate']],
            'affiliate host' => ['www.shareasale.com/r.cfm', ['affiliate']],
            'amazon tag' => ['https://www.amazon.com/dp/B000?tag=me-20', ['affiliate']],
            'code host' => ['[My plugin](https://github.com/someone/plugin)', ['plugin_link']],
            'offsite zip' => ['https://shop.example.com/plugin.zip', ['plugin_link']],
            'download area' => ['https://www.zen-cart.com/downloads.php?do=file&id=1', []],
            'two external links' => ['https://a.example.com https://b.example.com', []],
            'three external links' => ['https://a.example.com https://b.example.com https://c.example.com', ['links']],
            'zen cart links are not counted' => ['https://www.zen-cart.com/a https://docs.zen-cart.com/b https://a.example.com https://b.example.com', []],
        ];
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('signatures')]
    public function test_a_signature_is_reported_for_the_rules_it_breaks(string $signature, array $expected): void
    {
        $this->member($signature);

        $rows = $this->csv();

        $this->assertSame($expected, array_column($rows, 'rule'));
    }

    public function test_the_report_changes_nothing_and_sends_nothing(): void
    {
        Notification::fake();
        $member = $this->member('![logo](https://shop.example.com/a.png)'.str_repeat('a', 300));
        $before = $member->fresh()->getAttributes();

        $this->artisan('signatures:check')
            ->expectsOutputToContain('length: 1')
            ->expectsOutputToContain('images: 1')
            ->assertSuccessful();

        $this->assertSame($before, $member->fresh()->getAttributes());
        Notification::assertNothingSent();
    }

    public function test_it_can_be_limited_to_a_member_and_a_rule(): void
    {
        $first = $this->member(str_repeat('a', 251));
        $second = $this->member('![x](https://shop.example.com/a.png)'.str_repeat('a', 251));

        $this->assertSame([(string) $first->id], array_column($this->csv(['--user' => $first->id]), 'user_id'));
        $this->assertSame([(string) $second->id], array_column($this->csv(['--rule' => ['images']]), 'user_id'));
    }

    public function test_it_can_be_limited_to_members_who_posted_since_a_date(): void
    {
        $this->member(str_repeat('a', 251));

        $this->assertSame([], $this->csv(['--active-since' => '2020-01-01']));
    }

    public function test_unknown_rules_and_bad_dates_are_refused(): void
    {
        $this->artisan('signatures:check', ['--rule' => ['nope']])->assertFailed();
        $this->artisan('signatures:check', ['--active-since' => 'soonish'])->assertFailed();
    }

    public function test_the_csv_cannot_be_written_inside_the_application(): void
    {
        $this->artisan('signatures:check', ['--csv' => base_path('signatures.csv')])->assertFailed();

        $this->assertFileDoesNotExist(base_path('signatures.csv'));
    }

    public function test_a_spreadsheet_formula_in_a_signature_is_defused(): void
    {
        $this->member('=HYPERLINK("x")'.str_repeat('a', 251));

        $this->assertStringStartsWith("'=", $this->csv()[0]['signature']);
    }

    public function test_member_text_is_not_read_as_console_markup(): void
    {
        $this->member('<href=https://evil.example.com>click</>'.str_repeat('a', 251));

        Artisan::call('signatures:check');

        $this->assertStringContainsString('<href=https://evil.example.com>click</>', Artisan::output());
    }

    private function member(string $signature): User
    {
        return User::factory()->create(['signature' => $signature, 'signature_format' => 'markdown']);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return list<array<string, string>>
     */
    private function csv(array $options = []): array
    {
        $path = tempnam(sys_get_temp_dir(), 'sig');
        $this->assertSame(0, Artisan::call('signatures:check', $options + ['--csv' => $path]));

        $lines = array_map(
            fn (string $line): array => str_getcsv($line, escape: ''),
            file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        );
        unlink($path);
        $header = array_shift($lines);

        return array_map(fn (array $line): array => array_combine($header, $line), $lines);
    }
}
