<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The home page's headline test (Sprint 28.1): visits and sign-ups per headline, per day. No personal data.
        Schema::create('marketing_headline_counts', function (Blueprint $table) {
            $table->string('variant', 8);
            $table->date('day');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('signups')->default(0);
            $table->primary(['variant', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_headline_counts');
    }
};
