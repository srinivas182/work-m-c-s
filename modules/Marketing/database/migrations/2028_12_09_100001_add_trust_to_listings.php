<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sprint 70, Shop Local: the listing shows the business as its own website does — logo, cover and gallery photos,
     * opening hours, where to book — its Google rating (with Google's name and a link, as Google asks) and the WURK
     * Trust Score that orders the directory.
     */
    public function up(): void
    {
        Schema::table('directory_listings', function (Blueprint $table) {
            $table->string('logo', 1000)->nullable();
            $table->json('gallery')->nullable();            // up to 8 photos from the published website
            $table->json('hours')->nullable();              // Mon–Sun, as the website shows once the owner confirmed them
            $table->string('book_path', 120)->nullable();   // the website's booking page
            $table->decimal('google_rating', 2, 1)->nullable();
            $table->unsignedInteger('google_reviews')->default(0);
            $table->string('google_url', 500)->nullable();
            $table->boolean('google_verified')->default(false);
            $table->boolean('verified')->default(false);    // Verified by WURK (ID checked)
            $table->boolean('registered')->default(false);  // registered company
            $table->unsignedTinyInteger('trust_score')->default(0);
            $table->json('trust')->nullable();              // what earned it: [{key, label, points, max}]
            $table->index(['visible', 'trust_score']);
        });
    }

    public function down(): void
    {
        Schema::table('directory_listings', function (Blueprint $table) {
            $table->dropIndex(['visible', 'trust_score']);
            $table->dropColumn(['logo', 'gallery', 'hours', 'book_path', 'google_rating', 'google_reviews', 'google_url', 'google_verified', 'verified', 'registered', 'trust_score', 'trust']);
        });
    }
};
