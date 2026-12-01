<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 39: the weekly coach — on or off, and each week's note (kept so the owner can look back).
        Schema::create('growth_coach_settings', function (Blueprint $table) {
            $table->ulid('tenant_id')->primary();
            $table->boolean('enabled')->default(true);
            $table->boolean('whatsapp')->default(true);
            $table->datetimes();
        });
        Schema::create('growth_coach_notes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->date('week_of'); // the Monday it was written
            $table->json('tips'); // list<string>
            $table->json('facts'); // what WURK AI was shown
            $table->unsignedSmallInteger('sent_to')->default(0);
            $table->string('helpful', 5)->nullable(); // yes | no, the owner's answer
            $table->datetimes();
            $table->unique(['tenant_id', 'week_of']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('growth_coach_notes');
        Schema::dropIfExists('growth_coach_settings');
    }
};
