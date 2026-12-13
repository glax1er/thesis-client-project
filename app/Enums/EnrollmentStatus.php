<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    // ASSUMPTION: 'enrolled' is the only enrollment status referenced anywhere in
    // the codebase so far. Additional statuses (e.g. dropped, transferred) are
    // an open question for the client — see docs/open-questions.md.
    case Enrolled = 'enrolled';
}
