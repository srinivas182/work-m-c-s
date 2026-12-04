<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 76: what Shop Local does for each business, a day at a time — how often it was shown in searches, its profile
 * opened, and each way customers reached out. Counts only: nothing about who.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directory_stats', function (Blueprint $table) {
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->date('day');
            foreach (['shown', 'views', 'book', 'whatsapp', 'call', 'website', 'directions', 'share', 'save'] as $column) {
                $table->unsignedInteger($column)->default(0);
            }
            $table->primary(['tenant_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('directory_stats');
    }
};
