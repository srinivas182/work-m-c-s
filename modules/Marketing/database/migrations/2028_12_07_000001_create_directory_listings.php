<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 34: the WURK Directory — one row per business, kept in step with what its website publishes (nightly
        // and when the owner saves), so consumers can search across every business without touching their databases.
        Schema::create('directory_listings', function (Blueprint $table) {
            $table->foreignUlid('tenant_id')->primary()->constrained('tenants')->cascadeOnDelete();
            $table->string('handle', 63)->unique();
            $table->string('name', 190);
            $table->string('trade', 60)->nullable()->index(); // an industry page's slug
            $table->string('summary', 300)->nullable();
            $table->string('suburb', 80)->nullable();
            $table->string('city', 80)->nullable()->index();
            $table->string('phone', 30)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->string('website', 255);
            $table->string('photo', 1000)->nullable();
            $table->json('services')->nullable(); // [{name, price, from}] as published
            $table->string('search', 2000)->nullable(); // lower-case words to match
            $table->decimal('rating', 2, 1)->nullable();
            $table->unsignedInteger('reviews')->default(0);
            $table->boolean('bookable')->default(false);
            $table->dateTime('next_slot')->nullable(); // the next free time to book, when it was refreshed (35)
            $table->boolean('listed')->default(true); // the owner's choice
            $table->boolean('visible')->default(false); // listed, live, published and not a demo
            $table->boolean('owner_set')->default(false); // the owner chose the area themselves
            $table->dateTime('refreshed_at')->nullable();
            $table->datetimes();
            $table->index(['visible', 'trade', 'city']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('directory_listings');
    }
};
