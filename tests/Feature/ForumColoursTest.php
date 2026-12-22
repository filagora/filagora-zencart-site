<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The greys Kim asked for on the thread pages and the header buttons (planning site #90).
 */
class ForumColoursTest extends TestCase
{
    public function test_quotes_and_header_buttons_have_their_greys(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression('/^\.forum-rendered-content blockquote \{\s*border-left-color: #c4c4c4;\s*background-color: #e0e0e0;/m', $css);
        $this->assertMatchesRegularExpression('/^\.site-header :is\([^)]*\) \{\s*background-color: #f2f2f2;\s*border-color: #e0e0e0;/m', $css);
    }

    public function test_the_post_header_and_new_thread_form_use_light_grey_and_a_green_subscribe_box(): void
    {
        $show = (string) file_get_contents(resource_path('views/thread/show.blade.php'));
        $new = (string) file_get_contents(resource_path('views/thread/new.blade.php'));

        $this->assertStringContainsString('<div class="border-b border-[#d8dce2] bg-[#f2f2f2] px-3.5 py-3">', $show);
        $this->assertStringNotContainsString('#f8f6f1', $new);
        $this->assertStringContainsString('bg-[#e1f2e3]', $new);
    }

    public function test_reply_form_matches_the_new_thread_form_and_menu_items_are_blue_links(): void
    {
        $show = (string) file_get_contents(resource_path('views/thread/show.blade.php'));

        $this->assertStringContainsString('<section id="reply" class="mt-4 rounded-surface border', $show);
        $this->assertStringContainsString('border-[#a9cfae] bg-[#e1f2e3]', $show);
        $this->assertMatchesRegularExpression('/\$menuItemClass = \'[^\']*text-\[#0b5cad\][^\']*hover:underline/', $show);
        $this->assertStringNotContainsString('hover:bg-[#f7e8df]', $show);
    }

    public function test_pinned_threads_are_pale_yellow(): void
    {
        $list = (string) file_get_contents(resource_path('views/forum/partials/thread_list.blade.php'));

        $this->assertStringContainsString("'bg-[#fdf7da]'", $list);
        $this->assertStringNotContainsString('#fff8f3', $list);
    }

    public function test_the_reply_and_new_thread_forms_are_full_width_and_new_thread_has_a_boxed_title(): void
    {
        $new = (string) file_get_contents(resource_path('views/thread/new.blade.php'));
        $show = (string) file_get_contents(resource_path('views/thread/show.blade.php'));

        $this->assertStringNotContainsString('max-w-[900px]', $new);
        $this->assertStringNotContainsString('max-w-[900px]', $show);
        $this->assertStringContainsString('<header class="mb-4 border border-[#d8dce2] bg-white p-4">', $new);
    }
}
