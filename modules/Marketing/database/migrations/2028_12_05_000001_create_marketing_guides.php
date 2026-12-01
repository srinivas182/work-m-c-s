<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 32: guides for owners on WURK's own site, written by WURK AI as drafts and published by WURK's staff
        // (or automatically, once Admin switches that on). The body is plain text in a tiny format (## headings,
        // blank-line paragraphs, "- " lists): never HTML, so a draft can't carry markup onto the site.
        Schema::create('marketing_guides', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('slug', 120)->unique();
            $table->string('title', 120);
            $table->string('description', 170);
            $table->string('industry', 60)->nullable(); // an industry page's slug, or null for every business
            $table->string('topic', 200);
            $table->text('body');
            $table->json('faq')->nullable(); // [{q, a}]
            $table->string('status', 12)->default('draft'); // draft | published | rejected
            $table->string('source', 8)->default('ai'); // ai | staff
            $table->ulid('reviewed_by')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->datetimes();
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_guides');
    }
};
