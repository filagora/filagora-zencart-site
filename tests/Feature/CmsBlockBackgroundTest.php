<?php

namespace Tests\Feature;

use Filagora\Cms\BlockTypes\BlockTypeRegistry;
use Filagora\Cms\Models\CmsBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsBlockBackgroundTest extends TestCase
{
    use RefreshDatabase;

    private function render(string $type, array $data): string
    {
        return view('cms.partials.block', ['block' => new CmsBlock(['type' => $type, 'data' => $data])])->render();
    }

    public function test_every_block_with_the_choice_draws_white_or_none_around_itself(): void
    {
        foreach (array_keys(app(BlockTypeRegistry::class)->all()) as $type) {
            if ($type === 'cta_band') {
                continue;
            }

            foreach (['white', 'none'] as $choice) {
                $this->assertStringContainsString("cms-block-bg cms-block-bg--{$choice}", $this->render($type, ['background' => $choice]), $type);
            }
        }
    }

    public function test_as_is_an_older_block_and_an_unknown_value_add_nothing(): void
    {
        foreach ([['background' => 'default'], [], ['background' => 'purple']] as $data) {
            $this->assertStringNotContainsString('cms-block-bg', $this->render('link_grid', $data));
        }
    }

    public function test_the_call_to_action_band_keeps_its_theme(): void
    {
        $this->assertStringNotContainsString('cms-block-bg', $this->render('cta_band', ['background' => 'white']));
    }

    public function test_an_old_type_name_takes_the_choice_too(): void
    {
        $this->assertStringContainsString('cms-block-bg--white', $this->render('download_hero', ['background' => 'white']));
    }

    public function test_the_choice_replaces_the_blocks_own_colour(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression('/\.cms-block-bg > section \{\s*background: transparent !important;/', $css);
        $this->assertMatchesRegularExpression('/\.cms-block-bg--white \{\s*background-color: #fff;/', $css);
    }
}
