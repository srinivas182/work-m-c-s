<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 138: answer every lead fast — when the business first answered, whether the visitor got an instant
        // reply (and how), and when the team was reminded that someone is still waiting.
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dateTime('answered_at')->nullable()->after('status');
            $table->string('auto_reply', 16)->nullable()->after('answered_at'); // email | whatsapp | both
            $table->dateTime('nudged_at')->nullable()->after('auto_reply');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn(['answered_at', 'auto_reply', 'nudged_at']);
        });
    }
};
