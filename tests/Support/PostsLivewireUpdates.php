<?php

namespace Tests\Support;

use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/**
 * Sends a Livewire update to the real endpoint, as a browser does, for behaviour that only exists
 * on that route.
 */
trait PostsLivewireUpdates
{
    private function pageSnapshot(string $path, string $component): string
    {
        $html = (string) $this->get($path)->assertOk()->getContent();

        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

        foreach ($matches[1] as $encoded) {
            $snapshot = html_entity_decode($encoded, ENT_QUOTES);

            if (str_contains(strtolower((string) json_decode($snapshot, true)['memo']['name']), strtolower($component))) {
                return $snapshot;
            }
        }

        $this->fail("No {$component} snapshot found on {$path}.");
    }

    private function postLivewireUpdate(string $snapshot): TestResponse
    {
        // Each request in a browser starts a fresh process; Livewire remembers in this one which
        // route's middleware it has already run.
        Livewire::flushState();

        return $this->withHeader('X-Livewire', '1')->postJson(Livewire::getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => (object) [],
                'calls' => [['method' => '$refresh', 'params' => [], 'metadata' => (object) []]],
            ]],
        ]);
    }
}
