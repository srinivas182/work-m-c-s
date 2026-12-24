<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\LeadBook;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 129: new leads and new customers show as a small number in the menu until the person opens them. */

beforeEach(function () {
    Cache::flush();
    $this->createShards(1);
    $this->biz = $this->createTenant('glow-salon');
    $this->owner = $this->person();
    $this->member($this->owner, $this->biz);
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->biz, $f);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Thandi', 'owner'));
    $this->count = fn (string $label, string $page = '') => collect($this->actingAs($this->owner)->get($this->app('/glow-salon'.$page))
        ->viewData('page')['props']['navigation'])->firstWhere('label', $label)['count'] ?? null;
});

it('counts new leads and customers until they are opened', function () {
    ($this->in)(function () {
        $c = app(ContactBook::class)->remember('Sipho', '082 555 0101', null, 'booking', 'b1', null, 'Braids');
        app(LeadBook::class)->open($c, 'Wedding hair', 'chat');
    });
    expect(($this->count)('Leads'))->toBe(1)->and(($this->count)('All customers'))->toBe(1);

    expect(($this->count)('Leads', '/leads'))->toBeNull(); // opening Leads clears its number…
    expect(($this->count)('Leads'))->toBeNull()->and(($this->count)('All customers'))->toBe(1); // …and only its own

    $this->travel(1)->minutes();
    ($this->in)(function () {
        $c = app(ContactBook::class)->remember('Lerato', '083 000 0000', null, 'booking', 'b2', null, 'Nails');
        app(LeadBook::class)->open($c, 'Matric dance', 'chat');
    });
    expect(($this->count)('Leads'))->toBe(1)->and(($this->count)('All customers'))->toBe(2);
});
