<?php

namespace App\Validator\Book;

use Symfony\Component\Validator\Constraint;

/**
 * Checks the ISBN-13 checksum digit.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
class ValidIsbn extends Constraint
{
    public string $message = 'ISBN "{{ value }}" has an invalid checksum.';
}
