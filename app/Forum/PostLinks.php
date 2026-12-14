<?php

namespace App\Forum;

use App\Http\Controllers\ForumController;
use Filagora\Forums\Enums\ContentModerationStatus;
use Filagora\Forums\Support\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The address of one post inside its thread: the thread page that holds it, anchored at the post.
 * A post's page counts the approved, undeleted posts up to it, which is what a stranger sees, in the
 * order the thread page lists them: by date, then id. A merge or a move leaves the two out of step.
 */
class PostLinks
{
    public function urlFor(object $thread, object $post): string
    {
        return $this->pageUrl($thread, $this->page($thread, $post)).'#post-'.$post->getKey();
    }

    public function page(object $thread, object $post): int
    {
        $position = Models::class('post')::query()
            ->where('thread_id', $thread->getKey())
            ->where('is_deleted', false)
            ->where('moderation_status', ContentModerationStatus::APPROVED->value)
            ->where(fn (Builder $query) => $this->listedUpTo($query, $post))
            ->count();

        return max(1, (int) ceil($position / ForumController::THREAD_POSTS_PER_PAGE));
    }

    public function pageUrl(object $thread, int $page): string
    {
        return $page <= 1 ? route('threads.show', $thread) : route('threads.show', ['thread' => $thread, 'page' => $page]);
    }

    /**
     * The posts a thread page lists no later than this one. A post with no date is listed before
     * every dated one. Group it (`where(fn ...)`): it has alternatives.
     *
     * @param  Builder<covariant Model>  $query
     */
    public function listedUpTo(Builder $query, object $post): void
    {
        $date = $post->created_at;

        if ($date === null) {
            $query->whereNull('created_at')->where('id', '<=', $post->getKey());

            return;
        }

        $query->whereNull('created_at')
            ->orWhere('created_at', '<', $date)
            ->orWhere(fn (Builder $same) => $same->where('created_at', $date)->where('id', '<=', $post->getKey()));
    }
}
