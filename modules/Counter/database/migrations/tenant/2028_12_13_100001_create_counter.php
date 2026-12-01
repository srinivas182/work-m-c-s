<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 40: the business's own SnapScan and Zapper accounts (keys encrypted), and each QR shown at the counter.
        Schema::create('counter_settings', function (Blueprint $table) {
            $table->ulid('tenant_id')->primary();
            $table->string('snapscan_code', 60)->nullable(); // its SnapCode
            $table->text('snapscan_key')->nullable(); // Merchant API key (encrypted)
            $table->unsignedBigInteger('zapper_merchant_id')->nullable();
            $table->unsignedBigInteger('zapper_site_id')->nullable();
            $table->text('zapper_token')->nullable(); // integration token (encrypted)
            $table->string('tap_partner', 20)->nullable(); // yoco | ikhokha | adumo: the card app the business taps with
            $table->datetimes();
        });
        Schema::create('counter_charges', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('reference', 30)->unique(); // ct_… shown to the customer and sent to the provider
            $table->string('provider', 20); // snapscan | zapper
            $table->unsignedBigInteger('amount_cents');
            $table->string('status', 12)->default('pending'); // pending | paid | cancelled
            $table->text('code'); // what the QR says
            $table->string('provider_ref', 120)->nullable();
            $table->ulid('branch_id')->nullable();
            $table->ulid('created_by')->nullable();
            $table->string('claimed_type', 30)->nullable(); // what it paid for: sale | order | booking
            $table->ulid('claimed_id')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('counter_charges');
        Schema::dropIfExists('counter_settings');
    }
};
