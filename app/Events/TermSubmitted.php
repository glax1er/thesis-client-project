<?php

namespace App\Events;

use App\Models\ClassPeriod;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TermSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(public ClassPeriod $classPeriod) {}
}
