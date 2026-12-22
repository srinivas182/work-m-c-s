<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 124.2: central list of left carts with a reminder due, so the sweep needn't visit every shard (like shop_holds).
        Schema::create('shop_cart_reminders', function (Blueprint $table) {
            $table->ulid('cart_id')->primary();
            $table->ulid('tenant_id')->index();
            $table->dateTime('due_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_cart_reminders');
    }
};
