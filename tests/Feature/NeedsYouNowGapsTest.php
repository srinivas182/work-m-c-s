<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\LeadBook;
use Wurk\Crm\Models\Lead;
use Wurk\Jobs\Models\Job;
use Wurk\Jobs\Support\Jobs;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\NeedsYouNow;
use Wurk\Reviews\Models\Review;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 142: one place for what's waiting on the owner — now also reviews to answer, leads to follow up and job quotes. */

beforeEach(function () {
    Queue::fake();
    $this->createShards(1);
    $this->biz = $this->createTenant('fix-it', name: 'Fix It Motors');
    $package = app(PackageCatalog::class)->create(['key' => 'grow', 'name' => 'Grow', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 69900, 'yearly_price_cents' => 699000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null,
        'modules' => ['website', 'crm', 'reviews', 'jobs', 'money']], null);
    app(Catalog::class)->subscribe($this->biz->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->biz);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->biz, $fn);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
});

it('lists reviews to answer (unhappy first), leads due for a follow-up, quotes to send and jobs due today', function () {
    ($this->in)(function () {
        Review::query()->create(['name' => 'Thandi M.', 'title' => 'Service', 'rating' => 5, 'comment' => 'Great', 'created_at' => now()->subDays(2)]);
        Review::query()->create(['name' => 'Pieter V.', 'title' => 'Brakes', 'rating' => 2, 'comment' => 'Took too long', 'created_at' => now()->subDays(5)]);
        Review::query()->create(['name' => 'Old', 'title' => 'x', 'rating' => 4, 'created_at' => now()->subDays(40)]);
        Review::query()->create(['name' => 'Answered', 'title' => 'x', 'rating' => 5, 'reply' => 'Thanks', 'replied_at' => now(), 'created_at' => now()->subDay()]);

        $contact = app(ContactBook::class)->remember('Sipho Ndlovu', '+27825550101', null, 'manual', 'test-1', null, 'Fleet service');
        $lead = app(LeadBook::class)->open($contact, 'Fleet service for 4 bakkies', 'manual');
        Lead::query()->whereKey($lead)->update(['follow_up_at' => now()->subHour()]);

        $jobs = app(Jobs::class);
        $old = $jobs->create(['customer_name' => 'Lerato', 'customer_phone' => '0825550102', 'subject' => 'Clutch slipping', 'problem' => 'Slips in 3rd'], null);
        Job::query()->whereKey($old->id)->update(['created_at' => now()->subDays(2)]);
        $jobs->create(['customer_name' => 'New today', 'customer_phone' => '0825550103', 'subject' => 'Service', 'problem' => ''], null);
        $jobs->create(['customer_name' => 'Ayanda', 'customer_phone' => '0825550104', 'subject' => 'Major service', 'problem' => '', 'ready_by' => now()->setTime(16, 0)], null);
    });

    $this->actingAs($this->owner);
    $items = collect(($this->in)(fn () => app(NeedsYouNow::class)->all()));
    $reviews = $items->where('kind', 'Review to answer')->values();
    expect($reviews)->toHaveCount(2)->and($reviews[0]['title'])->toBe('Pieter V. gave you 2★')
        ->and($reviews[0]['detail'])->toContain('make it right')
        ->and($items->firstWhere('kind', 'Follow up')['title'] ?? null)->toBe('Sipho Ndlovu')
        ->and($items->where('kind', 'Quote to send')->pluck('title')->all())->toBe(['Lerato'])
        ->and($items->firstWhere('kind', 'Due today')['title'] ?? null)->toBe('Ayanda')
        ->and($items->firstWhere('kind', 'Due today')['detail'] ?? '')->toContain('16:00');
});
