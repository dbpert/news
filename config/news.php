<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Article retention
    |--------------------------------------------------------------------------
    |
    | Prune old articles daily via `news:prune-articles`. Age is measured from
    | published_at (fallback: created_at). Origins: rss | editorial | all.
    | Set NEWS_ARTICLE_RETENTION_DAYS=0 to disable scheduled pruning.
    |
    */

    'article_retention_days' => (int) env('NEWS_ARTICLE_RETENTION_DAYS', 30),

    'article_retention_origins' => env('NEWS_ARTICLE_RETENTION_ORIGINS', 'rss'),

];
