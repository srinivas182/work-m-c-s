<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 83: what a suggestion offers the owner — ideas to tick, and publishing later or keeping a draft. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistant_actions', function (Blueprint $table) {
            $table->json('offer')->nullable()->after('preview_url');
        });
    }

    public function down(): void
    {
        Schema::table('assistant_actions', function (Blueprint $table) {
            $table->dropColumn('offer');
        });
    }
};
