<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 93: each "Fixes WT-…" in a released commit is applied once, so a problem that comes back stays a regression. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watchtower_released_fixes', function (Blueprint $table): void {
            $table->string('reference', 12)->primary();
            $table->string('commit', 40)->nullable();
            $table->string('release', 40);
            $table->string('outcome', 20); // marked_fixed | already_closed | not_found
            $table->dateTime('applied_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watchtower_released_fixes');
    }
};
