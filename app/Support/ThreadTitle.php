<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * How long a title a member gives a new thread may be: search engines cut longer ones off.
 * Titles that already exist are left as they are; a moderator who renames a thread or splits posts
 * into a new one is held to the same limit.
 */
class ThreadTitle
{
    public const MAX_LENGTH = 70;

    /**
     * For a title the site makes up itself, such as a plugin's name used for its support thread.
     */
    public static function fit(string $title): string
    {
        return Str::limit(trim($title), self::MAX_LENGTH - 3, '...');
    }
}
