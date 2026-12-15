<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 119.3: ready-made journeys — messages WURK sends by itself each morning to the right customers.
        Schema::create('campaign_journeys', function (Blueprint $table) {
            $table->ulid('tenant_id');
            $table->string('key', 20); // win_back | due_back | birthday
            $table->boolean('on')->default(false);
            $table->string('channel', 10)->default('email');
            $table->string('subject', 150)->nullable();
            $table->text('body');
            $table->unsignedSmallInteger('days')->nullable(); // win_back: how long away
            $table->timestamps();
            $table->primary(['tenant_id', 'key']);
        });
        // Who each journey reached, so nobody hears the same journey too often.
        Schema::create('journey_sends', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('journey', 20);
            $table->ulid('contact_id');
            $table->ulid('campaign_id');
            $table->dateTime('sent_at');
            $table->index(['tenant_id', 'journey', 'contact_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journey_sends');
        Schema::dropIfExists('campaign_journeys');
    }
};
