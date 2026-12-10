<?php

namespace App\View\Composers;

use App\Models\User;
use App\Plugins\PluginReviewQueue;
use App\Support\StaffFrontendPreview;
use Filagora\Plugins\Support\Gates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The staff plugin moderation queue (the plugins and releases waiting for review), which appears
 * above the header of every plugin page for moderators who have not switched their privileges off.
 */
class PluginModerationQueueComposer
{
    public function __construct(
        private readonly Request $request,
        private readonly StaffFrontendPreview $staffPreview,
        private readonly PluginReviewQueue $queue,
    ) {}

    public function compose(View $view): void
    {
        $user = $this->request->user();

        if (! $user instanceof User
            || ! $this->staffPreview->enabledFor($this->request, $user)
            || ! Gate::forUser($user)->allows(Gates::MODERATE)) {
            $view->with([
                'canModerateQueue' => false,
                'pendingPlugins' => collect(),
                'pendingReleases' => collect(),
                'pendingCounts' => ['plugins' => 0, 'releases' => 0],
            ]);

            return;
        }

        [$pendingPlugins, $pendingReleases] = $this->queue->forModerator();

        $view->with([
            'canModerateQueue' => true,
            'pendingPlugins' => $pendingPlugins,
            'pendingReleases' => $pendingReleases,
            'pendingCounts' => $this->queue->counts(),
        ]);
    }
}
