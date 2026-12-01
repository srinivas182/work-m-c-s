<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 30: when the owner asked to close (the end of the trial or the paid period), and when the "your first
        // payment is in 3 days" reminder went out.
        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            $table->dateTime('cancel_at')->nullable()->after('pending_period')->index();
            $table->dateTime('trial_reminded_at')->nullable()->after('cancel_at');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            $table->dropIndex(['cancel_at']);
            $table->dropColumn(['cancel_at', 'trial_reminded_at']);
        });
    }
};
