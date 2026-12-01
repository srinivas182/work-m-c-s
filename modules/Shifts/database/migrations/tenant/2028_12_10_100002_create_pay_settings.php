<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 37: what each person is paid (a monthly salary or by the hour), the PAYE the owner deducts (from SARS's
        // tables), and whether UIF applies — for monthly payslips with commission and tips (26.4) added.
        Schema::create('pay_settings', function (Blueprint $table) {
            $table->ulid('tenant_id');
            $table->ulid('member_id');
            $table->string('kind', 8)->default('monthly'); // monthly | hourly
            $table->unsignedInteger('amount_cents')->default(0); // a month, or an hour
            $table->unsignedInteger('paye_cents')->default(0);
            $table->boolean('uif')->default(true);
            $table->date('started_on')->nullable();
            $table->datetimes();
            $table->primary(['tenant_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pay_settings');
    }
};
