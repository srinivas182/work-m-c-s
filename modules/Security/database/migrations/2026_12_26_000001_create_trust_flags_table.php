<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 130: things for WURK HQ to look at — abuse reports from visitors, pages stopped at publish, campaigns waiting for a check. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trust_flags', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('kind', 30);                 // report | site_blocked | campaign_review
            $table->ulid('tenant_id')->nullable();
            $table->string('site', 255)->nullable();     // the website address it's about
            $table->string('subject_id', 64)->nullable(); // the page or campaign
            $table->string('summary', 255);
            $table->json('details')->nullable();
            $table->string('contact', 255)->nullable();  // a reporter who wants to hear back
            $table->string('status', 20)->default('open'); // open | approved | rejected | dismissed
            $table->ulid('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['status', 'created_at']);
            $table->index(['tenant_id', 'kind', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trust_flags');
    }
};
