<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * The spam trap is a script the host serves itself. The pages only link to it, and only when the
 * host says where it is.
 */
class SpamTrapLinkTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_the_application_ships_no_script_but_its_front_controller(): void
    {
        $this->assertSame([public_path('index.php')], glob(public_path('*.php')));
    }

    public function test_pages_carry_no_trap_link_until_an_address_is_set(): void
    {
        config(['spam.honeypot_trap.url' => null, 'spam.honeypot_trap.text' => 'trap-words']);

        $this->get(route('forums.index'))->assertOk()->assertDontSee('trap-words');
    }

    public function test_the_header_footer_and_forum_index_link_to_the_trap_out_of_sight(): void
    {
        config(['spam.honeypot_trap.url' => 'https://example.test/some-trap.php', 'spam.honeypot_trap.text' => 'trap-words']);

        $page = (string) $this->get(route('forums.index'))->assertOk()->getContent();

        // Two forms, because harvesters learn to skip one: words in a hidden block (header and footer), and a
        // link around an empty box (forum index).
        $hidden = '<div style="display: none;" aria-hidden="true"><a href="https://example.test/some-trap.php">trap-words</a></div>';
        $empty = '<a href="https://example.test/some-trap.php" aria-hidden="true" tabindex="-1"><div style="height: 0px; width: 0px;"></div></a>';
        $this->assertSame(2, substr_count($page, $hidden));
        $this->assertSame(1, substr_count($page, $empty));
        $this->assertSame(3, substr_count($page, 'https://example.test/some-trap.php'));
    }
}
