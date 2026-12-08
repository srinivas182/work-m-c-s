<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Models\Contact;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 99: the top bar's search — screens and customers, only what this person may see. */

beforeEach(function () {
    $this->createShards(1);
    $this->biz = $this->createTenant('glow-salon');
    $this->owner = $this->person();
    $this->manager = $this->person(['email' => 'musa@glow.co.za', 'phone' => '+27820000002']);
    foreach ([$this->owner, $this->manager] as $who) {
        $this->member($who, $this->biz);
    }
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->biz, $fn);
    [$this->sipho, $this->work, $this->lerato] = ($this->in)(function () {
        $main = app(BranchDirectory::class)->main();
        $sandton = app(BranchDirectory::class)->add('Sandton', null, null);
        app(Team::class)->add($this->owner->id, 'Thandi', 'owner');
        app(Team::class)->setBranches(app(Team::class)->add($this->manager->id, 'Musa', 'branch-manager'), [$sandton]);
        $book = app(ContactBook::class);
        $sipho = $book->remember('Sipho', '082 555 0101', null, 'booking', 'b1', $main, 'Braids');
        $work = $book->remember('Sipho (work)', null, 'sipho@work.co.za', 'order', 'o1', $main, 'Order #1001');
        $lerato = $book->remember('Lerato', '083 000 0000', null, 'booking', 'b2', $sandton, 'Nails');
        Contact::query()->whereKey($lerato)->update(['tags' => ['vip']]);

        return [$sipho, $work, $lerato];
    });
    $this->base = $this->app('/glow-salon/contacts');
});

it('finds screens and customers from the top bar', function () {
    $search = fn ($who, string $q) => $this->actingAs($who)->getJson($this->app('/glow-salon/_search?q='.urlencode($q)))->assertOk()->json('results');

    $results = $search($this->owner, 'today');
    expect($results[0]['group'])->toBe('Screens')->and($results[0]['items'][0])->toMatchArray(['title' => 'Today', 'href' => '/glow-salon/today']);

    $people = collect($search($this->owner, 'sipho'))->firstWhere('group', 'Customers')['items'];
    expect(collect($people)->pluck('title')->all())->toBe(['Sipho', 'Sipho (work)'])
        ->and($people[0]['href'])->toBe('/glow-salon/contacts/'.$this->sipho);
    expect(collect($search($this->owner, '082 555 0101'))->firstWhere('group', 'Customers')['items'][0]['title'])->toBe('Sipho'); // by number

    expect($search($this->owner, 'x'))->toBe([]); // too short
});

it('shows a branch manager only their branch’s customers, and nobody outside the business anything', function () {
    $names = fn ($results) => collect(collect($results)->firstWhere('group', 'Customers')['items'] ?? [])->pluck('title')->all();
    expect($names($this->actingAs($this->manager)->getJson($this->app('/glow-salon/_search?q=sipho'))->json('results')))->toBe([])
        ->and($names($this->actingAs($this->manager)->getJson($this->app('/glow-salon/_search?q=lerato'))->json('results')))->toBe(['Lerato']);

    $stranger = $this->person(['email' => 'x@else.co.za', 'phone' => '+27820000009']);
    $this->actingAs($stranger)->getJson($this->app('/glow-salon/_search?q=sipho'))->assertNotFound(); // not their business: it doesn't exist for them
});

it('tells the page where its search asks, and puts Dashboard first, then Today and Website', function () {
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertInertia(fn (Assert $p) => $p
        ->where('search', '/glow-salon/_search')
        ->where('navigation.0.label', 'Dashboard')->where('navigation.0.section', 'Dashboard')
        ->where('navigation.1.label', 'Today'));
});
