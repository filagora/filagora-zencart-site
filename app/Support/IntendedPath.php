<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * A same-origin relative path safe to redirect back to after an auth flow -
 * shared sanitizing logic for LoginController, RegisterController and
 * EmailVerificationController, each of which captures it from a different
 * place (query string, hidden form field) with its own extra rules, and for
 * AuthRedirectResolver, which reads Laravel's own `url.intended` session
 * value - always an absolute URL, per Illuminate\Routing\Redirector::guest().
 */
final class IntendedPath
{
    public static function sanitize(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $path = Str::startsWith($value, '/') && ! Str::startsWith($value, '//')
            ? $value
            : self::sameOriginPath($value);

        return $path !== null && self::isLocalPath($path) ? $path : null;
    }

    /**
     * Whether a browser would stay on this site when sent to the path. Two slashes, or a slash and
     * a backslash, start another host's address, and browsers drop tabs and line breaks first.
     */
    public static function isLocalPath(string $path): bool
    {
        return preg_match('/[\x00-\x1F\x7F]/', $path) !== 1
            && preg_match('#^/(?![/\\\\])#', $path) === 1;
    }

    private static function sameOriginPath(string $value): ?string
    {
        $parts = parse_url($value);

        if (! is_array($parts) || ! isset($parts['host'])) {
            return null;
        }

        $appHost = parse_url(url('/'), PHP_URL_HOST);

        if ($appHost === null || strcasecmp($parts['host'], $appHost) !== 0) {
            return null;
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return $path.$query;
    }
}
