<?php

namespace App\Support;

final class AdMedia
{
    /** @var list<string> */
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'];

    /** @var list<string> */
    public const VIDEO_EXTENSIONS = ['mp4', 'webm'];

    /** Max upload size in kilobytes (20 MB). */
    public const MAX_KILOBYTES = 20480;

    /**
     * @return list<string>
     */
    public static function extensions(): array
    {
        return [...self::IMAGE_EXTENSIONS, ...self::VIDEO_EXTENSIONS];
    }

    public static function kindFromPath(?string $path): string
    {
        if (! $path) {
            return 'image';
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($extension, self::VIDEO_EXTENSIONS, true) ? 'video' : 'image';
    }
}
