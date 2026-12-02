<?php

namespace App\Exceptions;

use RuntimeException;

class SemesterNotConfiguredException extends RuntimeException
{
    public function __construct(
        string $message = 'Semester dates are not configured. Please ask ITD to add the semester first.'
    ) {
        parent::__construct($message);
    }
}
