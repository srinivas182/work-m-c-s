<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Sprint 124: carts saved once a shopper gives their details (with or without permission to remind them), reminders
 * and the order that brought them back; daily shop numbers (views → added → checkout → ordered → paid) per product
 * and per source (WhatsApp, Google, Facebook…), counted on WURK itself — no trackers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_carts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('token', 40)->unique();
            $table->json('lines');
            $table->string('name', 120)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->boolean('remind')->default(false);
            $table->unsignedInteger('subtotal_cents')->default(0);
            $table->string('source', 30)->nullable();
            $table->unsignedTinyInteger('reminders_sent')->default(0);
            $table->dateTime('last_reminded_at')->nullable();
            $table->string('coupon_code', 40)->nullable();
            $table->ulid('order_id')->nullable();
            $table->boolean('recovered')->default(false);
            $table->dateTime('stopped_at')->nullable();
            $table->datetimes();
        });
        Schema::create('shop_daily_stats', function (Blueprint $table) {
            $table->ulid('tenant_id');
            $table->date('day');
            $table->string('product_id', 26)->default(''); // '' = the whole shop
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('adds')->default(0);
            $table->unsignedInteger('checkouts')->default(0);
            $table->unsignedInteger('orders')->default(0);
            $table->unsignedInteger('paid')->default(0);
            $table->unsignedBigInteger('revenue_cents')->default(0);
            $table->unsignedBigInteger('recovered_cents')->default(0);
            $table->primary(['tenant_id', 'day', 'product_id']);
        });
        Schema::create('shop_source_stats', function (Blueprint $table) {
            $table->ulid('tenant_id');
            $table->date('day');
            $table->string('source', 30);
            $table->unsignedInteger('visits')->default(0);
            $table->unsignedInteger('orders')->default(0);
            $table->unsignedBigInteger('revenue_cents')->default(0);
            $table->primary(['tenant_id', 'day', 'source']);
        });
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->string('source', 30)->nullable();
            $table->ulid('cart_id')->nullable();
        });
        Schema::table('shop_settings', function (Blueprint $table) {
            $table->boolean('cart_reminders')->default(true);
            $table->unsignedTinyInteger('cart_coupon_percent')->nullable(); // null = WURK's default; 0 = no coupon
        });
    }

    public function down(): void
    {
        Schema::table('shop_settings', fn (Blueprint $table) => $table->dropColumn(['cart_reminders', 'cart_coupon_percent']));
        Schema::table('shop_orders', fn (Blueprint $table) => $table->dropColumn(['source', 'cart_id']));
        Schema::dropIfExists('shop_source_stats');
        Schema::dropIfExists('shop_daily_stats');
        Schema::dropIfExists('shop_carts');
    }
};
