<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 86: a quote is an invoice the customer accepts first. While `quote` is on it isn't owed (status 'quote'
        // once sent) and can't be paid; accepted, it becomes an invoice with the same number and a pay link.
        Schema::table('money_invoices', function (Blueprint $table) {
            $table->boolean('quote')->default(false);
            $table->dateTime('accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('money_invoices', function (Blueprint $table) {
            $table->dropColumn(['quote', 'accepted_at']);
        });
    }
};
