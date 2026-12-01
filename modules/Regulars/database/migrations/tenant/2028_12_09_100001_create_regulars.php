<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Regular income (Sprint 36): gift vouchers, membership plans and session packs, and the people on them. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regulars_settings', function (Blueprint $table) {
            $table->ulid('tenant_id')->primary();
            $table->boolean('vouchers_on')->default(false);
            $table->json('amounts')->nullable(); // suggested amounts, cents
            $table->datetimes();
        });

        Schema::create('gift_vouchers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('code', 20);
            $table->unsignedInteger('amount_cents');
            $table->unsignedInteger('balance_cents');
            $table->string('buyer_name', 120);
            $table->string('buyer_email', 190)->nullable();
            $table->string('buyer_phone', 20)->nullable();
            $table->string('recipient_name', 120)->nullable();
            $table->string('message', 300)->nullable();
            $table->string('status', 10)->default('pending'); // pending | active | used | expired | cancelled
            $table->dateTime('expires_at')->nullable();
            $table->datetimes();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('gift_voucher_uses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->ulid('voucher_id')->index();
            $table->unsignedInteger('cents');
            $table->ulid('by')->nullable();
            $table->datetimes();
        });

        Schema::create('regulars_plans', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('kind', 10); // membership | pack
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('price_cents');
            $table->unsignedSmallInteger('sessions')->nullable(); // a month (membership) or in the pack
            $table->unsignedSmallInteger('valid_days')->nullable(); // a pack's
            $table->boolean('active')->default(true);
            $table->datetimes();
        });

        Schema::create('regulars_members', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->ulid('plan_id')->index();
            $table->ulid('contact_id')->nullable();
            $table->string('name', 120);
            $table->string('phone', 20)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('status', 10)->default('pending'); // pending | active | overdue | ended
            $table->unsignedSmallInteger('sessions_left')->nullable();
            $table->dateTime('paid_until')->nullable();
            $table->dateTime('reminded_at')->nullable();
            $table->datetimes();
            $table->index(['tenant_id', 'status', 'paid_until']);
        });

        Schema::create('regulars_payments', function (Blueprint $table) {
            $table->ulid('id')->primary(); // the payment reference is "mp_<id>"
            $table->ulid('tenant_id')->index();
            $table->ulid('member_id')->index();
            $table->unsignedInteger('cents');
            $table->string('status', 10)->default('pending'); // pending | paid
            $table->datetimes();
        });

        Schema::create('regulars_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->ulid('member_id')->index();
            $table->ulid('by')->nullable();
            $table->datetimes();
        });
    }

    public function down(): void
    {
        foreach (['regulars_sessions', 'regulars_payments', 'regulars_members', 'regulars_plans', 'gift_voucher_uses', 'gift_vouchers', 'regulars_settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
