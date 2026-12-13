<?php

namespace App\Validator\Book;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

class ValidIsbnValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidIsbn) {
            throw new UnexpectedTypeException($constraint, ValidIsbn::class);
        }

        // Empty values and wrong format are handled by NotBlank and Regex.
        if (null === $value || '' === $value) {
            return;
        }
        if (!\is_string($value)) {
            throw new UnexpectedValueException($value, 'string');
        }
        if (!preg_match('/^\d{13}$/', $value)) {
            return;
        }

        if (!self::hasValidChecksum($value)) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', $value)
                ->addViolation();
        }
    }

    /**
     * ISBN-13: digits are weighted 1, 3, 1, 3, ... and the sum must be divisible by 10.
     */
    public static function hasValidChecksum(string $isbn): bool
    {
        $sum = 0;
        for ($i = 0; $i < 13; ++$i) {
            $sum += (int) $isbn[$i] * (0 === $i % 2 ? 1 : 3);
        }

        return 0 === $sum % 10;
    }
}
