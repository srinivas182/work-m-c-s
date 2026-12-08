<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sprint 103: job cards come with every package (like bookings), so existing package versions get them too. Whether a
 * business uses them is its own switch (on by default for workshops and trades).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('package_versions')->get(['id', 'modules']) as $row) {
            $modules = array_values(array_map('strval', (array) json_decode((string) $row->modules, true)));
            if ($modules !== [] && ! in_array('jobs', $modules, true)) {
                DB::table('package_versions')->where('id', $row->id)->update(['modules' => json_encode([...$modules, 'jobs'])]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('package_versions')->get(['id', 'modules']) as $row) {
            $modules = (array) json_decode((string) $row->modules, true);
            DB::table('package_versions')->where('id', $row->id)->update(['modules' => json_encode(array_values(array_diff($modules, ['jobs'])))]);
        }
    }
};
