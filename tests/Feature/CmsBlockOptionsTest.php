<?php

namespace Tests\Feature;

use Filagora\Cms\Models\CmsBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsBlockOptionsTest extends TestCase
{
    use RefreshDatabase;

    private function render(string $type, array $data): string
    {
        return view('cms.partials.block', ['block' => new CmsBlock(['type' => $type, 'data' => $data])])->render();
    }

    public function test_a_feature_list_can_be_numbered_and_set_in_columns(): void
    {
        $html = $this->render('feature_list', ['items' => ['One', 'Two'], 'list_style' => 'numbered', 'columns' => 3]);

        $this->assertStringContainsString('<ol', $html);
        $this->assertStringContainsString('list-decimal', $html);
        $this->assertStringContainsString('lg:columns-3', $html);
    }

    public function test_a_feature_list_saved_before_the_choices_is_one_bulleted_column(): void
    {
        $html = $this->render('feature_list', ['items' => ['One']]);

        $this->assertStringContainsString('<ul', $html);
        $this->assertStringContainsString('list-disc', $html);
        $this->assertStringNotContainsString('columns-', $html);
    }

    public function test_a_call_to_action_band_with_no_background_has_dark_text_and_buttons_that_show(): void
    {
        $html = $this->render('cta_band', [
            'title' => 'Join', 'theme' => 'none', 'primary_label' => 'Go', 'primary_url' => '/go', 'secondary_label' => 'More', 'secondary_url' => '/more',
        ]);

        preg_match('/<section class="([^"]*)"/', $html, $section);

        $this->assertStringNotContainsString('bg-', $section[1]);
        $this->assertStringNotContainsString('text-white', $html);
        $this->assertStringNotContainsString('ui-btn-secondary-on-dark', $html);
        $this->assertStringContainsString('ui-btn-primary', $html);
    }

    public function test_an_icon_callout_shows_its_image_in_place_of_the_icon(): void
    {
        $with = $this->render('icon_callout', ['icon_class' => 'fa-solid fa-star', 'image_url' => '/storage/cms-media/team.png', 'image_alt' => 'The team']);
        $without = $this->render('icon_callout', ['icon_class' => 'fa-solid fa-star', 'image_url' => '']);

        $this->assertStringContainsString('src="/storage/cms-media/team.png" alt="The team"', $with);
        $this->assertStringNotContainsString('fa-star', $with);
        $this->assertStringContainsString('fa-star', $without);
        $this->assertStringNotContainsString('<img', $without);
    }

    public function test_the_accordion_list_sits_closer_to_the_top_with_more_room_around_its_text(): void
    {
        $html = $this->render('accordion_list', ['title' => 'Features', 'body' => 'Some text.', 'items' => []]);

        $this->assertStringContainsString('pt-6 pb-12 sm:pt-8 sm:pb-16', $html);
        $this->assertStringContainsString('mb-12', $html);
        $this->assertStringContainsString('mt-6 text-[1rem]', $html);
    }

    public function test_a_level_one_heading_typed_in_markdown_is_styled_as_a_heading(): void
    {
        $this->assertStringContainsString('<h1>Typed</h1>', $this->render('accordion_list', ['body' => '# Typed']));
        $this->assertMatchesRegularExpression('/\.cms-markdown\) h1\s*\{\s*@apply [^;]*\btext-4xl\b/', file_get_contents(resource_path('css/app.css')));
    }

    public function test_headings_typed_in_the_dark_bands_body_stay_light(): void
    {
        $this->assertStringContainsString('cms-markdown--on-dark', $this->render('cta_band', ['body' => '# Typed', 'theme' => 'dark']));
        $this->assertStringNotContainsString('cms-markdown--on-dark', $this->render('cta_band', ['body' => '# Typed', 'theme' => 'warm']));
        $this->assertStringContainsString('.cms-markdown--on-dark :is(h1, h2, h3, h4)', file_get_contents(resource_path('css/app.css')));
    }
}
