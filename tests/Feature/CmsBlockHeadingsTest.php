<?php

namespace Tests\Feature;

use Filagora\Cms\BlockTypes\BlockTypeRegistry;
use Filagora\Cms\Models\CmsBlock;
use Filagora\Cms\Models\CmsPage;
use Filagora\ZenCart\Cms\BlockHeadings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsBlockHeadingsTest extends TestCase
{
    use RefreshDatabase;

    private function render(string $type, array $data): string
    {
        return view('cms.partials.block', ['block' => new CmsBlock(['type' => $type, 'data' => $data])])->render();
    }

    /** Data as the dashboard saves it for a new block of the type, with the two headings filled. */
    private function withHeadings(string $type, string $heading, string $subheading, array $more = []): array
    {
        $blockType = app(BlockTypeRegistry::class)->get($type);
        $hero = BlockHeadings::titleIsHeading($type);
        $data = $blockType->hydrate([]);

        $data[$hero ? 'title' : 'heading'] = $heading;
        $data[! $hero && array_key_exists('title', $data) ? 'title' : 'subheading'] = $subheading;

        return $blockType->normalize($more + $data);
    }

    /** The text of every element of one level, trimmed. */
    private function headings(string $html, int $level): array
    {
        preg_match_all("/<h{$level}\\b[^>]*>(.*?)<\\/h{$level}>/s", $html, $found);

        return array_map(fn (string $text): string => trim($text), $found[1]);
    }

    public function test_every_block_type_draws_its_heading_and_sub_heading_exactly_once(): void
    {
        foreach (array_keys(app(BlockTypeRegistry::class)->all()) as $type) {
            $html = $this->render($type, $this->withHeadings($type, 'Main words', 'Second words'));

            $this->assertSame(['Main words'], array_values(array_intersect($this->headings($html, 1), ['Main words'])), "{$type}: h1");
            $this->assertSame(['Second words'], array_values(array_intersect($this->headings($html, 2), ['Second words'])), "{$type}: h2");
            $this->assertSame(1, substr_count($html, 'Main words'), "{$type}: heading drawn once");
            $this->assertSame(1, substr_count($html, 'Second words'), "{$type}: sub-heading drawn once");
        }
    }

    public function test_blank_headings_draw_nothing(): void
    {
        foreach (array_keys(app(BlockTypeRegistry::class)->all()) as $type) {
            $html = $this->render($type, $this->withHeadings($type, '', ''));

            $this->assertNotContains('', [...$this->headings($html, 1), ...$this->headings($html, 2)], "{$type}: empty heading");
        }
    }

    public function test_a_block_saved_before_the_headings_existed_still_shows_its_title(): void
    {
        $this->assertSame(['Old title'], $this->headings($this->render('accordion_list', ['title' => 'Old title']), 2));
        $this->assertSame(['Old title'], $this->headings($this->render('about_hero', ['title' => 'Old title']), 1));
    }

    public function test_the_alignment_choice_applies_to_both_headings_and_the_default_adds_nothing(): void
    {
        $aligned = $this->render('divider', $this->withHeadings('divider', 'Main words', 'Second words', ['heading_align' => 'right']));
        $designed = $this->render('divider', $this->withHeadings('divider', 'Main words', 'Second words'));

        $this->assertSame(2, substr_count($aligned, '!text-right'));
        $this->assertStringNotContainsString('!text-', $designed);
    }

    public function test_the_block_label_never_shows_on_the_page(): void
    {
        $page = CmsPage::query()->create(['slug' => 'labels', 'title' => 'Labels', 'status' => 'published', 'published_at' => now()]);

        foreach ([
            ['Label of a plain block', ['style' => 'solid']],
            ['Label of a headed block', ['heading' => 'Typed heading']],
        ] as $order => [$name, $data]) {
            $page->blocks()->create(['type' => 'divider', 'name' => $name, 'sort_order' => $order, 'data' => $data, 'is_published' => true]);
        }

        $this->get('/pages/labels')
            ->assertOk()
            ->assertSee('Typed heading')
            ->assertDontSee('Label of a plain block')
            ->assertDontSee('Label of a headed block');
    }

    /** #74: the sub-heading is as large as the Link Grid's wherever a block draws one. */
    public function test_every_block_sub_heading_is_drawn_at_the_link_grids_size(): void
    {
        foreach (['link_grid', 'comparison_panel', 'split_info_panel', 'comparison_matrix', 'checklist_callout', 'icon_callout', 'donation_method', 'feature_list'] as $type) {
            $html = $this->render($type, $this->withHeadings($type, 'Main', 'Sub'));

            $this->assertMatchesRegularExpression('/<h2\b[^>]*class="[^"]*\btext-4xl\b[^"]*\bfont-black\b[^"]*"[^>]*>\s*Sub\s*<\/h2>/', $html, $type);
        }
    }
}
