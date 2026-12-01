<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 30b: a paused business pays the pause price from `paused_from` until `paused_until`; a closed
        // business's owner is warned once before its data is removed.
        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            $table->dateTime('paused_from')->nullable()->after('trial_reminded_at');
            $table->dateTime('paused_until')->nullable()->after('paused_from');
            $table->dateTime('closure_warned_at')->nullable()->after('paused_until');
        });

        // Sprint 30b: one module added to a package, at the price on the day it was added (kept like a package's).
        Schema::create('subscription_addons', function (Blueprint $table) {
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('module_key', 60);
            $table->unsignedInteger('monthly_cents'); // excl. VAT
            $table->dateTime('added_at');
            $table->dateTime('ends_at')->nullable(); // removed: kept until the end of the paid period
            $table->ulid('added_by')->nullable();
            $table->datetimes();

            $table->primary(['tenant_id', 'module_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_addons');
        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['paused_from', 'paused_until', 'closure_warned_at']);
        });
    }
};
