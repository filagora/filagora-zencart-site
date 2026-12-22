<?php

return [
    // Threads/Posts totals boxes shown at the bottom of a forum's thread list.
    // Off by default — set FEATURE_FORUM_TOTALS_WIDGET=true to turn it on.
    'forum_totals_widget' => env('FEATURE_FORUM_TOTALS_WIDGET', false),

    // Like button (and like counts) on forum posts, plus the toggle endpoint behind it.
    // Off by default — set FEATURE_POST_LIKES=true to turn it on.
    'post_likes' => env('FEATURE_POST_LIKES', false),
];
