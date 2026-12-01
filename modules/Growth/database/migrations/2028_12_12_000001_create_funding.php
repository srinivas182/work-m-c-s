<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 39: lenders WURK has vetted (registered credit providers or funders), and businesses' requests to them.
        Schema::create('funding_partners', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name', 120);
            $table->string('kind', 30); // cash_advance | loan | asset_finance | invoice_finance
            $table->string('blurb', 500);
            $table->string('ncr_number', 40)->nullable(); // the National Credit Regulator registration, when it lends
            $table->unsignedSmallInteger('min_months')->default(6); // trading on WURK
            $table->unsignedBigInteger('min_monthly_cents')->default(0); // average monthly takings
            $table->unsignedBigInteger('max_amount_cents')->nullable();
            $table->unsignedSmallInteger('fee_bp')->default(0); // WURK's referral fee, of the amount funded
            $table->string('email', 190); // where requests go
            $table->string('website', 255)->nullable();
            $table->boolean('active')->default(true);
            $table->datetimes();
        });
        Schema::create('funding_requests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUlid('partner_id')->constrained('funding_partners');
            $table->ulid('identity_id'); // who asked and consented
            $table->unsignedBigInteger('amount_cents');
            $table->string('purpose', 300);
            $table->json('snapshot'); // exactly what was shared
            $table->text('consent'); // the words they agreed to
            $table->dateTime('consented_at');
            $table->string('status', 20)->default('sent'); // sent | contacted | approved | funded | declined | withdrawn
            $table->unsignedBigInteger('funded_cents')->nullable();
            $table->unsignedBigInteger('fee_cents')->nullable();
            $table->string('note', 500)->nullable();
            $table->datetimes();
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('funding_requests');
        Schema::dropIfExists('funding_partners');
    }
};
