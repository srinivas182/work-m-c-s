<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 146: "Your month" — the monthly growth report on the 1st (on unless the owner switches it off).
        Schema::table('report_settings', function (Blueprint $t) {
            $t->boolean('monthly_report')->default(true);
            $t->string('month_report_sent_for', 7)->nullable(); // 2026-11
        });
    }

    public function down(): void
    {
        Schema::table('report_settings', function (Blueprint $t) {
            $t->dropColumn(['monthly_report', 'month_report_sent_for']);
        });
    }
};
