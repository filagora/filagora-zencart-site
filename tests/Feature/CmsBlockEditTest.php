<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Cms\Filament\Resources\CmsBlocks\Pages\EditCmsBlock;
use Filagora\Cms\Filament\Resources\CmsPages\Pages\EditCmsPage;
use Filagora\Cms\Filament\Resources\CmsPages\RelationManagers\BlocksRelationManager;
use Filagora\Cms\Models\CmsBlock;
use Filagora\Cms\Models\CmsPage;
use Filagora\Cms\Services\PageDrafts;
use Filagora\Entitlements\Models\UserEntitlementGrant;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CmsBlockEditTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function blocksWithEntries(): array
    {
        return [
            'accordion list' => ['accordion_list', [
                'title' => 'Guides',
                'body' => 'Where to look.',
                'items' => [['title' => 'Admin Configuration', 'points' => ['Store details', 'Email options']]],
            ]],
            'provider grid' => ['provider_grid', [
                'title' => 'Hosting',
                'body' => 'Companies that host stores.',
                'surface' => 'soft',
                'columns' => 3,
                'items' => [[
                    'name' => 'Example Host',
                    'url' => 'https://host.example.test',
                    'image_url' => 'https://host.example.test/logo.png',
                    'image_asset_id' => null,
                    'logo_html' => '',
                    'badge' => 'Partner',
                    'cta_label' => 'Visit',
                    'dark_logo_background' => true,
                    'tags' => ['Hosting', 'Support'],
                    'body' => 'Managed hosting.',
                ]],
            ]],
            'home value grid' => ['home_value_grid', [
                'eyebrow' => 'Why',
                'title' => 'Own your store',
                'items' => [['icon_class' => 'fa fa-check', 'title' => 'No fees', 'body' => 'Open source.', 'url' => '/about', 'highlight' => true]],
            ]],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[DataProvider('blocksWithEntries')]
    public function test_opening_and_saving_a_block_keeps_its_entries(string $type, array $data): void
    {
        $editor = User::factory()->create(['email_verified_at' => now()]);

        foreach (['operator.dashboard.access', 'operator.cms.manage'] as $key) {
            UserEntitlementGrant::query()->create(['user_id' => $editor->id, 'entitlement_key' => $key, 'grant_type' => 'manual']);
        }

        Filament::setCurrentPanel(Filament::getPanel('dashboard'));
        $this->actingAs($editor);

        $page = CmsPage::create(['slug' => 'block-edit', 'title' => 'Block edit'])->refresh();
        app(PageDrafts::class)->ensureDraft($page);
        $onPage = $page->draftBlocks()->create(['type' => $type, 'name' => 'On a page', 'sort_order' => 1, 'data' => $data, 'is_reusable' => false, 'is_published' => false]);
        $reusable = CmsBlock::create(['type' => $type, 'name' => 'Reusable', 'slug' => 'block-edit', 'sort_order' => 0, 'data' => $data, 'is_reusable' => true, 'is_published' => false]);

        Livewire::test(BlocksRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditCmsPage::class])
            ->callTableAction('edit', $onPage)
            ->assertHasNoTableActionErrors();
        Livewire::test(EditCmsBlock::class, ['record' => $reusable->getKey()])->call('save')->assertHasNoFormErrors();

        // A block saved before every form had headings and a background gains them, blank or as is.
        $saved = $data + ['heading' => '', 'heading_align' => 'default', 'background' => 'default'];

        $this->assertEquals($saved, $onPage->refresh()->data);
        $this->assertEquals($saved, $reusable->draftCopy()->sole()->data);
    }
}
