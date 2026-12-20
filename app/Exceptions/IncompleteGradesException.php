<?php

namespace App\Exceptions;

use RuntimeException;

class IncompleteGradesException extends RuntimeException
{
    public function __construct(public readonly array $students)
    {
        parent::__construct('Some students do not have complete grades yet.');
    }
}
