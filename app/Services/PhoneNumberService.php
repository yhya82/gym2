<?php

namespace App\Services;

use App\Exceptions\InvalidPhoneNumberException;

class PhoneNumberService
{
    private const SUPPORTED_PREFIXES = [
        '83', // QCell
        '86', // Comium
        '87', // Africell
        '89', // Gamcel
    ];

    /**
     * Convert a Gambian mobile number to E.164 format.
     *
     * Accepts:
     * - 9-digit local format: 835190199
     * - International format: +220835190199
     *
     * @throws InvalidPhoneNumberException
     */
    public function canonicalize(string $rawNumber): string
    {
        if (str_starts_with($rawNumber, '+220')) {
            $rawNumber = substr($rawNumber, 4);
        }

        if (! preg_match('/^\d{9}$/', $rawNumber)) {
            throw new InvalidPhoneNumberException(
                "\"{$rawNumber}\" must contain exactly 9 digits."
            );
        }

        $prefix = substr($rawNumber, 0, 2);

        if (! in_array($prefix, self::SUPPORTED_PREFIXES, true)) {
            throw new InvalidPhoneNumberException(
                "\"{$rawNumber}\" has an unsupported Gambian mobile prefix."
            );
        }

        return '+220' . $rawNumber;
    }
}