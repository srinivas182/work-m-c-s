<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 90: a payment recorded by hand is cash at an office or a bank transfer (EFT) into WURK's account. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_payments', function (Blueprint $table): void {
            $table->string('method', 8)->default('cash')->after('tenant_id');
        });
        Schema::table('billing_accounts', function (Blueprint $table): void {
            $table->dateTime('eft_sent_at')->nullable(); // the owner says they've paid WURK by EFT
            $table->unsignedBigInteger('eft_sent_cents')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cash_payments', fn (Blueprint $table) => $table->dropColumn('method'));
        Schema::table('billing_accounts', fn (Blueprint $table) => $table->dropColumn(['eft_sent_at', 'eft_sent_cents']));
    }
};
