<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 68: partners. Every earner is a member; what kind (a customer who shares their link, staff, an outside
        // affiliate or influencer, or a partner business), whether they may earn yet (affiliates wait for the owner's
        // approval), their own rate if the owner set one, and their application.
        Schema::table('referral_members', function (Blueprint $table) {
            $table->string('kind', 12)->default('customer');           // customer | staff | affiliate | partner
            $table->string('status', 10)->default('active');           // active | pending | paused
            $table->unsignedInteger('rate_bp')->nullable();           // their own rate on the customers they bring (level 1)
            $table->unsignedInteger('new_customer_cents')->nullable(); // their own reward per new customer
            $table->string('business_name', 120)->nullable();          // a partner business
            $table->json('application')->nullable();                   // about, links, where they promote
            $table->dateTime('approved_at')->nullable();
            $table->index(['tenant_id', 'kind', 'status']);
        });
        // The programme's rates for the customers a partner brings (level 1): per kind of earner and per kind of sale,
        // and a fixed reward for each new customer (on their first purchase).
        Schema::table('referral_programmes', function (Blueprint $table) {
            $table->json('kind_bp')->nullable();                       // {"affiliate": 1000, "staff": 500, …}
            $table->json('source_bp')->nullable();                     // {"booking": 1500, "order": 500, "sale": 500, "regular": 1000}
            $table->unsignedInteger('new_customer_cents')->default(0);
            $table->boolean('applications')->default(true);            // "Earn with us" on the website
        });
        // A fixed reward is paid once per new customer.
        Schema::table('referral_ledger', function (Blueprint $table) {
            $table->string('reason', 12)->default('sale');             // sale | new_customer
        });
    }

    public function down(): void
    {
        Schema::table('referral_ledger', fn (Blueprint $t) => $t->dropColumn('reason'));
        Schema::table('referral_programmes', fn (Blueprint $t) => $t->dropColumn(['kind_bp', 'source_bp', 'new_customer_cents', 'applications']));
        Schema::table('referral_members', function (Blueprint $t) {
            $t->dropIndex(['tenant_id', 'kind', 'status']);
            $t->dropColumn(['kind', 'status', 'rate_bp', 'new_customer_cents', 'business_name', 'application', 'approved_at']);
        });
    }
};
