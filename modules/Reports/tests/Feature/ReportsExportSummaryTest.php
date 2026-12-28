<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Crm\Contracts\PurchaseMade;
use Wurk\Reports\Mail\MonthlyReportMail;
use Wurk\Reports\Mail\ReportSummaryMail;
use Wurk\Reports\Support\MonthlyReport;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    Mail::fake();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->ctx = app(TenantContext::class);
    $this->tz = $this->ctx->run($this->glow, fn () => $this->ctx->current()->timezone());
    $this->travelTo(CarbonImmutable::parse('next monday', $this->tz)->subDays(3)->setTime(10, 0)); // a Friday
    $this->ctx->run($this->glow, fn () => event(new PurchaseMade('order', 'o1', 33000, 33000, null, now())));
    $this->owner = $this->person(['phone' => '+27831000000', 'email' => 'owner@glow.co.za']);
    $this->staff = $this->person(['phone' => '+27831000002', 'email' => 'staff@glow.co.za']);
    foreach (['owner' => 'owner', 'staff' => 'staff'] as $who => $role) {
        $this->member($this->$who, $this->glow);
        $this->ctx->run($this->glow, fn () => app(Team::class)->add($this->$who->id, ucfirst($who), $role));
    }
});

it('exports the report as CSV and PDF for those who can see reports', function () {
    $csv = $this->actingAs($this->owner)->get($this->app('/glow-salon/reports/export/csv?period=month'))->assertOk()->getContent();
    $rows = array_map('str_getcsv', array_values(array_filter(explode("\n", (string) $csv))));
    expect($rows[0])->toBe(['Section', 'Figure', 'This period', 'Previous period'])
        ->and($rows)->toContain(['Takings and VAT', 'Taken (after refunds)', 'R330.00', 'R0.00']);
    $pdf = $this->actingAs($this->owner)->get($this->app('/glow-salon/reports/export/pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
    expect(substr((string) $pdf, 0, 4))->toBe('%PDF');
    $this->actingAs($this->staff)->get($this->app('/glow-salon/reports/export/csv'))->assertForbidden();
});

it('emails owners a weekly summary on Monday morning, once — or monthly, or not at all', function () {
    $this->actingAs($this->staff)->put($this->app('/glow-salon/reports/summary'), ['summary' => 'off'])->assertForbidden(); // owners only
    $this->flushSession();
    $this->travelTo(CarbonImmutable::parse('next monday', $this->tz)->setTime(6, 0));
    $this->artisan('reports:send-summaries');
    Mail::assertNothingSent();                                                    // before 07:00, their time
    $this->travelTo(CarbonImmutable::parse('today', $this->tz)->setTime(8, 0));
    $this->artisan('reports:send-summaries');
    $this->artisan('reports:send-summaries');                                     // not twice
    Mail::assertSent(ReportSummaryMail::class, 1);
    Mail::assertSent(ReportSummaryMail::class, fn (ReportSummaryMail $m) => $m->hasTo('owner@glow.co.za') && $m->span === 'weekly summary'
        && collect($m->sections)->firstWhere('title', 'Takings and VAT')['lines'][0] === 'Taken (after refunds): R330.00 (was R0.00)'
        && str_contains($m->link, '/glow-salon/reports'));
    expect((new ReportSummaryMail('Glow Salon', 'weekly summary', ['One.'], [['title' => 'Takings and VAT', 'lines' => ['Taken: R1.00']]], 'https://x/reports'))->render())
        ->toContain('Your weekly summary for Glow Salon.')->toContain('- One.')->toContain('The full report: https://x/reports');

    $this->actingAs($this->owner)->put($this->app('/glow-salon/reports/monthly-report'), ['on' => false]); // 146: the old monthly summary only without "Your month"
    $this->actingAs($this->owner)->put($this->app('/glow-salon/reports/summary'), ['summary' => 'monthly'])->assertSessionHas('status', 'Saved.');
    $this->travelTo(CarbonImmutable::parse('today', $this->tz)->addWeek()->setTime(8, 0));  // the next Monday: not monthly's day
    $this->artisan('reports:send-summaries');
    Mail::assertSent(ReportSummaryMail::class, 1);
    $this->travelTo(CarbonImmutable::parse('first day of next month', $this->tz)->setTime(8, 0));
    $this->artisan('reports:send-summaries');
    Mail::assertSent(ReportSummaryMail::class, fn (ReportSummaryMail $m) => $m->span === 'monthly summary');

    $this->flushSession();
    $this->actingAs($this->owner)->put($this->app('/glow-salon/reports/summary'), ['summary' => 'off']);
    $this->travelTo(CarbonImmutable::parse('first day of next month', $this->tz)->setTime(8, 0));
    $this->artisan('reports:send-summaries');
    Mail::assertSent(ReportSummaryMail::class, 2);                                // the weekly and the monthly — nothing after "off"
});

it('sends “Your month” on the 1st — in plain words, with what to do next month — and shows it in the app (Sprint 146)', function () {
    $this->travelTo(CarbonImmutable::parse('first day of next month', $this->tz)->setTime(6, 30));
    $this->artisan('reports:send-summaries');
    Mail::assertNotSent(MonthlyReportMail::class); // before 07:00, their time
    $this->travelTo(CarbonImmutable::parse('today', $this->tz)->setTime(9, 0));
    $this->artisan('reports:send-summaries')->assertSuccessful();
    $this->artisan('reports:send-summaries'); // once a month
    Mail::assertSent(MonthlyReportMail::class, 1);
    $last = CarbonImmutable::now($this->tz)->subMonthNoOverflow();
    Mail::assertSent(MonthlyReportMail::class, function (MonthlyReportMail $m) use ($last) {
        $text = $m->render();

        return $m->hasTo('owner@glow.co.za') && $m->report['month'] === $last->format('F Y')
            && $m->report['headline'] === 'Here’s your '.$last->format('F').' at a glance.' // nothing the month before to compare with
            && collect($m->report['numbers'])->contains(fn ($n) => $n['value'] === 'R330.00')
            && ! collect($m->report['numbers'])->contains(fn ($n) => $n['value'] === '0') // nothing either month: left out
            && count($m->report['next']) >= 1 && str_contains($text, 'Do this next month:') && str_contains($m->link, '/glow-salon/reports/month?month='.$last->format('Y-m'));
    });

    $this->actingAs($this->owner)->get($this->app('/glow-salon/reports/month'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Reports::Month')
        ->where('month', $last->format('F Y'))->where('chosen', $last->format('Y-m'))->has('months', 12)->has('next'));
    $this->actingAs($this->owner)->get($this->app('/glow-salon/reports/month?month=2099-01'))->assertInertia(fn (Assert $p) => $p->where('chosen', $last->format('Y-m')));
    $this->actingAs($this->staff)->get($this->app('/glow-salon/reports/month'))->assertForbidden();

    // Switched off: no email next month.
    $this->actingAs($this->owner)->put($this->app('/glow-salon/reports/monthly-report'), ['on' => false])->assertSessionHas('status');
    $this->travelTo(CarbonImmutable::parse('first day of next month', $this->tz)->setTime(9, 0));
    $this->artisan('reports:send-summaries');
    Mail::assertSent(MonthlyReportMail::class, 1);
});

it('says how the month went in one sentence', function () {
    expect(MonthlyReport::headline('March', [['label' => 'Visitors', 'value' => '1 240', 'change' => 18.0, 'format' => 'count', 'raw' => 1240.0],
        ['label' => 'Taken', 'value' => 'R48 300', 'change' => 32.5, 'format' => 'money', 'raw' => 48300.0],
        ['label' => 'Bookings', 'value' => '31', 'change' => -5.0, 'format' => 'count', 'raw' => 31.0]]))
        ->toBe('March was better than the month before: taken up 33% to R48 300 and visitors up 18% to 1 240.')
        ->and(MonthlyReport::headline('March', []))->toBe('March was quiet — here’s how to make next month busier.');
});
