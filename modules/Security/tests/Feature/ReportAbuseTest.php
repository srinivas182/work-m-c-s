<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Security\Mail\TrustFlagMail;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 130: anyone can report a website made with WURK; HQ sees it in Admin → Trust and safety. */

beforeEach(function () {
    Mail::fake();
    config(['wurk.security.contact' => 'security@wurk.test']);
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->root = 'http://'.config('wurk.domains.root');
});

it('takes a report from a visitor, tied to the business, and HQ deals with it', function () {
    $host = 'glow-salon.'.config('wurk.domains.root');
    $this->get($this->root.'/report-abuse?site='.$host)->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Marketing::ReportAbuse')->where('site', $host)->has('reasons.phishing'));

    $this->post($this->root.'/report-abuse', ['site' => '', 'reason' => 'nope'])->assertSessionHasErrors(['site', 'reason']);
    $this->post($this->root.'/report-abuse', ['site' => "https://{$host}/login", 'reason' => 'phishing', 'message' => 'It asked for my FNB PIN.', 'contact' => 'naledi@example.com'])
        ->assertRedirect('/report-abuse')->assertSessionHas('status', 'Thank you. WURK’s team will look at this website, usually within one working day.');

    $flag = DB::table('trust_flags')->sole();
    expect($flag->kind)->toBe('report')->and($flag->tenant_id)->toBe($this->glow->id)->and($flag->site)->toBe($host)
        ->and($flag->contact)->toBe('naledi@example.com')->and($flag->summary)->toStartWith('Glow Salon: It pretends to be a bank');
    Mail::assertQueued(TrustFlagMail::class);

    // A bot filling the hidden field is thanked, and nothing is stored.
    $this->post($this->root.'/report-abuse', ['site' => $host, 'reason' => 'scam', 'website' => 'http://spam.example'])->assertSessionHas('status');
    expect(DB::table('trust_flags')->count())->toBe(1);

    $hq = $this->staffWithRole('super-admin', 'admin@wurk.co.za');
    $this->actingAs($hq)->get($this->admin('/trust'))->assertInertia(fn (Assert $p) => $p->where('open', 1)->where('flags.0.details.message', 'It asked for my FNB PIN.'));
    $this->actingAs($hq)->post($this->admin('/trust/'.$flag->id), ['decision' => 'approved'])->assertSessionHas('status', 'Marked as dealt with.'); // nothing to let through
    expect(DB::table('trust_flags')->value('status'))->toBe('dismissed');
    $this->actingAs($hq)->post($this->admin('/trust/'.$flag->id), ['decision' => 'dismissed'])->assertSessionHas('status', 'Someone has already dealt with this one.');

    $support = $this->staffWithRole('support', 'help@wurk.co.za');
    $this->actingAs($support)->get($this->admin('/trust'))->assertForbidden();
});

it('takes reports about addresses WURK doesn’t know, and limits how often', function () {
    $this->post($this->root.'/report-abuse', ['site' => 'fake-bank.example.com', 'reason' => 'phishing'])->assertSessionHasNoErrors();
    expect(DB::table('trust_flags')->value('tenant_id'))->toBeNull();
    foreach (range(1, 4) as $_) {
        $this->post($this->root.'/report-abuse', ['site' => 'fake-bank.example.com', 'reason' => 'scam']);
    }
    $this->post($this->root.'/report-abuse', ['site' => 'fake-bank.example.com', 'reason' => 'scam'])->assertStatus(429);
});
