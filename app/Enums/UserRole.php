<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Student = 'student';
    case Guardian = 'guardian';

    /**
     * Get the human-readable label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Teacher => 'Faculty',
            self::Student => 'Student',
            self::Guardian => 'Parent / Guardian',
        };
    }

    public function home(): string
    {
        return match ($this) {
            self::Admin => '/admin',
            self::Teacher => '/teacher',
            self::Student => '/student',
            self::Guardian => '/guardian',
        };
    }
}
