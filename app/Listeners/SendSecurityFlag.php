<?php

namespace App\Listeners;

use App\Notifications\BellNotification;
use App\Notifications\SecurityMailNotification;
use App\Notifications\StaffAlerts;
use App\Notifications\StaffCategories;
use Filagora\Plugins\Enums\PluginStatus;
use Filagora\Plugins\Models\PluginRelease;
use Filagora\PluginsSecurity\Events\ScanIncomplete;
use Filagora\PluginsSecurity\Events\SeriousFindingFlagged;
use Filagora\PluginsSecurity\Models\SecurityScan;

/**
 * Tells the staff who moderate plugins that a scan flagged a serious finding, or that the scan of an
 * upload did not finish, when staff alerts go to individuals. The security package mails the shared
 * support address on its own; the site's mail class stands that down in individual mode
 * (`SecurityMailNotification::via()`), and this sends the same mail to the moderators who want it,
 * with a bell entry. In team mode the package's mail is the only one.
 */
class SendSecurityFlag
{
    public function __construct(private readonly StaffAlerts $staffAlerts) {}

    public function flagged(SeriousFindingFlagged $event): void
    {
        $release = $event->release;
        $severity = $event->scan->severity()->label();
        $counts = collect($event->scan->finding_counts ?? [])
            ->filter()
            ->map(static fn (int $count, string $level): string => "{$level}: {$count}")
            ->implode(', ');

        $this->send(
            'finding_flagged',
            $release,
            $event->scan,
            ['severity' => $severity],
            [
                __('filagora-plugins-security::notifications.finding_flagged.counts', ['counts' => $counts !== '' ? $counts : '-']),
                $release->status === PluginStatus::QUARANTINED
                    ? __('filagora-plugins-security::notifications.finding_flagged.held')
                    : __('filagora-plugins-security::notifications.finding_flagged.public'),
            ],
            __('notifications.staff.plugin_security.title', ['plugin' => $release->plugin->name, 'version' => $release->displayVersion()]),
            __('notifications.staff.plugin_security.body', ['severity' => $severity]),
        );
    }

    public function incomplete(ScanIncomplete $event): void
    {
        $release = $event->release;
        $replace = ['plugin' => $release->plugin->name, 'version' => $release->displayVersion()];

        $this->send(
            'scan_incomplete',
            $release,
            $event->scan,
            [],
            [],
            __('notifications.staff.plugin_security.incomplete_title', $replace),
            __('notifications.staff.plugin_security.incomplete_body'),
        );
    }

    /**
     * @param  array<string, scalar|null>  $replace
     * @param  list<string>  $details
     */
    private function send(string $kind, PluginRelease $release, SecurityScan $scan, array $replace, array $details, string $title, string $body): void
    {
        if (! (bool) config('filagora-plugins-security.mail.enabled', true) || ! $this->staffAlerts->toIndividuals()) {
            return;
        }

        $plugin = $release->plugin;

        $this->staffAlerts->send(
            StaffCategories::PLUGIN_SECURITY,
            fn () => new SecurityMailNotification(
                $kind,
                $release,
                ['plugin' => $plugin->name, 'version' => $release->displayVersion()] + $replace,
                $details,
                forStaff: true,
                scan: $scan,
            ),
            [],
            fn () => new BellNotification(
                $title,
                $body,
                route('plugins.show', $plugin),
                StaffCategories::PLUGIN_SECURITY,
            ),
        );
    }
}
