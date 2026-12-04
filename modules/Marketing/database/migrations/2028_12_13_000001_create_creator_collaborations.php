<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 77: paid collaborations between a business and a creator — a brief and a fixed price, paid to WURK up front,
 * delivered as links to the posts, approved by the business, then paid out to the creator less WURK's fee.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creator_collaborations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('influencer_id')->index();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('business_name', 190);
            $table->string('title', 120);
            $table->string('deliverables', 600);                 // what to make, in the business's words
            $table->string('brief', 2000);
            $table->date('due_on');
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('counter_cents')->nullable();  // the creator's price, if they suggested another
            $table->string('counter_note', 300)->nullable();
            $table->unsignedSmallInteger('fee_bp');               // WURK's fee when it was agreed
            // proposed | countered | accepted | funded | delivered | approved | paid_out | declined | cancelled | disputed | refunded
            $table->string('status', 12)->default('proposed');
            $table->string('reference', 60)->nullable()->unique(); // the business's payment
            $table->string('provider', 30)->nullable();
            $table->json('delivery')->nullable();                   // [{url}] the posts
            $table->string('delivery_note', 600)->nullable();
            $table->string('changes_asked', 600)->nullable();       // once: what the business asked to change
            $table->string('problem', 600)->nullable();             // a dispute: what the business says went wrong
            $table->string('payout_reference', 120)->nullable();    // HQ's bank reference when paid out
            $table->datetime('funded_at')->nullable();
            $table->datetime('delivered_at')->nullable();
            $table->datetime('approved_at')->nullable();
            $table->datetime('paid_out_at')->nullable();
            $table->datetimes();
            $table->index(['influencer_id', 'status']);
            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'delivered_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creator_collaborations');
    }
};
