<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Experience\Http\Controllers\ExperienceController;
use Wurk\Experience\Models\UxSignal;
use Wurk\Experience\Models\UxSurvey;
use Wurk\Experience\Models\UxTaskEvent;
use Wurk\Experience\Models\UxTaskTest;
use Wurk\Experience\Support\Signals;
use Wurk\Experience\Support\Tasks;
use Wurk\Experience\Support\UxHealth;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 127 — measuring how easy WURK is: "Was that easy?" after a key task (with the time it took), signals from real
 * visits, the SUS survey once per person after 14 days, timed task tests, and HQ's UX health page.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    Cache::flush();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    $pkg = app(PackageCatalog::class)->create([
        'key' => 'salon', 'name' => 'Salon', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 3,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['money', 'crm', 'reports'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $pkg->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    app(TenantContext::class)->run($this->glow, fn () => app(Team::class)->add($this->owner->id, 'Zodwa', 'owner'));
    $this->base = $this->app('/glow-salon');
    $this->today = now('Africa/Johannesburg')->toDateString();
});

it('notes a key task when it saves, asks "Was that easy?" once on the next page, and keeps the time and the answer', function () {
    $this->actingAs($this->owner)->post($this->base.'/money/expenses', ['amount' => 350, 'category' => 'rent', 'spent_on' => $this->today])->assertSessionHasNoErrors();
    $event = UxTaskEvent::query()->sole();
    expect($event->task)->toBe('expense')->and($event->tenant_id)->toBe($this->glow->id)
        ->and($event->who)->toBe(Tasks::who($this->owner->id))->and($event->who)->not->toContain($this->owner->id);
    expect(DB::table('ux_firsts')->where('tenant_id', $this->glow->id)->where('task', 'expense')->exists())->toBeTrue();

    $this->actingAs($this->owner)->get($this->base.'/money/expenses')->assertInertia(fn (Assert $p) => $p
        ->where('ux.task.id', $event->id)->where('ux.task.label', 'Add an expense')->where('ux.task.ask', true));

    // The time comes first (as soon as the page shows), then the answer and, for a hard one, why.
    $this->actingAs($this->owner)->postJson($this->base.'/ux/rate', ['id' => $event->id, 'seconds' => 41])->assertNoContent();
    $this->actingAs($this->owner)->postJson($this->base.'/ux/rate', ['id' => $event->id, 'score' => 2, 'comment' => 'Couldn’t find the category'])->assertNoContent();
    $event->refresh();
    expect($event->seconds)->toBe(41)->and($event->score)->toBe(2)->and($event->comment)->toBe('Couldn’t find the category');

    // A second expense the same week: noted, but not asked again.
    $this->actingAs($this->owner)->post($this->base.'/money/expenses', ['amount' => 80, 'category' => 'stock', 'spent_on' => $this->today]);
    $this->actingAs($this->owner)->get($this->base.'/money/expenses')->assertInertia(fn (Assert $p) => $p->where('ux.task.ask', false));
    expect(UxTaskEvent::query()->count())->toBe(2);
});

it('does not count a save that came back with problems, and nobody can answer for someone else', function () {
    $this->actingAs($this->owner)->post($this->base.'/money/expenses', ['amount' => '', 'category' => 'rent', 'spent_on' => $this->today])->assertSessionHasErrors('amount');
    expect(UxTaskEvent::query()->count())->toBe(0);

    $event = UxTaskEvent::query()->create(['tenant_id' => $this->glow->id, 'task' => 'sale', 'who' => 'someone-else', 'created_at' => now()]);
    $this->actingAs($this->owner)->postJson($this->base.'/ux/rate', ['id' => $event->id, 'score' => 1])->assertNoContent();
    expect($event->refresh()->score)->toBeNull();
});

it('keeps speed and save signals with the business handle and ids taken out', function () {
    $this->actingAs($this->owner)->postJson($this->base.'/ux/signals', ['signals' => [
        ['kind' => 'load', 'page' => '/contacts/01JABCDEFGHJKMNPQRSTVWXYZ0', 'value' => 1830.4, 'device' => 'phone'],
        ['kind' => 'save_bad', 'page' => '/money/invoices/12', 'device' => 'desktop'],
    ]])->assertNoContent();
    expect(UxSignal::query()->orderBy('id')->pluck('page')->all())->toBe(['/contacts/:id', '/money/invoices/:n'])
        ->and(UxSignal::query()->first()->tenant_id)->toBe($this->glow->id);

    $this->actingAs($this->owner)->postJson($this->base.'/ux/signals', ['signals' => [['kind' => 'nonsense', 'page' => '/x', 'device' => 'phone']]])->assertStatus(422);
    expect(Signals::page('https://x.test/a/01JABCDEFGHJKMNPQRSTVWXYZ0/b?q=1'))->toBe('/a/:id/b');
});

it('offers the SUS survey only after the first 14 days, scores it the standard way, and never asks again', function () {
    $this->actingAs($this->owner)->get($this->base.'/money/expenses')->assertInertia(fn (Assert $p) => $p->where('ux.sus', false));

    DB::table('tenants')->where('id', $this->glow->id)->update(['created_at' => now()->subDays(20)]);
    Cache::flush();
    $this->actingAs($this->owner)->get($this->base.'/money/expenses')->assertInertia(fn (Assert $p) => $p->where('ux.sus', true));

    // All positive statements "strongly agree", all negative "strongly disagree": 100.
    $this->actingAs($this->owner)->postJson($this->base.'/ux/survey', ['answers' => [5, 1, 5, 1, 5, 1, 5, 1, 5, 1]])->assertNoContent();
    $survey = UxSurvey::query()->sole();
    expect($survey->score)->toBe(100)->and($survey->role)->toBe('owner');
    expect(ExperienceController::sus([3, 3, 3, 3, 3, 3, 3, 3, 3, 3]))->toBe(50);

    $this->actingAs($this->owner)->get($this->base.'/money/expenses')->assertInertia(fn (Assert $p) => $p->where('ux.sus', false));
});

it('shows HQ each KPI against its target — and says when there is not enough data instead of guessing', function () {
    $staff = $this->staffWithRole('super-admin');
    $this->actingAs($staff)->get($this->admin('/ux-health'))->assertInertia(fn (Assert $p) => $p
        ->component('Experience::Admin/UxHealth')
        ->where('kpis.0.key', 'ease')->where('kpis.0.status', 'none')->where('kpis.0.value', null)
        ->has('kit.owner.tasks', 20));

    foreach ([5, 5, 4, 5, 4, 5] as $i => $s) {
        UxTaskEvent::query()->create(['tenant_id' => $this->glow->id, 'task' => 'sale', 'who' => "w$i", 'seconds' => 20 + $i, 'score' => $s, 'rated_at' => now(), 'created_at' => now()]);
    }
    foreach ([900, 1200, 1500, 1800, 2000, 2400, 3100, 6000] as $v) {
        UxSignal::query()->create(['tenant_id' => $this->glow->id, 'surface' => 'business', 'kind' => 'load', 'page' => '/today', 'value' => $v, 'device' => 'phone', 'created_at' => now()]);
    }
    $summary = app(UxHealth::class)->summary();
    $kpi = collect($summary['kpis'])->keyBy('key');
    expect($kpi['ease']['value'])->toBe('4.67 / 5')->and($kpi['ease']['status'])->toBe('good')
        ->and($kpi['time']['value'])->toBe('100%')
        ->and($kpi['load']['value'])->toBe('2.4 s')->and($kpi['load']['status'])->toBe('good');
    expect($summary['tasks'][0]['key'])->toBe('sale'); // the only task with answers comes first

    // A timed test typed in from the recording sheet.
    $this->actingAs($staff)->post($this->admin('/ux-health/tests'), ['role' => 'owner', 'task' => 'invoice', 'minutes' => 1, 'seconds' => 30, 'success' => true, 'helped' => true, 'tester' => 'Tester 1'])
        ->assertSessionHas('status', 'Test result saved.');
    expect(UxTaskTest::query()->sole()->seconds)->toBe(90);
    $this->actingAs($staff)->post($this->admin('/ux-health/tests'), ['role' => 'owner', 'task' => 'not-a-task', 'minutes' => 1, 'seconds' => 0, 'success' => true])->assertStatus(422);
});

it('keeps UX health to staff who may see it', function () {
    $this->actingAs($this->staffWithRole('support', 'help@wurk.co.za'))->get($this->admin('/ux-health'))->assertForbidden();
});

it('waits for a full week before saying how many businesses were active', function () {
    DB::table('tenants')->update(['status' => 'active']);
    DB::table('ux_active_days')->insert(['tenant_id' => $this->glow->id, 'day' => now()->toDateString(), 'module' => 'money']);
    expect(collect(app(UxHealth::class)->summary()['kpis'])->keyBy('key')['weekly']['status'])->toBe('none');

    DB::table('ux_active_days')->insert(['tenant_id' => $this->glow->id, 'day' => now()->subDays(8)->toDateString(), 'module' => 'money']);
    $weekly = collect(app(UxHealth::class)->summary()['kpis'])->keyBy('key')['weekly'];
    expect($weekly['value'])->toBe('100%')->and($weekly['status'])->toBe('good');
});
