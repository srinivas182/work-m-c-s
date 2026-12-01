<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 37: VAT on expenses, the business's tax and registration details, and its deadlines (reminded, done). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('money_expenses', function (Blueprint $table) {
            $table->unsignedInteger('vat_cents')->nullable()->after('amount_cents');
        });
        Schema::create('money_tax_profiles', function (Blueprint $table) {
            $table->ulid('tenant_id')->primary();
            $table->boolean('vat_registered')->default(false);
            $table->string('vat_cycle', 8)->default('even'); // even (Jan–Feb… ends in even months) | odd | monthly
            $table->boolean('employees')->default(false);
            $table->boolean('turnover_tax')->default(false);
            $table->boolean('company')->default(false); // a (Pty) Ltd or close corporation registered with CIPC
            $table->date('registered_on')->nullable(); // CIPC registration date
            $table->date('bbbee_signed_on')->nullable(); // last B-BBEE affidavit
            $table->boolean('popia_registered')->default(false); // information officer registered
            $table->datetimes();
        });
        Schema::create('money_deadlines', function (Blueprint $table) {
            $table->ulid('tenant_id');
            $table->string('key', 40);
            $table->date('due_on');
            $table->ulid('done_by')->nullable();
            $table->dateTime('done_at')->nullable();
            $table->dateTime('reminded_at')->nullable();
            $table->primary(['tenant_id', 'key', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('money_deadlines');
        Schema::dropIfExists('money_tax_profiles');
        Schema::table('money_expenses', fn (Blueprint $table) => $table->dropColumn('vat_cents'));
    }
};
