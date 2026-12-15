<?php

declare(strict_types=1);

namespace Wurk\Crm\Support;

use Illuminate\Support\Str;
use Wurk\Crm\Contracts\ContactBook;

/**
 * Sprint 122.2: bring customers from another system — a spreadsheet saved as CSV, or the client export from Fresha,
 * Booksy, SimplyBook and the like. Columns are recognised by their names (first + last name, mobile, email, birthday,
 * marketing); a customer who already exists is matched by phone or email, not doubled. Marketing consent comes across
 * only where the export says yes.
 */
final class ContactImport
{
    public const MAX_ROWS = 5000;

    /** column => the header words that mean it (lower case) */
    private const HEADERS = [
        'name' => ['name', 'full name', 'client name', 'customer name', 'customer', 'client', 'naam'],
        'first' => ['first name', 'firstname', 'first', 'given name', 'name (first)'],
        'last' => ['last name', 'lastname', 'surname', 'last', 'family name', 'name (last)'],
        'phone' => ['phone', 'mobile', 'mobile number', 'cell', 'cellphone', 'cell number', 'phone number', 'telephone', 'tel', 'mobile phone', 'contact number', 'whatsapp'],
        'email' => ['email', 'e-mail', 'email address', 'e-mail address'],
        'birthday' => ['birthday', 'birth date', 'date of birth', 'dob', 'birthdate'],
        'consent' => ['accepts marketing', 'marketing', 'marketing consent', 'email marketing', 'sms marketing', 'marketing notifications', 'subscribed', 'opted in', 'newsletter'],
    ];

    /**
     * @return array{columns: array<string, string>, rows: list<array{name: string, phone: string|null, email: string|null, birth_month: int|null, birth_day: int|null, consent: bool}>, skipped: int}
     */
    public static function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv; // Excel's byte-order mark
        $lines = preg_split('/\r\n|\n|\r/', trim($csv)) ?: [];
        $delimiter = substr_count($lines[0] ?? '', ';') > substr_count($lines[0] ?? '', ',') ? ';' : ','; // Excel in some locales
        $header = array_map(fn ($h) => mb_strtolower(trim((string) $h)), str_getcsv((string) array_shift($lines), $delimiter, '"', ''));
        $columns = [];
        foreach (self::HEADERS as $key => $words) {
            foreach ($header as $i => $h) {
                if (in_array($h, $words, true) && ! in_array($i, $columns, true)) {
                    $columns[$key] = $i;
                    break;
                }
            }
        }
        $rows = [];
        $skipped = 0;
        foreach (array_slice($lines, 0, self::MAX_ROWS) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = str_getcsv($line, $delimiter, '"', '');
            $cell = fn (string $k): string => isset($columns[$k]) ? trim((string) ($cells[$columns[$k]] ?? '')) : '';
            $name = $cell('name') !== '' ? $cell('name') : trim($cell('first').' '.$cell('last'));
            $phone = Phone::normalise($cell('phone') !== '' ? $cell('phone') : null);
            $email = filter_var($cell('email'), FILTER_VALIDATE_EMAIL) !== false ? mb_strtolower($cell('email')) : null;
            if ($phone === null && $email === null) {
                $skipped++;

                continue;
            }
            [$month, $day] = self::birthday($cell('birthday'));
            $rows[] = ['name' => mb_substr($name !== '' ? $name : ($email ?? (string) $phone), 0, 160), 'phone' => $phone, 'email' => $email,
                'birth_month' => $month, 'birth_day' => $day, 'consent' => in_array(mb_strtolower($cell('consent')), ['yes', 'y', 'true', '1', 'subscribed', 'opted in', 'ja'], true)];
        }

        return ['columns' => array_map(fn (int $i) => (string) ($header[$i] ?? ''), $columns), 'rows' => $rows, 'skipped' => $skipped + max(0, count($lines) - self::MAX_ROWS)];
    }

    /**
     * @param  list<array{name: string, phone: string|null, email: string|null, birth_month: int|null, birth_day: int|null, consent: bool}>  $rows
     * @return array{added: int, matched: int}
     */
    public static function import(array $rows, string $from): array
    {
        $book = app(ContactBook::class);
        $added = 0;
        $matched = 0;
        foreach ($rows as $r) {
            $existing = $book->find($r['phone'], $r['email']);
            $id = $book->remember($r['name'], $r['phone'], $r['email'], 'import', (string) Str::ulid(), null, __('Imported from :from', ['from' => $from]),
                $r['consent'] ? 'import:'.mb_substr($from, 0, 40) : null);
            if ($r['birth_month'] !== null && $r['birth_day'] !== null) {
                $book->setBirthday($id, $r['birth_month'], $r['birth_day']);
            }
            $existing === null ? $added++ : $matched++;
        }

        return ['added' => $added, 'matched' => $matched];
    }

    /** @return array{0: int|null, 1: int|null} month and day from 1990-03-14, 14/03/1990, 14 March */
    private static function birthday(string $v): array
    {
        if ($v === '') {
            return [null, null];
        }
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $v, $m) === 1) {
            [$month, $day] = [(int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{1,2})[/.-](\d{1,2})(?:[/.-]\d{2,4})?$#', $v, $m) === 1) {
            [$day, $month] = [(int) $m[1], (int) $m[2]]; // day first, as written in South Africa
        } else {
            $t = strtotime($v.' 2000');

            return $t === false ? [null, null] : [(int) date('n', $t), (int) date('j', $t)];
        }

        return Birthdays::valid($month, $day) ? [$month, $day] : [null, null];
    }
}
