<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 32: a business's posts are pages of kind "post", dated when first published (for "Latest posts").
        Schema::table('pages', function (Blueprint $table) {
            $table->string('kind', 8)->default('page')->after('is_home'); // page | post
            $table->dateTime('posted_at')->nullable()->after('kind');
            $table->index(['tenant_id', 'kind', 'posted_at']);
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'kind', 'posted_at']);
            $table->dropColumn(['kind', 'posted_at']);
        });
    }
};
