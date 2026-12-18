<?php

namespace App\Enums;

enum ArticleOrigin: string
{
    case Editorial = 'editorial';
    case Rss = 'rss';
}
