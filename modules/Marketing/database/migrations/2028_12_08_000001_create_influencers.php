<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sprint 69: the influencer directory, run by WURK HQ. HQ creates each influencer's account; the influencer
        // completes their profile; HQ approves it; it shows on the website only while the directory is switched on.
        Schema::create('influencer_plans', function (Blueprint $table) {
            $table->string('key', 30)->primary();
            $table->string('name', 60);
            $table->unsignedInteger('monthly_cents');       // incl. VAT, as shown to influencers
            $table->unsignedSmallInteger('businesses');      // how many businesses at once; 0 = unlimited
            $table->unsignedSmallInteger('samples')->default(3); // samples of work on the profile; 0 = unlimited
            $table->boolean('verified')->default(false);     // the "Verified by WURK" badge
            $table->boolean('featured')->default(false);     // shown first in their area
            $table->boolean('can_apply')->default(false);    // may ask businesses to work with them
            $table->boolean('team')->default(false);         // an agency managing several influencers
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->timestamps();
        });
        Schema::create('influencers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('slug', 80)->unique();
            $table->ulid('identity_id')->nullable()->index();   // linked when they first sign in with this phone or email
            $table->string('name', 120);
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('photo', 500)->nullable();
            $table->string('bio', 600)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('suburb', 80)->nullable();
            $table->json('niches')->nullable();                 // beauty, food, fitness, kids, events, …
            $table->json('platforms')->nullable();              // [{platform, handle, url, followers}]
            $table->json('languages')->nullable();
            $table->string('rates', 200)->nullable();           // "From R500 a post" — their own words
            $table->json('samples')->nullable();                // [{url, caption}]
            $table->text('payout')->nullable();                 // encrypted bank details
            $table->string('plan', 30)->default('free');
            $table->dateTime('plan_until')->nullable();         // paid plans: until when (renewed by HQ when paid)
            $table->string('plan_requested', 30)->nullable();   // an upgrade the influencer asked for (EFT: HQ switches it on when paid)
            $table->dateTime('plan_reminded_for')->nullable();  // the plan end date we last sent "renew" for
            $table->string('status', 10)->default('draft');     // draft | live | paused
            $table->boolean('verified')->default(false);         // HQ checked their followers
            $table->boolean('sample')->default(false);           // a sample profile for a new server
            $table->dateTime('approved_at')->nullable();
            $table->ulid('created_by')->nullable();
            $table->timestamps();
            $table->index(['status', 'city']);
        });
        Schema::create('influencer_requests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('influencer_id')->index();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('business_name', 190);
            $table->string('message', 1000);
            $table->unsignedInteger('rate_bp')->nullable();
            $table->unsignedInteger('new_customer_cents')->nullable();
            $table->string('status', 10)->default('sent');      // sent | accepted | declined | withdrawn | ended
            $table->string('member_code', 12)->nullable();      // their partner code at the business, once accepted
            $table->dateTime('answered_at')->nullable();
            $table->timestamps();
            $table->index(['influencer_id', 'status']);
            $table->index(['tenant_id', 'status']);
        });
        // Paying for a plan by card (or any method WURK has switched on), the same checkout businesses use.
        Schema::create('influencer_payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('influencer_id')->index();
            $table->string('reference', 60)->unique();
            $table->string('plan', 30);
            $table->unsignedTinyInteger('months');
            $table->unsignedInteger('amount_cents');
            $table->string('provider', 30);
            $table->string('status', 10)->default('pending');    // pending | paid | failed
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('plan_until')->nullable();          // what this payment paid up to
            $table->timestamps();
        });
        // A business suggests someone who isn't listed yet; HQ decides.
        Schema::create('influencer_nominations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('contact', 190);
            $table->string('links', 600)->nullable();
            $table->string('note', 600)->nullable();
            $table->string('status', 10)->default('new');       // new | added | declined
            $table->timestamps();
        });
        $now = now();
        DB::table('influencer_plans')->insert([
            ['key' => 'free', 'name' => 'Free', 'monthly_cents' => 0, 'businesses' => 2, 'samples' => 3, 'verified' => false, 'featured' => false, 'can_apply' => false, 'team' => false, 'active' => true, 'display_order' => 10, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'creator', 'name' => 'Creator', 'monthly_cents' => 9900, 'businesses' => 5, 'samples' => 12, 'verified' => true, 'featured' => false, 'can_apply' => true, 'team' => false, 'active' => true, 'display_order' => 20, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'pro', 'name' => 'Pro', 'monthly_cents' => 24900, 'businesses' => 10, 'samples' => 30, 'verified' => true, 'featured' => true, 'can_apply' => true, 'team' => false, 'active' => true, 'display_order' => 30, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'agency', 'name' => 'Agency', 'monthly_cents' => 49900, 'businesses' => 0, 'samples' => 0, 'verified' => true, 'featured' => true, 'can_apply' => true, 'team' => true, 'active' => true, 'display_order' => 40, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        foreach (['influencer_nominations', 'influencer_payments', 'influencer_requests', 'influencers', 'influencer_plans'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
