<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 115.2: "Your menu" — the menu items a business chose to leave out (nothing is switched off by it).
        Schema::create('menu_hidden', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('route', 80);
            $table->ulid('hidden_by')->nullable();
            $table->datetimes();
            $table->unique(['tenant_id', 'route']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_hidden');
    }
};
