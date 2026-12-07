<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 89: a customer's birthday — day and month only (never the year: it's for a treat, not their age).
        Schema::table('contacts', function (Blueprint $table) {
            $table->unsignedTinyInteger('birth_month')->nullable();
            $table->unsignedTinyInteger('birth_day')->nullable();
            $table->index(['tenant_id', 'birth_month', 'birth_day']);
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'birth_month', 'birth_day']);
            $table->dropColumn(['birth_month', 'birth_day']);
        });
    }
};
