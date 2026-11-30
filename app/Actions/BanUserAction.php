<?php

namespace App\Actions;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filagora\Entitlements\Contracts\SuperUserCheck;
use Filagora\Entitlements\Services\AuthorizationService;
use Filagora\Entitlements\Services\EntitlementResolver;

/**
 * Ban a user, translating a duration preset into `banned_until`. The one
 * place ban dates are computed — used by the user editor and the report
 * resolver so both agree on what "30 days" means.
 *
 * Moderators ban members. Banning a staff member (anyone holding an operator
 * entitlement, or a super administrator), or ending a running ban sooner,
 * takes the right to manage staff access.
 */
class BanUserAction
{
    /**
     * Preset key => interval spec. "permanent" and "custom" are handled
     * separately.
     *
     * @var array<string, string>
     */
    public const DURATIONS = [
        '1d' => '1 day',
        '7d' => '7 days',
        '30d' => '30 days',
        '90d' => '90 days',
        '1y' => '1 year',
    ];

    public function __construct(
        private readonly AuthorizationService $access,
        private readonly EntitlementResolver $entitlements,
        private readonly SuperUserCheck $superUsers,
    ) {}

    public function execute(User $actor, User $user, ?string $reason, string $duration, ?CarbonInterface $customUntil = null): BanOutcome
    {
        $reason = trim((string) $reason);
        $until = $this->resolveUntil($duration, $customUntil);

        if (! $this->access->allows($actor, 'operator.users.assign_operator_access')) {
            if ($this->isStaff($user)) {
                return BanOutcome::TargetIsStaff;
            }

            if ($user->isCurrentlyBanned() && $this->endsSooner($until, $user->banned_until)) {
                return BanOutcome::AlreadyBannedLonger;
            }
        }

        $user->forceFill([
            'is_banned' => true,
            'banned_at' => $user->banned_at ?? CarbonImmutable::now(),
            'banned_until' => $until,
            'ban_reason' => $reason !== '' ? $reason : $user->ban_reason,
        ])->save();

        return BanOutcome::Banned;
    }

    private function isStaff(User $user): bool
    {
        return $this->superUsers->bypasses($user)
            || collect($this->entitlements->entitlementsFor($user))
                ->contains(static fn (string $key): bool => $key === '*' || str_starts_with($key, 'operator.'));
    }

    /**
     * No end date means the ban has no end, which is later than any date.
     */
    private function endsSooner(?CarbonInterface $until, ?CarbonInterface $current): bool
    {
        return $until !== null && ($current === null || $until->lessThan($current));
    }

    public function resolveUntil(string $duration, ?CarbonInterface $customUntil): ?CarbonInterface
    {
        if ($duration === 'permanent') {
            return null;
        }

        if ($duration === 'custom') {
            return $customUntil ? CarbonImmutable::instance($customUntil) : null;
        }

        $spec = self::DURATIONS[$duration] ?? self::DURATIONS['30d'];

        return CarbonImmutable::now()->add($spec);
    }

    /**
     * Best-fit preset key for an existing ban, for pre-selecting the editor
     * control. Returns 'permanent' for an indefinite ban and 'custom' when
     * the end date is not one of the presets (within a minute's tolerance).
     */
    public function presetFor(?CarbonInterface $bannedUntil): string
    {
        if ($bannedUntil === null) {
            return 'permanent';
        }

        foreach (self::DURATIONS as $key => $spec) {
            if (CarbonImmutable::now()->add($spec)->diffInMinutes($bannedUntil, absolute: true) <= 1) {
                return $key;
            }
        }

        return 'custom';
    }
}
