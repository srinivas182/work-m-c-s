<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 71: a business's Shop Local page is its profile — what it says about itself on its website (about, highlights,
 * what it offers, team, questions, accreditations, its address) and its latest reviews, kept with the listing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('directory_listings', function (Blueprint $table) {
            $table->json('profile')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('directory_listings', function (Blueprint $table) {
            $table->dropColumn('profile');
        });
    }
};
