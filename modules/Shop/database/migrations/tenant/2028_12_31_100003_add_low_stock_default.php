<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 117.3: "Tell me when stock drops to" — for every product without its own level (null: off).
        Schema::table('shop_settings', function (Blueprint $table) {
            $table->unsignedInteger('low_stock_default')->nullable()->default(3);
        });
    }

    public function down(): void
    {
        Schema::table('shop_settings', function (Blueprint $table) {
            $table->dropColumn('low_stock_default');
        });
    }
};
