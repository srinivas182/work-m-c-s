<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 85: the morning brief and end-of-day check — on or off (on by default), each push sent once a day.
        Schema::table('growth_coach_settings', function (Blueprint $table) {
            $table->boolean('brief')->default(true);
        });
        Schema::create('growth_brief_sends', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('kind', 10); // morning | evening | weekly
            $table->date('sent_on'); // in the business's time
            $table->dateTime('created_at')->nullable();
            $table->unique(['tenant_id', 'kind', 'sent_on']);
        });
        // The first week's quick wins the owner ticked themselves (the rest are judged from the business's real state).
        Schema::create('growth_quick_wins', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->index();
            $table->string('key', 40);
            $table->ulid('done_by')->nullable();
            $table->datetimes();
            $table->unique(['tenant_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('growth_quick_wins');
        Schema::dropIfExists('growth_brief_sends');
        Schema::table('growth_coach_settings', function (Blueprint $table) {
            $table->dropColumn('brief');
        });
    }
};
