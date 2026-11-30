<?php

namespace Tests\Unit;

use App\Markdown\ZenCartHtmlTransformer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * How long the old forum's tags take to rewrite in a long post.
 */
class PostRenderingCostTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function longPosts(): array
    {
        $many = static fn (string $piece): string => str_repeat($piece, intdiv(40000, strlen($piece)));

        return [
            'tags never closed' => [$many('[u]')],
            'every tag never closed' => [$many('[u][sup][sub][highlight][left][center][right][indent][spoiler][video][attach]')],
            'closed only at the start' => ['[/u][/color]'.$many('[u][color=red]')],
            'attributes never closed' => [$many('[color=')],
            'attributes never closed before an end tag' => [$many('[size=').'[/size]'],
            'opened and closed far apart' => [$many('[u]').$many('[/u]')],
            'nested without end' => [str_repeat('[spoiler]', 3000).str_repeat('[/spoiler]', 3000)],
        ];
    }

    #[DataProvider('longPosts')]
    public function test_a_long_post_renders_quickly(string $text): void
    {
        // Without the pattern compiler, which a server may run without.
        ini_set('pcre.jit', '0');

        $started = hrtime(true);

        (new ZenCartHtmlTransformer(static fn (): bool => false, static fn (): array => []))->transform('<p>'.$text.'</p>');

        $this->assertLessThan(1.0, (hrtime(true) - $started) / 1e9);
    }

    protected function tearDown(): void
    {
        ini_restore('pcre.jit');

        parent::tearDown();
    }

    public function test_ordinary_and_nested_tags_still_render(): void
    {
        $transformer = new ZenCartHtmlTransformer(static fn (): bool => false, static fn (): array => []);

        $this->assertSame(
            '<p><u>one <u>two</u></u> <span style="color:red;">three</span> [u]open</p>',
            $transformer->transform('<p>[u]one [u]two[/u][/u] [COLOR=red]three[/color] [u]open</p>'),
        );
        $this->assertSame(
            '<p>[sub]a <details><summary>More</summary>b</details></p>',
            $transformer->transform('<p>[sub]a [spoiler=More]b[/spoiler]</p>'),
        );
    }
}
