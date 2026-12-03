<?php

namespace Tests\Feature;

use App\Support\NightwatchAgentWarning;
use Honeybadger\Contracts\Reporter;
use Mockery;
use Tests\TestCase;

/**
 * A deploy restarts the Nightwatch agent, and the connection refused while it is down must not become a
 * Honeybadger report.
 */
class NightwatchAgentWarningTest extends TestCase
{
    public function test_a_refused_connection_to_the_local_agent_is_dropped(): void
    {
        $notice = ['error' => ['message' => 'stream_socket_client(): Unable to connect to tcp://127.0.0.1:2408 (Connection refused)']];

        $this->assertTrue(NightwatchAgentWarning::isAgentUnreachable($notice));
    }

    public function test_other_warnings_are_still_reported(): void
    {
        foreach ([
            'stream_socket_client(): Unable to connect to tcp://203.0.113.5:2408 (Connection refused)',
            'stream_socket_client(): Unable to connect to tcp://127.0.0.1:2408 (Connection timed out)',
            'Undefined array key "x"',
        ] as $message) {
            $this->assertFalse(NightwatchAgentWarning::isAgentUnreachable(['error' => ['message' => $message]]), $message);
        }

        $this->assertFalse(NightwatchAgentWarning::isAgentUnreachable([]));
    }

    public function test_the_filter_is_registered_on_the_honeybadger_client(): void
    {
        $callback = null;
        $reporter = Mockery::mock(Reporter::class);
        $reporter->shouldReceive('beforeNotify')->once()->andReturnUsing(function (callable $c) use (&$callback): void {
            $callback = $c;
        });
        $this->app->instance('honeybadger', $reporter);
        $this->app->forgetInstance('honeybadger');
        $this->app->bind('honeybadger', fn () => $reporter);

        $this->app->make('honeybadger');

        $refused = ['error' => ['message' => 'stream_socket_client(): Unable to connect to tcp://127.0.0.1:2408 (Connection refused)']];
        $other = ['error' => ['message' => 'boom']];

        $this->assertNotNull($callback);
        $this->assertFalse($callback($refused));
        $this->assertNull($callback($other));
    }
}
