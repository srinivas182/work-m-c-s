<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sprint 28.2: modules that every business had (they weren't tied to a package) can now be switched per package and
 * per business. Every package version sold so far gets their keys, so no business loses anything it was using.
 *
 * Package versions are immutable for commercial changes made in the admin; this is not one: it records what those
 * versions already included.
 */
return new class extends Migration
{
    private const KEYS = ['chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports'];

    public function up(): void
    {
        foreach (DB::table('package_versions')->get(['id', 'modules']) as $row) {
            $modules = (array) json_decode((string) $row->modules, true);
            $merged = array_values(array_unique([...$modules, ...self::KEYS]));
            if ($merged !== $modules) {
                DB::table('package_versions')->where('id', $row->id)->update(['modules' => json_encode($merged)]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('package_versions')->get(['id', 'modules']) as $row) {
            $modules = (array) json_decode((string) $row->modules, true);
            DB::table('package_versions')->where('id', $row->id)->update(['modules' => json_encode(array_values(array_diff($modules, self::KEYS)))]);
        }
    }
};
