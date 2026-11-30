<?php

namespace App\Actions;

/**
 * What BanUserAction did, for telling the person who asked.
 */
enum BanOutcome
{
    case Banned;

    /** Left alone: banning a staff member takes the right to manage staff access. */
    case TargetIsStaff;

    /** Left alone: shortening a ban takes the same right. */
    case AlreadyBannedLonger;

    public function message(string $name): string
    {
        return __(match ($this) {
            self::Banned => 'forum.flash.author_banned',
            self::TargetIsStaff => 'forum.flash.author_not_banned_staff',
            self::AlreadyBannedLonger => 'forum.flash.author_already_banned_longer',
        }, ['name' => $name]);
    }
}
