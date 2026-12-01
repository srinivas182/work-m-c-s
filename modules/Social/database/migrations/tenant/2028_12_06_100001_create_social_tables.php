<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Social media calendar (Sprint 33): the business's connected Facebook Page and Instagram account, its plan (tone,
 * goals, how often), and the posts — drafts until the owner approves them, then published on time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->ulid('tenant_id')->primary();
            $table->text('page_token')->nullable(); // encrypted; a long-lived Page token
            $table->string('page_id', 40)->nullable();
            $table->string('page_name', 190)->nullable();
            $table->string('ig_user_id', 40)->nullable();
            $table->string('ig_username', 120)->nullable();
            $table->string('connected_by', 26)->nullable();
            $table->dateTime('connected_at')->nullable();
            $table->json('plan')->nullable(); // {tone, goals, per_week, auto_approve}
            $table->datetimes();
        });

        Schema::create('social_posts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->dateTime('scheduled_at');
            $table->json('channels'); // ["facebook", "instagram"]
            $table->text('caption');
            $table->string('image_url', 1000)->nullable();
            $table->string('image_idea', 300)->nullable(); // what photo would suit, when there isn't one yet
            $table->string('kind', 10)->default('post'); // post | reel (a reel idea: filmed by the owner)
            $table->string('status', 12)->default('draft'); // draft | approved | published | failed
            $table->json('results')->nullable(); // per channel: {id} or {error}
            $table->ulid('approved_by')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->datetimes();
            $table->index(['tenant_id', 'scheduled_at']);
            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_posts');
        Schema::dropIfExists('social_accounts');
    }
};
