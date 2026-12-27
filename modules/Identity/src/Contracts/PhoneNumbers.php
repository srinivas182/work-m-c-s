<?php

declare(strict_types=1);

namespace Wurk\Identity\Contracts;

use Illuminate\Validation\ValidationException;

/** Mobile numbers typed with a country code (131: sign-up; 132: joining as an agent). */
interface PhoneNumbers
{
    /** @return list<array{0: string, 1: string, 2: string}> [country, dial code, name], southern Africa first */
    public function dialCodes(): array;

    /**
     * "+27" and "082 123 4567" → "+27821234567".
     *
     * @throws ValidationException on the "phone" field
     */
    public function international(string $code, string $number): string;
}
