<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sprint 67: features that came with another module get their own switch, so each package can include exactly what the
 * pricing table says (e.g. Missed calls came with the website chat, Memberships with Loyalty, Shipping with the shop).
 *
 * Everything sold so far keeps what it had: every package version, every per-business grant and every add-on that has
 * the parent also gets its parts. Not a commercial change — it records what those versions already included.
 */
return new class extends Migration
{
    /** parent => the features that came with it until now */
    private const SPLITS = [
        'chatbot' => ['missed-calls', 'whatsapp-commands', 'owner-summary'],
        'bookings' => ['phone-bookings', 'patient-records'],
        'loyalty' => ['memberships'],
        'marketing' => ['social'],
        'shop' => ['shipping'],
        'website' => ['ai-posts'],
    ];

    public function up(): void
    {
        foreach (DB::table('package_versions')->get(['id', 'modules']) as $row) {
            $modules = array_values(array_map('strval', (array) json_decode((string) $row->modules, true)));
            $with = self::withParts($modules);
            if ($with !== $modules) {
                DB::table('package_versions')->where('id', $row->id)->update(['modules' => json_encode($with)]);
            }
        }
        foreach (['entitlement_overrides', 'subscription_addons'] as $table) {
            foreach (DB::table($table)->whereIn('module_key', array_keys(self::SPLITS))->get() as $row) {
                foreach (self::SPLITS[$row->module_key] as $part) {
                    $copy = (array) $row;
                    $copy['module_key'] = $part;
                    DB::table($table)->insertOrIgnore($copy); // a per-business choice already made for the part wins
                }
            }
        }
    }

    public function down(): void
    {
        $parts = array_merge(...array_values(self::SPLITS));
        foreach (DB::table('package_versions')->get(['id', 'modules']) as $row) {
            $modules = (array) json_decode((string) $row->modules, true);
            DB::table('package_versions')->where('id', $row->id)->update(['modules' => json_encode(array_values(array_diff($modules, $parts)))]);
        }
        foreach (['entitlement_overrides', 'subscription_addons'] as $table) {
            DB::table($table)->whereIn('module_key', $parts)->delete();
        }
    }

    /**
     * @param  list<string>  $modules
     * @return list<string>
     */
    private static function withParts(array $modules): array
    {
        $with = $modules;
        foreach (self::SPLITS as $parent => $parts) {
            if (in_array($parent, $modules, true)) {
                $with = [...$with, ...$parts];
            }
        }

        return array_values(array_unique($with));
    }
};
