<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 74: Shop Local on a map and "near me". Where a business is (the pin its owner sets — never guessed from a
 * suburb name), and its lowest price, for filtering.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('directory_listings', function (Blueprint $table) {
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();
            $table->string('pin_source', 10)->nullable(); // owner | google | sample
            $table->unsignedInteger('price_from')->nullable(); // its lowest published price, as the cards show it
            $table->index(['visible', 'lat', 'lng']);
        });
    }

    public function down(): void
    {
        Schema::table('directory_listings', function (Blueprint $table) {
            $table->dropIndex(['visible', 'lat', 'lng']);
            $table->dropColumn(['lat', 'lng', 'pin_source', 'price_from']);
        });
    }
};
