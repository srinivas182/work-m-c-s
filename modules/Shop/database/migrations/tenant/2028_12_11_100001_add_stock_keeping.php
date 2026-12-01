<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock keeping (Sprint 38): barcodes, a low-stock level and reorder quantity per item, suppliers to reorder from on
 * WhatsApp, a record of every count and delivery, and when a branch was last told it was running low.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_suppliers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('name', 120);
            $table->string('whatsapp', 20)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('note', 300)->nullable();
            $table->dateTime('ordered_at')->nullable();
            $table->datetimes();
        });
        Schema::table('shop_variants', function (Blueprint $table) {
            $table->string('barcode', 64)->nullable()->after('sku')->index();
            $table->integer('low_at')->nullable()->after('stock');
            $table->unsignedInteger('reorder_qty')->nullable()->after('low_at');
            $table->ulid('supplier_id')->nullable()->after('reorder_qty');
        });
        Schema::table('shop_stock', function (Blueprint $table) {
            $table->dateTime('low_alerted_at')->nullable();
        });
        Schema::create('shop_stock_moves', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->ulid('variant_id')->index();
            $table->ulid('branch_id')->nullable();
            $table->integer('delta');
            $table->string('reason', 12); // received | counted | adjusted
            $table->ulid('by')->nullable();
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_stock_moves');
        Schema::table('shop_stock', fn (Blueprint $table) => $table->dropColumn('low_alerted_at'));
        Schema::table('shop_variants', function (Blueprint $table) {
            $table->dropIndex(['barcode']);
            $table->dropColumn(['barcode', 'low_at', 'reorder_qty', 'supplier_id']);
        });
        Schema::dropIfExists('shop_suppliers');
    }
};
