<?php

namespace App\Validator\Book;

use Symfony\Component\Validator\Constraint;

/**
 * Checks that no other book uses the same ISBN.
 * Put it on the Book entity property, so the current book is ignored on update.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
class UniqueIsbn extends Constraint
{
    public string $message = 'A book with ISBN "{{ value }}" already exists.';
}
