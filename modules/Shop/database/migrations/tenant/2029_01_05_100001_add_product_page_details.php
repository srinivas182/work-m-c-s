<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Sprint 123: a short description beside the price, "buy more, pay less" (percent off from a quantity), a photo per
 * choice (the red one shows the red photo), and "tell me when it's back" for sold-out choices.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_products', function (Blueprint $table) {
            $table->string('summary', 300)->nullable()->after('description');
            $table->json('price_breaks')->nullable()->after('summary'); // [{min: 5, percent: 10}], highest min that applies
        });
        Schema::table('shop_variants', function (Blueprint $table) {
            $table->string('photo', 500)->nullable()->after('label');
        });
        Schema::create('shop_stock_alerts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->ulid('variant_id')->index();
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_stock_alerts');
        Schema::table('shop_variants', fn (Blueprint $table) => $table->dropColumn('photo'));
        Schema::table('shop_products', fn (Blueprint $table) => $table->dropColumn(['summary', 'price_breaks']));
    }
};
