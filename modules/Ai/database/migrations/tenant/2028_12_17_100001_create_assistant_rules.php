<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 84: house rules — what WURK AI always keeps to for this business ("we never discount on Saturdays"). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('rule', 200);
            $table->ulid('added_by')->nullable();
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_rules');
    }
};
