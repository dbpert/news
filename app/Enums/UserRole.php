<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Reader = 'reader';

    public function canAccessAdmin(): bool
    {
        return $this === self::Admin || $this === self::Editor;
    }
}
