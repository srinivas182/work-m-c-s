<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Ideas for WURK (Sprint 102), on the central database because HQ reads them across every business:
 * - idea_themes: one numbered idea (IDEA-XXXXXX) per need, grouping what owners asked for in their own words;
 * - ideas: what one owner asked for, with the industry and template their website was set up with;
 * - idea_rewards: credits for the owners who asked, owed when the idea ships and paid by HQ;
 * - idea_released: each "Ships IDEA-…" applied once, ever (like Watchtower's released fixes);
 * - idea_notices (+ reads): the thank-you pop-ups in a business's back office, dismissed by each person for themselves.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idea_themes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 12)->unique(); // IDEA-7K2Q9M
            $table->string('title', 160);
            $table->text('summary')->nullable();
            $table->text('how_it_works')->nullable(); // filled in when it ships; the reply to owners who ask again
            $table->string('category_key', 60)->nullable(); // the industry; null = every industry
            $table->string('area', 20)->default('other');
            $table->string('status', 12)->default('new'); // new | planned | building | live | declined
            $table->string('live_in', 60)->nullable();
            $table->dateTime('live_at')->nullable();
            $table->datetimes();
            $table->index(['status', 'category_key']);
        });
        Schema::create('ideas', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->nullable(); // null: asked by a prospect in WURK's website chat
            $table->string('source', 10)->default('owner'); // owner | prospect
            $table->ulid('identity_id')->nullable();
            $table->string('category_key', 60)->nullable();
            $table->string('template_key', 60)->nullable();
            $table->string('area', 20)->default('other'); // website | bookings | shop | payments | marketing | other
            $table->text('need');
            $table->text('why')->nullable();
            $table->json('answers')->nullable(); // the industry's questions (salons: deposits, products, walk-ins, …)
            $table->boolean('may_name')->default(false); // may WURK name the business when it ships
            $table->string('name_as', 12)->default('business'); // business | first_name
            $table->foreignUlid('theme_id')->nullable()->constrained('idea_themes')->nullOnDelete();
            $table->string('matched_by', 8)->nullable(); // hq | ai | words — how it joined its idea
            $table->string('state', 10)->default('open'); // open | answered (already built: closed with a reply)
            $table->text('reply')->nullable(); // what WURK answered
            $table->dateTime('replied_at')->nullable();
            $table->ulid('follow_up_of')->nullable(); // "tell us more" after an automatic answer
            $table->datetimes();
            $table->index(['tenant_id', 'created_at']);
            $table->index(['theme_id']);
            $table->index(['category_key', 'created_at']);
        });
        Schema::create('idea_rewards', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('theme_id')->constrained('idea_themes')->cascadeOnDelete();
            $table->foreignUlid('idea_id')->constrained('ideas')->cascadeOnDelete();
            $table->ulid('tenant_id');
            $table->string('kind', 8); // first | also
            $table->unsignedInteger('credits');
            $table->string('status', 10)->default('owed'); // owed | paid | skipped
            $table->string('note', 200)->nullable(); // why it was skipped (the monthly cap)
            $table->dateTime('paid_at')->nullable();
            $table->ulid('paid_by')->nullable();
            $table->datetimes();
            $table->unique(['theme_id', 'tenant_id']); // one reward per business per idea
            $table->index(['status', 'created_at']);
        });
        Schema::create('idea_notices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id');
            $table->foreignUlid('theme_id')->nullable()->constrained('idea_themes')->cascadeOnDelete();
            $table->string('kind', 12); // received | answered | planned | building | live | rewarded
            $table->string('title', 160);
            $table->text('body');
            $table->datetimes();
            $table->index(['tenant_id', 'created_at']);
        });
        Schema::create('idea_notice_reads', function (Blueprint $table) {
            $table->foreignUlid('notice_id')->constrained('idea_notices')->cascadeOnDelete();
            $table->ulid('identity_id');
            $table->dateTime('read_at');
            $table->primary(['notice_id', 'identity_id']);
        });
        Schema::create('idea_released', function (Blueprint $table) {
            $table->string('reference', 12)->primary();
            $table->string('commit', 40)->nullable();
            $table->string('release', 60)->nullable();
            $table->string('outcome', 16);
            $table->dateTime('applied_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idea_released');
        Schema::dropIfExists('idea_notice_reads');
        Schema::dropIfExists('idea_notices');
        Schema::dropIfExists('idea_rewards');
        Schema::dropIfExists('ideas');
        Schema::dropIfExists('idea_themes');
    }
};
