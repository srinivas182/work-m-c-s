<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Sprint 71: the influencer directory ("Creators" in the menu) starts open, with its sample creators. Servers that had
 * it closed by default get it opened once; HQ can still close it in Admin → Influencers.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('platform_settings')->where('key', 'directory.influencers')->delete();
        Cache::forget('platform-setting:directory.influencers');
    }

    public function down(): void {}
};
