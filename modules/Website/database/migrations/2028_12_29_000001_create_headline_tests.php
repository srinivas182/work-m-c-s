<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 137: "Test two headlines" — the home page's hero shown two ways, half the visitors each, counting visits and
 * enquiries/bookings/orders per version until a winner is clear. Kept centrally so the daily check finds every test.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_headline_tests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('page_id');
            $table->string('block_id', 64);
            $table->json('a'); // {heading, text, primaryLabel} as published when the test started
            $table->json('b');
            $table->string('status', 12)->default('running'); // running | won_a | won_b | no_winner | stopped
            $table->unsignedInteger('views_a')->default(0);
            $table->unsignedInteger('views_b')->default(0);
            $table->unsignedInteger('leads_a')->default(0);
            $table->unsignedInteger('leads_b')->default(0);
            $table->ulid('started_by')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->boolean('applied')->default(false); // the winning words were put on the page
            $table->datetimes();
            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_headline_tests');
    }
};
