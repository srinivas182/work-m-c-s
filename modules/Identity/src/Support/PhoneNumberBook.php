<?php

declare(strict_types=1);

namespace Wurk\Identity\Support;

use Illuminate\Validation\ValidationException;
use Wurk\Identity\Contracts\PhoneNumbers;

final class PhoneNumberBook implements PhoneNumbers
{
    /** Country codes for the mobile number (131): southern Africa first, then the rest of Africa, then the world. */
    private const DIAL_CODES = [
        ['ZA', '+27', 'South Africa'], ['NA', '+264', 'Namibia'], ['BW', '+267', 'Botswana'], ['ZW', '+263', 'Zimbabwe'], ['ZM', '+260', 'Zambia'],
        ['MZ', '+258', 'Mozambique'], ['LS', '+266', 'Lesotho'], ['SZ', '+268', 'Eswatini'], ['MW', '+265', 'Malawi'], ['AO', '+244', 'Angola'],
        ['KE', '+254', 'Kenya'], ['TZ', '+255', 'Tanzania'], ['UG', '+256', 'Uganda'], ['RW', '+250', 'Rwanda'], ['ET', '+251', 'Ethiopia'],
        ['NG', '+234', 'Nigeria'], ['GH', '+233', 'Ghana'], ['CI', '+225', 'Côte d’Ivoire'], ['SN', '+221', 'Senegal'], ['CM', '+237', 'Cameroon'],
        ['CD', '+243', 'DR Congo'], ['EG', '+20', 'Egypt'], ['MA', '+212', 'Morocco'], ['MU', '+230', 'Mauritius'],
        ['GB', '+44', 'United Kingdom'], ['US', '+1', 'United States / Canada'], ['AU', '+61', 'Australia'], ['NZ', '+64', 'New Zealand'],
        ['IN', '+91', 'India'], ['AE', '+971', 'United Arab Emirates'], ['DE', '+49', 'Germany'], ['NL', '+31', 'Netherlands'], ['PT', '+351', 'Portugal'],
    ];

    public function dialCodes(): array
    {
        return self::DIAL_CODES;
    }

    /** "+27" and "082 123 4567" → "+27821234567" (a leading 0 is the local trunk prefix, dropped). */
    public function international(string $code, string $number): string
    {
        $digits = (string) preg_replace('/\D/', '', $number);
        $code = (string) preg_replace('/\D/', '', $code);
        if ($code !== '' && str_starts_with($digits, '00'.$code)) {
            $digits = substr($digits, 2 + strlen($code));
        } elseif ($code !== '' && str_starts_with(trim($number), '+') && str_starts_with($digits, $code)) {
            $digits = substr($digits, strlen($code));
        }
        $digits = ltrim($digits, '0');
        if (preg_match('/^\d{6,14}$/', $digits) !== 1 || strlen($code.$digits) > 15) {
            throw ValidationException::withMessages(['phone' => 'Enter a valid mobile number, like 82 123 4567.']);
        }

        return '+'.$code.$digits;
    }
}
