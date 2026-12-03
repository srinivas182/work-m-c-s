<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sprint 68: partner businesses come with the packages that market (Grow and Pro, those with campaigns), as agreed.
 * Packages that already exist get it the same way new ones do.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('package_versions')->get(['id', 'modules']) as $row) {
            $modules = array_values(array_map('strval', (array) json_decode((string) $row->modules, true)));
            if (in_array('marketing', $modules, true) && ! in_array('partner-businesses', $modules, true)) {
                DB::table('package_versions')->where('id', $row->id)->update(['modules' => json_encode([...$modules, 'partner-businesses'])]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('package_versions')->get(['id', 'modules']) as $row) {
            $modules = array_values(array_map('strval', (array) json_decode((string) $row->modules, true)));
            DB::table('package_versions')->where('id', $row->id)->update(['modules' => json_encode(array_values(array_diff($modules, ['partner-businesses'])))]);
        }
    }
};
