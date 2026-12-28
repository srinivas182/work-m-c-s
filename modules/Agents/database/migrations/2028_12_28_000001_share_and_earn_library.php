<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 134b/c "Share & Earn": the post library's tabs, industries and designs (pictures drawn with the agent's own
 * link on them), which post brought each business or team member, the library posts already added (so a post HQ
 * deleted never comes back), and owners' OK to show their business in "Local spotlight".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_posts', function (Blueprint $table) {
            $table->string('tab', 12)->default('business')->after('audience'); // agents | business | industry | questions | tips | myths | moments
            $table->string('industry_group', 20)->nullable()->after('tab');
            $table->json('industries')->nullable()->after('industry_group');
            $table->json('design')->nullable()->after('image_path');            // drawn in the browser with the agent's link on it
            $table->string('reply', 60)->nullable()->after('caption');          // the reply prompt, e.g. "Comment ME"
            $table->string('seed_key', 60)->nullable()->unique()->after('id');  // library posts: their key in posts.php
            $table->index(['tab', 'published']);
        });
        DB::table('agent_posts')->where('audience', 'agents')->update(['tab' => 'agents']);

        Schema::create('agent_post_library', function (Blueprint $table) {
            $table->string('seed_key', 60)->primary();
            $table->dateTime('added_at');
        });

        Schema::table('agent_businesses', function (Blueprint $table) {
            $table->ulid('post_id')->nullable(); // the post whose link brought the business
        });
        Schema::table('agents', function (Blueprint $table) {
            $table->ulid('via_post_id')->nullable(); // the post whose join link brought this agent
        });

        Schema::create('agent_spotlights', function (Blueprint $table) {
            $table->ulid('tenant_id')->primary();
            $table->ulid('allowed_by');
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_spotlights');
        Schema::table('agents', fn (Blueprint $table) => $table->dropColumn('via_post_id'));
        Schema::table('agent_businesses', fn (Blueprint $table) => $table->dropColumn('post_id'));
        Schema::dropIfExists('agent_post_library');
        Schema::table('agent_posts', function (Blueprint $table) {
            $table->dropIndex(['tab', 'published']);
            $table->dropUnique(['seed_key']);
            $table->dropColumn(['tab', 'industry_group', 'industries', 'design', 'reply', 'seed_key']);
        });
    }
};
