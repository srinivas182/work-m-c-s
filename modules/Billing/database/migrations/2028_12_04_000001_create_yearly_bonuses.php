<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 30b: each yearly payment earns a free .co.za domain for the year and a website built by WURK.
        // The owner chooses the name; WURK's staff register it, build the site and mark it done.
        Schema::create('yearly_bonuses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->dateTime('period_start'); // the yearly period it came with
            $table->string('domain', 120)->nullable();
            $table->boolean('wants_build')->default(true);
            $table->string('notes', 1000)->nullable();
            $table->string('status', 20)->default('waiting'); // waiting (for the owner) | requested | done
            $table->dateTime('requested_at')->nullable();
            $table->ulid('done_by')->nullable();
            $table->dateTime('done_at')->nullable();
            $table->datetimes();
            $table->unique(['tenant_id', 'period_start']);
            $table->index(['status', 'requested_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yearly_bonuses');
    }
};
