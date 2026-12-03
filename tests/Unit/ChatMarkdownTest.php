<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The chat page and thread assist show model answers through resources/js/lib/chat-markdown.js.
 */
class ChatMarkdownTest extends TestCase
{
    public function test_the_renderer_does_not_turn_markdown_images_into_images(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/resources/js/lib/chat-markdown.js');

        $this->assertStringContainsString("markdown.disable('image')", $source);
        $this->assertStringContainsString('html: false', $source);
    }

    public function test_the_renderer_behaves_as_intended_in_node(): void
    {
        $root = dirname(__DIR__, 2);

        if (! is_dir($root.'/node_modules/markdown-it') || trim((string) shell_exec('command -v node')) === '') {
            $this->markTestSkipped('Needs node and the installed npm packages.');
        }

        $output = [];
        exec('cd '.escapeshellarg($root).' && node --test tests/js/chat-markdown.test.mjs 2>&1', $output, $status);

        $this->assertSame(0, $status, implode("\n", $output));
    }
}
