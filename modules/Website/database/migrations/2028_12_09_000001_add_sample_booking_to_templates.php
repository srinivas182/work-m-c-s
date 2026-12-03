<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sprint 70: each design's sample booking setup (services with length and price, opening hours, what is booked),
     * edited by HQ. The preview books against it, and a business that signs up with the design starts with it.
     * Empty until HQ edits it: until then it's read from the design's own price list.
     */
    public function up(): void
    {
        Schema::table('site_templates', function (Blueprint $table) {
            $table->json('booking')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('site_templates', function (Blueprint $table) {
            $table->dropColumn('booking');
        });
    }
};
