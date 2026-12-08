<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Job cards (Sprint 103), per business:
 * - work_jobs ("jobs" is Laravel's queue table): one piece of work for a customer — a car, a geyser, a suit — with its stage, who's on it and when it's promised;
 * - job_items: the quote's lines (labour, parts), each approved or declined by the customer;
 * - job_events: everything that happened, in order — stage changes, notes, photos, messages both ways, approvals;
 * - job_settings: the business's own stages and which ones tell the customer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_job_settings', function (Blueprint $table) {
            $table->ulid('tenant_id')->primary();
            $table->boolean('enabled')->nullable(); // null: on for workshop and trade industries, off otherwise
            $table->json('stages')->nullable(); // [{key, label, tell}] — null: the defaults
            $table->datetimes();
        });
        Schema::create('work_jobs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->ulid('branch_id')->nullable();
            $table->unsignedInteger('number');
            $table->ulid('contact_id')->nullable();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_email', 255)->nullable();
            $table->string('kind', 10)->default('bring_in'); // bring_in | on_site
            $table->string('subject', 160); // "VW Polo · CA 123-456", "Geyser at 12 Oak St"
            $table->json('details')->nullable(); // {registration, make, model, mileage, address}
            $table->text('problem');
            $table->string('source', 12)->default('back_office'); // chat | whatsapp | form | walk_in | phone | booking | back_office
            $table->string('stage', 30);
            $table->ulid('assigned_to')->nullable(); // a team member (identity)
            $table->dateTime('ready_by')->nullable();
            $table->string('quote_status', 10)->default('none'); // none | sent | approved | partly | declined
            $table->dateTime('quote_sent_at')->nullable();
            $table->ulid('invoice_id')->nullable();
            $table->dateTime('late_warned_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->ulid('created_by')->nullable();
            $table->datetimes();
            $table->unique(['tenant_id', 'number']);
            $table->index(['tenant_id', 'stage']);
            $table->index(['tenant_id', 'assigned_to']);
        });
        Schema::create('work_job_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->foreignUlid('job_id')->constrained('work_jobs')->cascadeOnDelete();
            $table->string('kind', 10)->default('labour'); // labour | part | other
            $table->string('description', 200);
            $table->decimal('quantity', 8, 2)->default(1);
            $table->unsignedInteger('unit_cents');
            $table->string('status', 10)->default('proposed'); // proposed | approved | declined
            $table->dateTime('decided_at')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->datetimes();
        });
        Schema::create('work_job_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->foreignUlid('job_id')->constrained('work_jobs')->cascadeOnDelete();
            $table->string('type', 16); // created | stage | assigned | note | message | quote | approved | declined | invoiced | told
            $table->boolean('from_customer')->default(false);
            $table->boolean('customer_sees')->default(false);
            $table->ulid('by')->nullable();
            $table->text('body')->nullable();
            $table->json('data')->nullable();
            $table->dateTime('created_at');
            $table->index(['job_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_job_events');
        Schema::dropIfExists('work_job_items');
        Schema::dropIfExists('work_jobs');
        Schema::dropIfExists('work_job_settings');
    }
};
