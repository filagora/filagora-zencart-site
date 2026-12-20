<?php

namespace App\Plugins;

use App\Models\User;
use Filagora\Core\Contracts\AccessChecker;
use Filagora\Plugins\Enums\PluginStatus;
use Filagora\Plugins\Models\Plugin;
use Filagora\Plugins\Models\PluginRelease;
use Filagora\Plugins\Support\Gates;
use Filagora\Plugins\Support\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The plugins and releases waiting for a moderator, as the library's front page lists them. A new
 * plugin is public only once a release is approved, so it is reviewed through that release. Each
 * author also carries `can_auto_publish`, which the page shows beside them and offers to grant.
 */
class PluginReviewQueue
{
    public const LIMIT = 20;

    public function __construct(private readonly AccessChecker $access) {}

    /**
     * Everything waiting, not only what the page lists.
     *
     * @return array{plugins: int, releases: int}
     */
    public function counts(): array
    {
        return [
            'plugins' => $this->plugins()->count(),
            'releases' => Models::class('release')::query()->where('status', PluginStatus::MODERATED->value)->count(),
        ];
    }

    /**
     * Counts from `counts()` in words, ready for a sentence about them.
     *
     * @param  array{plugins: int, releases: int}  $counts
     * @return array{plugins: string, releases: string}
     */
    public static function countLabels(array $counts): array
    {
        return [
            'plugins' => trans_choice('plugin.moderation.queue.plugins', $counts['plugins']),
            'releases' => trans_choice('plugin.moderation.queue.releases', $counts['releases']),
        ];
    }

    /**
     * A plugin waits for review only when it has no release waiting: a new plugin is reviewed
     * through its release, and approving that release approves the plugin too.
     *
     * @return Builder<Plugin>
     */
    private function plugins(): Builder
    {
        return Models::class('plugin')::query()
            ->where('status', PluginStatus::MODERATED->value)
            ->whereDoesntHave('releases', fn (Builder $releases) => $releases->where('status', PluginStatus::MODERATED->value));
    }

    /**
     * @return array{0: Collection<int, Plugin>, 1: Collection<int, PluginRelease>}
     */
    public function forModerator(): array
    {
        $plugins = $this->plugins()
            ->select(['id', 'name', 'slug', 'plugin_type_id', 'owner_id', 'status', 'updated_at', 'created_at'])
            ->with([
                'type:id,name,slug',
                'owner:id,username,name,email',
                'moderatorNotes.moderator:id,username,name,email',
            ])
            // Drives the queue's "download for review" link: a plugin with no release yet has no
            // package to hand the moderator.
            ->withCount('releases')
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->limit(self::LIMIT)
            ->get();

        $releases = Models::class('release')::query()
            ->where('status', PluginStatus::MODERATED->value)
            ->with([
                'plugin:id,name,slug,owner_id',
                'plugin.owner:id,username,name,email',
                'plugin.moderatorNotes.moderator:id,username,name,email',
                'uploadedBy:id,username,name,email',
            ])
            ->orderByDesc('created_at')
            ->limit(self::LIMIT)
            ->get(['id', 'plugin_id', 'uploaded_by_id', 'version', 'status', 'created_at']);

        $authors = collect([
            ...$plugins->pluck('owner'),
            ...$releases->pluck('plugin.owner'),
            ...$releases->pluck('uploadedBy'),
        ])->filter(fn ($author): bool => $author instanceof User)->unique('id');

        $authors->each(fn (User $author) => $author->setAttribute('can_auto_publish', $this->access->allows($author, Gates::AUTO_PUBLISH)));

        return [$plugins, $releases];
    }
}
