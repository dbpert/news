<?php

namespace App\Support;

final class AdSlots
{
    public const HEADER_BANNER = 'header_banner';

    public const HOME_RAIL = 'home_rail';

    public const ARTICLE_RAIL = 'article_rail';

    public const ARTICLE_MID = 'article_mid';

    public const FOOTER_BANNER = 'footer_banner';

    public const MOBILE_STICKY = 'mobile_sticky';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::HEADER_BANNER => 'Header banner',
            self::HOME_RAIL => 'Home rail',
            self::ARTICLE_RAIL => 'Article rail',
            self::ARTICLE_MID => 'Article mid-page',
            self::FOOTER_BANNER => 'Footer banner',
            self::MOBILE_STICKY => 'Mobile sticky',
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::labels());
    }
}
