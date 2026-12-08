<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 104: when the customer was reminded about an unanswered quote, and when declined work was followed up. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_jobs', function (Blueprint $table) {
            $table->dateTime('quote_reminded_at')->nullable();
            $table->dateTime('followed_up_at')->nullable();
            $table->dateTime('ready_at')->nullable(); // when it reached "ready" (on-time rate)
        });
    }

    public function down(): void
    {
        Schema::table('work_jobs', function (Blueprint $table) {
            $table->dropColumn(['quote_reminded_at', 'followed_up_at', 'ready_at']);
        });
    }
};
