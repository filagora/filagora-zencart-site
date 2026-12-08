<?php

namespace App\Notifications;

use App\Forum\PostLinks;
use App\Models\User;
use Filagora\Forums\Events\PostModerated;
use Filagora\Forums\Events\PostReported;
use Filagora\Forums\Events\SubscribersToNotify as ThreadSubscribersToNotify;
use Filagora\Forums\Events\ThreadDeleted;
use Filagora\Forums\Events\ThreadModerated;
use Filagora\Forums\Events\UsersMentioned;
use Filagora\Forums\Notifications\UserMentionedNotification;
use Filagora\Forums\Support\Models;
use Filagora\Messages\Events\MessageReceived;
use Filagora\Messages\Notifications\MessageReceivedNotification;
use Filagora\Notifications\Enums\NotificationChannel;
use Filagora\Notifications\Services\Preferences;
use Filagora\Notifications\StandardCategories;
use Filagora\Plugins\Enums\ModerationAction;
use Filagora\Plugins\Events\PluginModerated;
use Filagora\Plugins\Events\PluginReportReviewed;
use Filagora\Plugins\Events\ReleasePublished;
use Filagora\Plugins\Events\ReleaseRejected;
use Filagora\Plugins\Events\SubscribersToNotify as PluginSubscribersToNotify;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * The site's in-app side of what the packages announce: a followed thread has a new reply, someone
 * was mentioned or sent a message, a moderator acted on someone's post, a followed plugin has a
 * new release or one was rejected. The packages send the mail; each listener here adds a bell row
 * for the people whose notification choices allow it.
 */
class BellListeners
{
    /** Registered by the Zen Cart profile. */
    private const PLUGIN_UPDATES = 'plugins.release_updates';

    public function __construct(
        private readonly Preferences $preferences,
        private readonly PostLinks $links,
        private readonly StaffAlerts $staffAlerts,
    ) {}

    public function threadUpdated(ThreadSubscribersToNotify $event): void
    {
        $post = $event->post;
        $author = $post->author;
        $name = $this->nameOf($author);
        $url = $this->links->urlFor($event->thread, $post);

        foreach ($this->users($event->recipients) as $user) {
            if ($this->wants($user, StandardCategories::THREAD_UPDATES_INSTANT)) {
                $user->notify(new BellNotification((string) $event->thread->title, $name.': '.$this->plain((string) $post->body), $url, StandardCategories::THREAD_UPDATES_INSTANT, $author?->getKey(), 'thread:'.$event->thread->getKey(), threadId: $event->thread->getKey()));
            }
        }
    }

    public function mentioned(UsersMentioned $event): void
    {
        $post = $event->post;
        $thread = $post->thread;
        $url = $thread !== null ? $this->links->urlFor($thread, $post) : route('forums.index');

        foreach ($this->users($event->users) as $user) {
            if ($this->preferences->canDeliver($user, StandardCategories::MENTION)) {
                $user->notify(new UserMentionedNotification($post));
            }

            if ($this->wants($user, StandardCategories::MENTION)) {
                $user->notify(new BellNotification(__('notifications.mention.push.title', ['author' => $this->nameOf($post->author)]), $this->plain((string) $post->body), $url, StandardCategories::MENTION, $post->author?->getKey(), threadId: $thread?->getKey()));
            }
        }
    }

    public function messageReceived(MessageReceived $event): void
    {
        $sender = $event->message->sender;
        $url = route('messages.show', $event->conversation);

        foreach ($this->users($event->recipients) as $user) {
            // The package's own mail is switched off site-wide (config/filagora-messages.php) so it
            // is sent here, only to people whose email choice for new messages allows it.
            if ($this->preferences->canDeliver($user, StandardCategories::MESSAGES_RECEIVED)) {
                $user->notify(new MessageReceivedNotification($event->conversation, $event->message));
            }

            if ($this->wants($user, StandardCategories::MESSAGES_RECEIVED)) {
                $user->notify(new BellNotification(__('notifications.private_message.push.title', ['sender' => $this->nameOf($sender)]), $this->plain((string) $event->message->body), $url, StandardCategories::MESSAGES_RECEIVED, $sender?->getKey()));
            }
        }
    }

    /**
     * Tells the staff who moderate the forums about a new post report (the forum support address
     * when alerts go to the team).
     */
    public function postReported(PostReported $event): void
    {
        $event->report->loadMissing('reporter:id,username,email');

        $this->staffAlerts->send(
            StaffCategories::POST_REPORTS,
            fn () => new PostReportSubmittedNotification($event->report),
            [config('forums.support_email')],
            fn () => new BellNotification(
                __('notifications.staff.post_report.title'),
                $this->plain((string) $event->report->reason),
                route('filament.dashboard.resources.post-reports.index'),
                StaffCategories::POST_REPORTS,
            ),
        );
    }

    /**
     * The moderator actions the post's author is told about; approving or restoring is not news.
     *
     * @var list<string>
     */
    private const ADVERSE_ACTIONS = ['delete', 'reject', 'reject_permanently', 'move'];

    public function postModerated(PostModerated $event): void
    {
        $post = $event->post;

        // Not a moderator acting on their own post, and only for adverse actions.
        if (! in_array($event->action, self::ADVERSE_ACTIONS, true) || (string) $post->author_id === (string) $event->moderator->getAuthIdentifier()) {
            return;
        }

        $thread = $post->thread;

        $this->tellAuthor(
            $post->author,
            $event->action,
            $event->reason,
            $thread !== null ? route('threads.show', $thread) : route('forums.index'),
        );
    }

    /**
     * The whole thread is gone, so its author is sent to the forum it was in.
     */
    public function threadDeleted(ThreadDeleted $event): void
    {
        $author = User::query()->find($event->threadAuthorId);

        if (! $author instanceof User || (string) $author->getKey() === (string) $event->moderator->getAuthIdentifier() || ! $this->wants($author, StandardCategories::MODERATION_OWN_CONTENT)) {
            return;
        }

        $forum = Models::class('forum')::query()->find($event->forumId);

        $author->notify(new BellNotification(
            __('notifications.post_moderated.push.title.thread_deleted'),
            $event->reason !== null && $event->reason !== '' ? $event->reason : __('notifications.post_moderated.push.no_reason'),
            $forum !== null ? route('forums.show', $forum) : route('forums.index'),
            StandardCategories::MODERATION_OWN_CONTENT,
        ));
    }

    public function threadModerated(ThreadModerated $event): void
    {
        $thread = $event->thread;

        $this->tellAuthor($thread->author, $event->action, $event->reason, route('threads.show', $thread));
    }

    public function pluginUpdated(PluginSubscribersToNotify $event): void
    {
        foreach ($this->users($event->recipients) as $user) {
            if (! $this->wants($user, self::PLUGIN_UPDATES)) {
                continue;
            }

            $user->notify(new BellNotification(
                __('notifications.plugin_updated.title', ['plugin' => $event->plugin->name, 'version' => $event->release->displayVersion()]),
                trim((string) $event->release->changelog),
                route('plugins.show', $event->plugin),
                self::PLUGIN_UPDATES,
                null,
                'plugin:'.$event->plugin->getKey(),
            ));
        }
    }

    public function releaseRejected(ReleaseRejected $event): void
    {
        $author = $event->release->uploadedBy ?? $event->plugin->owner;

        if ($author instanceof User && ($event->except === null || $author->getKey() !== $event->except->getAuthIdentifier()) && $this->wants($author, SiteCategories::PLUGIN_SUBMISSIONS)) {
            $author->notify(new BellNotification(
                __('notifications.plugin_release_rejected.title', ['plugin' => $event->plugin->name, 'version' => $event->release->displayVersion()]),
                (string) $event->note,
                route('plugins.show', $event->plugin),
                SiteCategories::PLUGIN_SUBMISSIONS,
            ));
        }
    }

    public function releasePublished(ReleasePublished $event): void
    {
        $author = $event->author;

        if ($event->moderator === null || ! $author instanceof User || ! $this->wants($author, SiteCategories::PLUGIN_SUBMISSIONS)) {
            return;
        }

        $author->notify(new BellNotification(
            __('notifications.plugin_release_approved.title', ['plugin' => $event->plugin->name, 'version' => $event->release->displayVersion()]),
            '',
            route('plugins.show', $event->plugin),
            SiteCategories::PLUGIN_SUBMISSIONS,
        ));
    }

    public function pluginModerated(PluginModerated $event): void
    {
        $owner = $event->plugin->owner;

        if (! $owner instanceof User || ! $this->wants($owner, SiteCategories::PLUGIN_SUBMISSIONS)) {
            return;
        }

        $approved = $event->action === ModerationAction::APPROVE;

        $owner->notify(new BellNotification(
            __($approved ? 'notifications.plugin_approved.title' : 'notifications.plugin_rejected.title', ['plugin' => $event->plugin->name]),
            $approved ? '' : (string) $event->note,
            $approved ? route('plugins.show', $event->plugin) : route('plugins.index'),
            SiteCategories::PLUGIN_SUBMISSIONS,
        ));
    }

    public function reportReviewed(PluginReportReviewed $event): void
    {
        $reporter = $event->report->reporter;

        if (! $reporter instanceof User || ! $this->wants($reporter, SiteCategories::PLUGIN_REPORTS)) {
            return;
        }

        $reporter->notify(new BellNotification(
            __('notifications.plugin_report_reviewed.title', ['plugin' => $event->report->plugin?->name ?? __('notifications.plugin_report_reviewed.unknown_plugin')]),
            (string) $event->report->resolution_note,
            $event->report->plugin !== null ? route('plugins.show', $event->report->plugin) : route('plugins.index'),
            SiteCategories::PLUGIN_REPORTS,
        ));
    }

    private function tellAuthor(?object $author, string $action, ?string $reason, string $url): void
    {
        if (! $author instanceof User || ! $this->wants($author, StandardCategories::MODERATION_OWN_CONTENT)) {
            return;
        }

        $title = __(match ($action) {
            'delete' => 'notifications.post_moderated.push.title.removed',
            'reject', 'reject_permanently' => 'notifications.post_moderated.push.title.rejected',
            'move' => 'notifications.post_moderated.push.title.moved',
            default => 'notifications.post_moderated.push.title.default',
        });

        $author->notify(new BellNotification($title, $reason !== null && $reason !== '' ? $reason : __('notifications.post_moderated.push.body_fallback'), $url, StandardCategories::MODERATION_OWN_CONTENT));
    }

    private function wants(Authenticatable $user, string $category): bool
    {
        return $this->preferences->allows($user, $category, NotificationChannel::IN_APP);
    }

    /**
     * @param  iterable<mixed>  $candidates
     * @return list<User>
     */
    private function users(iterable $candidates): array
    {
        $users = [];

        foreach ($candidates as $candidate) {
            if ($candidate instanceof User) {
                $users[] = $candidate;
            }
        }

        return $users;
    }

    private function nameOf(?object $user): string
    {
        return (string) ($user?->username ?? $user?->name ?? $user?->email ?? 'A user');
    }

    private function plain(string $body): string
    {
        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', strip_tags($body))), 160);
    }
}
