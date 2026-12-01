<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Google Business Profile (Sprint 31): the owner's own Google connection and the listing it manages, and Google
 * reviews kept beside WURK's own (marked by `source`, matched by Google's review name).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_profiles', function (Blueprint $table) {
            $table->ulid('tenant_id')->primary();
            $table->text('access_token')->nullable(); // encrypted
            $table->text('refresh_token')->nullable(); // encrypted
            $table->dateTime('expires_at')->nullable();
            $table->string('account_label', 190)->nullable(); // the Google account's email
            $table->string('account', 80)->nullable(); // accounts/123
            $table->string('location', 80)->nullable(); // locations/456
            $table->string('title', 190)->nullable();
            $table->string('place_id', 120)->nullable();
            $table->string('verification', 30)->nullable(); // verified | pending | unverified
            $table->dateTime('reviews_synced_at')->nullable();
            $table->dateTime('checked_at')->nullable();
            $table->datetimes();
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->string('source', 10)->default('wurk')->after('request_id'); // wurk | google
            $table->string('external_id', 190)->nullable()->after('source'); // Google's review name
            $table->text('reply_draft')->nullable()->after('reply'); // an AI draft waiting for the owner
            $table->unique(['tenant_id', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'external_id']);
            $table->dropColumn(['source', 'external_id', 'reply_draft']);
        });
        Schema::dropIfExists('google_profiles');
    }
};
