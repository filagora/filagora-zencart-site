<?php

namespace App\Mcp;

use App\Forum\PostLinks;
use App\Http\Controllers\ForumController;
use Filagora\Forums\Enums\ContentModerationStatus;
use Filagora\Forums\Models\Forum;
use Filagora\Forums\Models\Post;
use Filagora\Forums\Models\Thread;
use Filagora\Forums\Support\Models;
use Filagora\Mcp\Contracts\ForumUrls;

/**
 * The site's addresses for the forum MCP server. A page of posts is answered at once, so a thread's
 * post ids are read once rather than counted again for every post.
 */
final class ForumLinks implements ForumUrls
{
    /** @var array<int, array<int, int>> thread id => post id => its place in the thread, from 1 */
    private array $positions = [];

    public function __construct(private readonly PostLinks $links) {}

    public function forum(Forum $forum): ?string
    {
        return route('forums.show', $forum);
    }

    public function thread(Thread $thread): ?string
    {
        return route('threads.show', $thread);
    }

    public function post(Post $post): ?string
    {
        $thread = $post->thread;

        if ($thread === null) {
            return null;
        }

        $this->positions[$thread->getKey()] ??= Models::class('post')::query()
            ->where('thread_id', $thread->getKey())
            ->where('is_deleted', false)
            ->where('moderation_status', ContentModerationStatus::APPROVED->value)
            // The order the thread page lists them in.
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('id')
            ->flip()
            ->map(fn (int $index): int => $index + 1)
            ->all();

        $position = $this->positions[$thread->getKey()][$post->getKey()] ?? null;

        return $position === null
            ? null
            : $this->links->pageUrl($thread, (int) ceil($position / ForumController::THREAD_POSTS_PER_PAGE)).'#post-'.$post->getKey();
    }
}
