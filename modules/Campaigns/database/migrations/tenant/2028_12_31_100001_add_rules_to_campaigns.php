<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 119.1: "Choose who" — the rules of a 'custom' audience, e.g. [{"key":"service","value":"…"}].
        Schema::table('campaigns', function (Blueprint $table) {
            $table->json('rules')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn('rules');
        });
    }
};
