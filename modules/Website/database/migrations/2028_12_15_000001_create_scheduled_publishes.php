<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 81: "publish this later" — a page or post that goes live at a set time. Kept centrally so the scheduler finds
 * what's due without visiting every business.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_scheduled_publishes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('page_id');
            $table->dateTime('publish_at');
            $table->ulid('scheduled_by')->nullable();
            $table->datetimes();
            $table->unique(['tenant_id', 'page_id']);
            $table->index('publish_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_scheduled_publishes');
    }
};
