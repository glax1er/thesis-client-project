<?php

namespace App\Enums;

/**
 * Senior High School year levels (decision 11). This enum is the
 * single source of truth for which year levels a section may be
 * created with or changed to. It is deliberately NOT cast on the
 * Section model: rows written before this constraint may hold legacy
 * values (e.g. "Grade 7") and must stay readable/editable unchanged.
 */
enum YearLevel: string
{
    case Grade11 = 'Grade 11';
    case Grade12 = 'Grade 12';

    /**
     * Get the human-readable label for the year level.
     */
    public function label(): string
    {
        return $this->value;
    }

    /**
     * @return string[] every accepted year level value
     */
    public static function values(): array
    {
        return array_map(fn (self $level) => $level->value, self::cases());
    }
}
