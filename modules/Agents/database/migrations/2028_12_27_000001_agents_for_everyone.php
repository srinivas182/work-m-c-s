<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 132 "Agents for everyone": how each agent joined (added by HQ, a business owner, or signed up themselves),
 * a "pending" status for people who joined until HQ approves, and the share library with its click counts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->string('source', 10)->default('hq')->after('status'); // hq | owner | joined
        });

        Schema::create('agent_posts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title', 120);
            $table->text('caption');                       // {link} becomes the agent's own link
            $table->string('image_path', 255)->nullable(); // on the public disk
            $table->string('audience', 10)->default('businesses'); // businesses (customers for WURK) | agents (recruiting)
            $table->boolean('published')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['published', 'position']);
        });

        Schema::create('agent_post_clicks', function (Blueprint $table) {
            $table->id();
            $table->ulid('agent_id');
            $table->ulid('post_id')->nullable();           // null: the plain link, not from a post
            $table->date('day');
            $table->unsignedInteger('clicks')->default(0);
            $table->unique(['agent_id', 'post_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_post_clicks');
        Schema::dropIfExists('agent_posts');
        Schema::table('agents', fn (Blueprint $table) => $table->dropColumn('source'));
    }
};
