<?php

namespace App\Enums;

enum ClassPeriodStatus: string
{
    case NotStarted = 'not_started';
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';

    public function isLocked(): bool
    {
        return $this === self::Approved;
    }

    public function isEditable(): bool
    {
        return $this === self::NotStarted || $this === self::Draft;
    }
}
