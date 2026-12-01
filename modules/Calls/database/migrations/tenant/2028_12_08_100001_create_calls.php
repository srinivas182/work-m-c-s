<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 35: calls that rang through to the business's WURK number, what the caller was sent, and their message.
        Schema::create('calls', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('session', 120)->unique(); // the provider's call id
            $table->string('caller', 20)->nullable();
            $table->dateTime('started_at');
            $table->unsignedInteger('seconds')->nullable();
            $table->string('followed_up', 10)->nullable(); // whatsapp | sms | none
            $table->string('recording', 1000)->nullable();
            $table->text('transcript')->nullable();
            $table->string('summary', 300)->nullable();
            $table->ulid('contact_id')->nullable();
            $table->dateTime('handled_at')->nullable();
            $table->datetimes();
            $table->index(['tenant_id', 'started_at']);
        });

        Schema::create('call_settings', function (Blueprint $table) {
            $table->ulid('tenant_id')->primary();
            $table->boolean('follow_up')->default(true);
            $table->boolean('voicemail')->default(true);
            $table->string('greeting', 300)->nullable();
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_settings');
        Schema::dropIfExists('calls');
    }
};
