<?php

namespace App\Support;

/**
 * The caller's address as the sign-in limits count it. One IPv6 customer holds a whole /64, so
 * every address in it counts as one.
 */
final class ClientAddress
{
    private const IPV4_MAPPED_PREFIX = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

    public static function group(?string $ip): string
    {
        if ($ip === null || $ip === '') {
            return 'unknown-ip';
        }

        $packed = @inet_pton($ip);

        if ($packed === false || strlen($packed) !== 16) {
            return $ip;
        }

        // An IPv4 address written as IPv6 is still one address, not a network.
        if (str_starts_with($packed, self::IPV4_MAPPED_PREFIX)) {
            return (string) inet_ntop(substr($packed, 12));
        }

        return inet_ntop(substr($packed, 0, 8).str_repeat("\0", 8)).'/64';
    }
}
