<?php

namespace App\Support;

use Honeybadger\Contracts\Reporter;

/**
 * Keeps the Nightwatch agent's restart gaps out of Honeybadger.
 *
 * Every deploy restarts the agent. For the few seconds it is down, the package's connection attempt raises
 * an E_WARNING. Honeybadger's error handler reports each warning before Laravel turns it into an exception,
 * and the package then catches that exception and drops the events, so nothing reaches a visitor. The only
 * effect is a report that is not actionable. A warning about any other address is still reported.
 */
class NightwatchAgentWarning
{
    public static function register(Reporter $reporter): void
    {
        $reporter->beforeNotify(static fn (array &$notice): ?bool => self::isAgentUnreachable($notice) ? false : null);
    }

    /**
     * @param  array<string, mixed>  $notice  the Honeybadger payload
     */
    public static function isAgentUnreachable(array $notice): bool
    {
        $message = $notice['error']['message'] ?? null;

        return is_string($message)
            && str_starts_with($message, 'stream_socket_client(): Unable to connect to tcp://127.0.0.1:')
            && str_contains($message, 'Connection refused');
    }
}
