<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ArticleSamples;
use Tests\Support\InteractsWithIdentity;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Marketing\Models\Guide;
use Wurk\Marketing\Support\Guides;
use Wurk\Platform\Contracts\SearchPings;

uses(InteractsWithIdentity::class);

/* Sprint 32: guides on WURK's site — drafts by WURK AI, checked and published by WURK's staff, or by themselves once trusted. */

beforeEach(function () {
    $this->asked = [];
    $ai = Mockery::mock(Ai::class);
    $ai->shouldReceive('run')->andReturnUsing(function (string $task, string $system, string $prompt) {
        $this->asked[] = [$task, $prompt];
        preg_match('/Topic: (.+)/', $prompt, $m);

        return ArticleSamples::json(mb_substr($m[1] ?? 'A guide', 0, 60));
    });
    app()->instance(Ai::class, $ai);
    $this->pinged = [];
    app()->instance(SearchPings::class, new class($this) implements SearchPings
    {
        public function __construct(private object $test) {}

        public function changed(array $urls): void
        {
            $this->test->pinged = [...$this->test->pinged, ...$urls];
        }

        public function key(): ?string
        {
            return null;
        }
    });
});

it('writes the day’s drafts from the plan, never the same topic twice, and waits for staff', function () {
    app(Guides::class)->saveSettings(['daily' => 2, 'auto_publish' => false], null);
    $this->artisan('marketing:write-guides')->assertSuccessful();
    $this->artisan('marketing:write-guides')->assertSuccessful();

    $guides = Guide::query()->orderBy('created_at')->get();
    expect($guides)->toHaveCount(4)->and($guides->pluck('status')->unique()->all())->toBe(['draft'])
        ->and($guides->pluck('topic')->unique())->toHaveCount(4)
        ->and($this->asked[0][0])->toBe('content')->and($this->pinged)->toBe([]);
    $this->get('https://'.config('wurk.domains.root').'/guides/'.$guides[0]->slug)->assertNotFound();
});

it('publishes by itself once Admin trusts the drafts, and tells search engines', function () {
    app(Guides::class)->saveSettings(['daily' => 1, 'auto_publish' => true], null);
    $this->artisan('marketing:write-guides')->assertSuccessful();
    $g = Guide::query()->firstOrFail();
    expect($g->status)->toBe('published')->and($this->pinged)->toContain('https://'.config('wurk.domains.root').'/guides/'.$g->slug);

    $root = 'https://'.config('wurk.domains.root');
    $this->get($root.'/guides')->assertInertia(fn (Assert $p) => $p->component('Marketing::Guides')->where('guides.0.slug', $g->slug));
    $page = $this->get($root.'/guides/'.$g->slug);
    $page->assertInertia(fn (Assert $p) => $p->component('Marketing::Guide')->where('guide.blocks.0', ['type' => 'heading', 'text' => 'Why people forget']));
    expect($page->getContent())->toContain('"@type":"Article"')->toContain('"@type":"FAQPage"');
    expect($this->get($root.'/sitemap.xml')->getContent())->toContain('/guides/'.$g->slug);
    expect($this->get($root.'/llms.txt')->getContent())->toContain($g->title);
});

it('lets staff check, change, publish or reject; writing “one now” on any topic', function () {
    $staff = $this->staffWithRole('super-admin', 'web@wurk.co.za');
    $admin = 'https://'.config('wurk.domains.admin');
    $this->actingAs($staff)->post($admin.'/guides', ['topic' => 'How to register a spaza shop with the municipality', 'industry' => 'spaza-shops'])->assertSessionHas('status');
    $g = Guide::query()->firstOrFail();
    expect($g->source)->toBe('staff')->and($g->industry)->toBe('spaza-shops');

    $this->actingAs($staff)->put($admin.'/guides/'.$g->id, ['title' => 'Registering your <b>spaza</b>', 'description' => 'Step by step.',
        'body' => "## Start here\n\n".str_repeat('Go to the municipality with your ID. ', 10).'<script>alert(1)</script>', 'faq' => [['q' => 'Cost?', 'a' => 'Ask your municipality.']]])->assertSessionHas('status');
    $g->refresh();
    expect($g->title)->toBe('Registering your spaza')->and($g->body)->not->toContain('<script>');

    $this->actingAs($staff)->get($admin.'/guides')->assertInertia(fn (Assert $p) => $p->component('Marketing::Admin/Guides')->where('guides.0.status', 'draft'));
    $this->actingAs($staff)->post($admin.'/guides/'.$g->id.'/publish')->assertSessionHas('status');
    expect($g->fresh()->status)->toBe('published');

    $other = Guide::query()->create(['slug' => 'x', 'title' => 'X', 'description' => 'x', 'topic' => 'x', 'body' => 'x', 'status' => 'draft']);
    $this->actingAs($staff)->post($admin.'/guides/'.$other->id.'/reject')->assertSessionHas('status');
    expect($other->fresh()->status)->toBe('rejected');
    $this->actingAs($this->person())->get($admin.'/guides')->assertForbidden();
});

it('skips a day when WURK AI is unavailable, without failing', function () {
    $ai = Mockery::mock(Ai::class);
    $ai->shouldReceive('run')->andThrow(new AiUnavailable('busy'));
    app()->instance(Ai::class, $ai);
    $this->artisan('marketing:write-guides')->expectsOutputToContain('0 guide(s)')->assertSuccessful();
});
