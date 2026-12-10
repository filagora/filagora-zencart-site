<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingPagesSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_forums_page_has_its_own_title_description_and_canonical_link(): void
    {
        $response = $this->get(route('forums.index'));

        $response->assertOk()
            ->assertSee('<title>Join the Zen Cart community for help with your online store</title>', false)
            ->assertSee('<meta name="description" content="Official Zen Cart support forums. Join the community for help with installation, upgrades, templates, payments, shipping, and add-ons for your online store.">', false)
            ->assertSee('<link rel="canonical" href="'.route('forums.index').'">', false);
    }

    public function test_the_plugins_page_has_its_own_title_description_and_canonical_link_without_the_query(): void
    {
        $response = $this->get(route('plugins.index', ['sort' => 'name']));

        $response->assertOk()
            ->assertSee('<title>Zen Cart Plugin Library | Free Community Plugins &amp; Modules</title>', false)
            ->assertSee('Browse the official Zen Cart Plugin Library. Discover hundreds of free, community-contributed plugins', false)
            ->assertSee('<link rel="canonical" href="'.route('plugins.index').'">', false);
    }
}
