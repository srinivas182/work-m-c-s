<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 66: the owner is told once at each step after a free trial: its last day, the website going to its
        // holding page, and the business closing. Each notice is sent once per trial (its end date).
        Schema::create('billing_trial_notices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('kind', 20); // last_day | held | closed
            $table->dateTime('trial_ends_at');
            $table->dateTime('sent_at');
            $table->unique(['tenant_id', 'kind', 'trial_ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_trial_notices');
    }
};
