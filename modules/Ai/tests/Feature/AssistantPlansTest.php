<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Models\AssistantAction;
use Wurk\Ai\Models\HouseRule;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\HouseRules;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 84: WURK asks the questions (answers to tap), does bigger jobs as one-approval plans, and keeps to house rules. */

beforeEach(function () {
    Queue::fake();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $package = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'ai-assistant']], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person(['phone' => '+27831000000', 'email' => 'owner@glow.co.za']);
    $this->staff = $this->person(['phone' => '+27831000001', 'email' => 'sam@glow.co.za']);
    $this->member($this->owner, $this->glow);
    $this->member($this->staff, $this->glow);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Thandi', 'owner'));
    ($this->in)(fn () => app(Team::class)->add($this->staff->id, 'Sam', 'staff'));
    $this->replies = [];
    $this->systems = [];
    $ai = Mockery::mock(Ai::class);
    $ai->shouldReceive('run')->andReturnUsing(function (string $task, string $system) {
        $this->systems[] = $system;

        return (string) array_shift($this->replies);
    });
    app()->instance(Ai::class, $ai);
    $this->base = $this->app('/glow-salon/_assistant');
});

function planReply(array $reply): string
{
    return (string) json_encode(['answer' => '', 'articles' => [], 'tool' => null, 'plan' => null, 'choices' => [], 'unanswered' => false, ...$reply]);
}

it('asks one question at a time, with answers to tap', function () {
    $this->replies = [planReply(['answer' => 'Which service is the special for?', 'choices' => ['Braids', 'Nails', 'All services', 'Braids', str_repeat('x', 60)]])];
    $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'Let’s do a December special'])->assertOk()
        ->assertJsonPath('answer', 'Which service is the special for?')
        ->assertJsonPath('choices', ['Braids', 'Nails', 'All services', str_repeat('x', 40)]);
    expect($this->systems[0])->toContain('ask ONE short question')->toContain('"plan"');
});

it('does a bigger job as one plan: every step shown, approved once, all or nothing, undone together', function () {
    $this->replies = [planReply(['answer' => 'Here’s the plan.', 'plan' => [
        ['name' => 'remember_rule', 'params' => ['rule' => 'Specials never on Saturdays']],
        ['name' => 'remember_rule', 'params' => ['rule' => 'Always sign off with Hi lovely']],
    ]])];
    $r = $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'Remember two things'])->assertOk()
        ->assertJsonPath('action.summary', 'A plan in 2 steps')
        ->assertJsonPath('action.changes.0', '1. Remember a house rule: From now on: “Specials never on Saturdays”; Every WURK AI working for you keeps to it — you can remove it any time.');
    $id = (string) $r->json('action.id');
    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$id.'/confirm')->assertOk()->assertJsonPath('message', 'Done — all 2 steps.');
    expect(($this->in)(fn () => HouseRule::query()->pluck('rule')->all()))->toBe(['Specials never on Saturdays', 'Always sign off with Hi lovely']);

    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$id.'/undo')->assertOk();
    expect(($this->in)(fn () => HouseRule::query()->count()))->toBe(0);

    // A step that can't be done: the ones before it are undone, nothing changes.
    ($this->in)(function () {
        foreach (range(1, 19) as $i) {
            HouseRule::query()->create(['rule' => 'Rule '.$i]);
        }
    });
    $this->replies = [planReply(['plan' => [
        ['name' => 'remember_rule', 'params' => ['rule' => 'The twentieth rule']],
        ['name' => 'remember_rule', 'params' => ['rule' => 'One too many']],
    ]])];
    $id = (string) $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'Remember two more'])->json('action.id');
    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$id.'/confirm')->assertStatus(422)
        ->assertJsonPath('message', 'Step 2 couldn’t be done: You have 20 house rules already. Remove one you no longer need first. Nothing was changed.');
    expect(($this->in)(fn () => HouseRule::query()->count()))->toBe(19);
});

it('won’t put a step in a plan that the person may not do', function () {
    $this->replies = [planReply(['plan' => [
        ['name' => 'remember_rule', 'params' => ['rule' => 'Never on Saturdays']],
        ['name' => 'remember_rule', 'params' => ['rule' => 'Hi lovely']],
    ]])];
    $this->actingAs($this->staff)->postJson($this->base.'/ask', ['question' => 'Remember these'])->assertOk()->assertJsonPath('action', null);
    expect(($this->in)(fn () => AssistantAction::query()->count()))->toBe(0);
});

it('keeps house rules: set by saying or typing, seen by all, changed only by those who may — and every WURK AI reads them', function () {
    $this->actingAs($this->owner)->postJson($this->base.'/rules', ['rule' => 'We never discount on Saturdays'])->assertOk()->assertJsonPath('rules.0.rule', 'We never discount on Saturdays');
    $this->actingAs($this->staff)->getJson($this->base.'/rules')->assertOk()->assertJsonPath('can_change', false)->assertJsonCount(1, 'rules');
    $this->actingAs($this->staff)->postJson($this->base.'/rules', ['rule' => 'Free coffee for all'])->assertForbidden();
    $id = ($this->in)(fn () => (string) HouseRule::query()->value('id'));
    $this->actingAs($this->staff)->deleteJson($this->base.'/rules/'.$id)->assertForbidden();

    expect(($this->in)(fn () => app(HouseRules::class)->forPrompt()))->toContain('- We never discount on Saturdays');
    $this->replies = [planReply(['answer' => 'Sure.'])];
    $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'What can you do?'])->assertOk();
    expect(end($this->systems))->toContain('HOUSE RULES')->toContain('We never discount on Saturdays');

    $this->actingAs($this->owner)->deleteJson($this->base.'/rules/'.$id)->assertOk()->assertJsonCount(0, 'rules');
});
