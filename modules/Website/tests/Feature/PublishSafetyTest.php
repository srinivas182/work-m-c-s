<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Security\Mail\TrustFlagMail;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Page;
use Wurk\Website\Support\ContentDocument;
use Wurk\Website\Support\Pages;
use Wurk\Website\Support\PageSafety;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 130: pages that ask for passwords or card details, or look like a bank's login page, never go live. */

beforeEach(function () {
    Queue::fake();
    Mail::fake();
    config(['wurk.security.contact' => 'security@wurk.test']);
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $package = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website']], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    $this->page = ($this->in)(function () {
        app(Pages::class)->ensureSite();

        return app(Pages::class)->create('Get in touch', 'get-in-touch', null);
    });
    $this->draft = fn (array $blocks) => ($this->in)(fn () => Page::query()->whereKey($this->page->id)->update(['draft' => json_encode(ContentDocument::starter($blocks))]));
    $this->publish = fn () => $this->actingAs($this->owner)->postJson($this->app('/glow-salon/website/pages/'.$this->page->id.'/publish'), []);
});

it('stops a page whose form asks for a password, PIN or card number — and tells HQ', function () {
    ($this->draft)([['Form', ['purpose' => 'enquiry', 'heading' => 'Claim your prize', 'questions' => [['label' => 'Your name', 'type' => 'short'], ['label' => 'Your bank card number', 'type' => 'short']]]]]);

    ($this->publish)()->assertStatus(422)->assertJsonPath('errors.content.0', fn (string $m) => str_contains($m, '“card number”') && str_contains($m, 'can’t ask visitors for passwords'));
    expect(($this->in)(fn () => Page::query()->find($this->page->id)?->published_version_id))->toBeNull();

    $flag = DB::table('trust_flags')->where('kind', 'site_blocked')->first();
    expect($flag)->not->toBeNull()->and($flag->tenant_id)->toBe($this->glow->id)->and($flag->subject_id)->toBe($this->page->id)
        ->and($flag->summary)->toContain('asks for sensitive details');
    Mail::assertQueued(TrustFlagMail::class, fn (TrustFlagMail $m) => $m->hasTo('security@wurk.test'));

    ($this->publish)()->assertStatus(422); // trying again doesn't flood HQ
    expect(DB::table('trust_flags')->count())->toBe(1);

    ($this->draft)([['Form', ['purpose' => 'enquiry', 'questions' => [['label' => 'Your name', 'type' => 'short'], ['label' => 'Which day suits you?', 'type' => 'date']]]]]);
    ($this->publish)()->assertOk();
});

it('stops a look-alike login page that names a bank, but not a business that only mentions one', function () {
    ($this->draft)([['Text', ['text' => 'Capitec security notice: your account has been suspended. Verify your account below to restore access.']]]);
    ($this->publish)()->assertStatus(422)->assertJsonPath('errors.content.0', fn (string $m) => str_contains($m, 'names Capitec'));
    expect(DB::table('trust_flags')->where('kind', 'site_blocked')->value('summary'))->toContain('looks like a login or bank page');

    ($this->draft)([['Text', ['text' => 'We accept Capitec, FNB and SnapScan. Pay at the counter or by EFT.']]]);
    ($this->publish)()->assertOk();
});

it('applies the same rules however the page is published', function () {
    ($this->draft)([['QuoteForm', ['questions' => [['label' => 'One-time PIN from your bank', 'type' => 'short']]]]]);

    expect(fn () => ($this->in)(fn () => app(Pages::class)->publish(Page::query()->findOrFail($this->page->id), 'by Ask WURK', null)))
        ->toThrow(ValidationException::class);
});

it('knows ordinary questions from dangerous ones', function (string $question, bool $blocked) {
    $result = app(PageSafety::class)->check(['blocks' => [['type' => 'Form', 'props' => ['questions' => [['label' => $question]]]]]], 'Glow Salon');
    expect($result !== null)->toBe($blocked);
})->with([
    ['Your password', true], ['Online banking login', true], ['CVV', true], ['ID number', true], ['Card details', true], ['OTP', true],
    ['Your name', false], ['Which treatment?', false], ['Drop a pin location of your house', false], ['Best time to call', false], ['Number of guests', false],
]);
