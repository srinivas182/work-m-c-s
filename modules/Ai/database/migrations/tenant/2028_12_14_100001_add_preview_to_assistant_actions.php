<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 79: a change Ask WURK suggests can come with a preview (the website, before and after). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistant_actions', function (Blueprint $table) {
            $table->string('preview_url', 500)->nullable()->after('link');
        });
    }

    public function down(): void
    {
        Schema::table('assistant_actions', function (Blueprint $table) {
            $table->dropColumn('preview_url');
        });
    }
};
