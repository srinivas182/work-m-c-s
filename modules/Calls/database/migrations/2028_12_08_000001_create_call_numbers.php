<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 35: WURK's phone numbers (from the voice provider) and the business each one answers for.
        Schema::create('call_numbers', function (Blueprint $table) {
            $table->string('number', 20)->primary(); // +27…
            $table->foreignUlid('tenant_id')->nullable()->unique()->constrained('tenants')->nullOnDelete();
            $table->string('provider', 20)->default('africastalking');
            $table->dateTime('assigned_at')->nullable();
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_numbers');
    }
};
