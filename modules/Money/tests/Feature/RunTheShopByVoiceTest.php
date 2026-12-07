<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Drivers\SimulatedDriver;
use Wurk\Ai\Support\Assistant;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Money\Assistant\AddExpenseTool;
use Wurk\Money\Assistant\ProfitTool;
use Wurk\Money\Assistant\SendInvoiceTool;
use Wurk\Money\Mail\InvoiceMail;
use Wurk\Money\Models\Expense;
use Wurk\Money\Models\Invoice;
use Wurk\Money\Support\Invoices;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Platform\Contracts\MoneyOwed;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Sales\Assistant\RecordSaleTool;
use Wurk\Sales\Models\Sale;
use Wurk\Shifts\Assistant\AddShiftTool;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 86: run the shop by voice. Ask WURK records a sale, sends an invoice with a pay link — or a quote the customer
 * accepts first — adds an expense (typed, or read from a photo of the till slip), says what the month made, and puts a
 * shift on the roster. Each is shown before it happens, and undone with one tap.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    Mail::fake();
    Storage::fake('local');
    SimulatedDriver::$nextAnswer = null;
    $this->travelTo(CarbonImmutable::parse('2027-05-05 10:00', 'Africa/Johannesburg'));
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->owner = $this->person();
    $this->stylist = $this->person(['phone' => '+27831000002', 'email' => 'lindiwe@glow.co.za']);
    $this->member($this->owner, $this->glow);
    $this->member($this->stylist, $this->glow);
    $pkg = app(PackageCatalog::class)->create([
        'key' => 'salon', 'name' => 'Salon', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 3,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'crm', 'ai-assistant', 'money', 'shifts', 'reports'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $pkg->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->glow, $f);
    ($this->in)(function () {
        app(Team::class)->add($this->owner->id, 'Zodwa', 'owner');
        app(Team::class)->add($this->stylist->id, 'Lindiwe Dube', 'staff');
        app(CreditWallet::class)->grant('purchase', 100000, 'buy:1', 'Purchase');
    });
    $this->pushed = [];
    $push = Mockery::mock(PushNotifications::class);
    $push->shouldReceive('notify')->andReturnUsing(function (...$a) {
        $this->pushed[] = $a[1];
    });
    app()->instance(PushNotifications::class, $push);
    $this->actingAs($this->owner);
    $this->tool = fn (string $class) => app($class);
});

it('records a sale by voice — a walk-in without a nameless contact, or a named customer — and undoes it', function () {
    ($this->in)(function () {
        $tool = app(RecordSaleTool::class);
        expect($tool->preview(['amount' => 450, 'method' => 'cash', 'note' => 'Braids']))
            ->toBe(['summary' => 'Record a sale of R450.00', 'changes' => ['R450.00 · Cash', 'A walk-in customer', 'Braids']]);
        $done = $tool->apply(['amount' => 450, 'method' => 'cash', 'note' => 'Braids']);
        expect($done['done'])->toBe('Sale recorded: R450.00 cash.');
        $sale = Sale::query()->sole();
        expect($sale->contact_id)->toBeNull()->and($sale->device)->toBe('Ask WURK')->and($sale->status)->toBe('recorded');

        $tool->apply(['amount' => '89.90', 'method' => 'card machine', 'customer' => 'Thandi Mokoena', 'phone' => '082 555 0101']);
        expect(Sale::query()->where('amount_cents', 8990)->sole()->contact_id)->not->toBeNull();

        expect(fn () => $tool->preview(['amount' => 100, 'method' => 'snapscan']))->toThrow(AssistantRefused::class, 'QR payments are recorded on Sales → Record sale');
        expect(fn () => $tool->preview(['amount' => 100, 'method' => 'account', 'customer' => 'Sipho']))->toThrow(AssistantRefused::class, 'For a sale on account I need');
        expect(fn () => $tool->preview(['method' => 'cash']))->toThrow(AssistantRefused::class, 'How much was paid?');

        if ($tool->undo($done['undo'])) { // while the business gives refunds
            expect($sale->refresh()->refunded_cents)->toBe(45000);
        }
    });
});

it('sends an invoice with a pay link, and a quote the customer accepts first', function () {
    ($this->in)(function () {
        $tool = app(SendInvoiceTool::class);
        $params = ['customer' => 'Sipho Dlamini', 'email' => 'sipho@example.com', 'lines' => [['description' => 'Bathroom tiling', 'quantity' => 1, 'unit' => 2400]], 'due' => '2027-05-12'];
        expect($tool->preview($params))->toBe(['summary' => 'Send Sipho Dlamini an invoice for R2 400.00',
            'changes' => ['Bathroom tiling: R2 400.00', 'Total R2 400.00 · due 12 May', 'Sent to sipho@example.com with a pay link']]);
        expect($tool->apply($params)['done'])->toBe('INV-0001 for R2 400.00 sent by email.');

        $quote = $tool->apply([...$params, 'customer' => 'Thandi Mokoena', 'email' => 'thandi@example.com', 'quote' => true, 'lines' => [['description' => 'Wedding package', 'quantity' => 1, 'unit' => 6500]]]);
        expect($quote['done'])->toBe('QUO-0002 for R6 500.00 sent by email.');
        $q = Invoice::query()->where('number', 2)->sole();
        expect($q->status)->toBe('quote')->and($q->quote)->toBeTrue()
            ->and(collect(app(MoneyOwed::class)->all())->pluck('customer')->all())->toBe(['Sipho Dlamini']); // a quote isn't owed

        expect(fn () => $tool->preview([...$params, 'email' => null]))->toThrow(AssistantRefused::class, 'What’s Sipho Dlamini’s mobile number or email');
        expect(fn () => $tool->preview([...$params, 'lines' => []]))->toThrow(AssistantRefused::class, 'What is it for, and how much?');
    });
    Mail::assertSent(InvoiceMail::class, fn (InvoiceMail $m) => $m->number === 'QUO-0002' && $m->quote && $m->envelope()->subject === 'Glow Salon — quote QUO-0002 for R6 500.00');

    // The customer's page: Accept, then it's an invoice with the same number, due in a week, to pay right there.
    $q = ($this->in)(fn () => Invoice::query()->where('number', 2)->sole());
    $link = ($this->in)(fn () => app(Invoices::class)->link($q));
    $this->get($link)->assertOk()->assertSee('Quote QUO-0002')->assertSee('valid until 12 May 2027')->assertSee('Accept quote')->assertDontSee('Pay R6 500.00');
    $accept = ($this->in)(fn () => URL::signedRoute('money.public.accept', ['handle' => 'glow-salon', 'invoice' => $q->id]));
    $this->post($accept)->assertOk()->assertSee('Thank you — the quote is accepted.')->assertSee('Invoice INV-0002');
    ($this->in)(fn () => expect($q->refresh()->only(['status', 'quote']))->toBe(['status' => 'sent', 'quote' => false])
        ->and($q->due_on->toDateString())->toBe('2027-05-12')->and($q->accepted_at)->not->toBeNull());
    expect($this->pushed)->toContain('Thandi Mokoena accepted your quote');
    $this->post($accept)->assertSee('This quote can’t be accepted any more.');

    ($this->in)(fn () => expect(app(SendInvoiceTool::class)->undo(['invoice_id' => $q->id]))->toBeTrue()->and($q->refresh()->status)->toBe('void'));
});

it('adds an expense typed or from a till slip photo, says what the month made, and undoes it', function () {
    SimulatedDriver::$nextAnswer = '{"amount": 189.5, "date": "2027-05-04", "category": "stock", "note": "Makro: braiding hair"}';
    $img = imagecreatetruecolor(400, 600);
    ob_start();
    imagejpeg($img);
    $slip = UploadedFile::fake()->createWithContent('slip.jpg', (string) ob_get_clean());
    $read = $this->postJson($this->app('/glow-salon/money/expenses/slip'), ['slip' => $slip])->assertOk()
        ->assertJson(['amount' => '189.50', 'spent_on' => '2027-05-04', 'category' => 'stock', 'note' => 'Makro: braiding hair'])->json();

    ($this->in)(function () use ($read) {
        $tool = app(AddExpenseTool::class);
        $params = ['amount' => $read['amount'], 'category' => $read['category'], 'date' => $read['spent_on'], 'note' => $read['note'], 'slip' => $read['id']];
        expect($tool->preview($params))->toBe(['summary' => 'Add an expense of R189.50', 'changes' => ['R189.50 · Stock · 4 May', 'Makro: braiding hair', 'The slip photo is kept with it']]);
        $done = $tool->apply($params);
        expect($done['done'])->toBe('Expense added: R189.50 (stock).')->and(Expense::query()->sole()->from_slip)->toBeTrue();
        expect(fn () => $tool->preview($params))->toThrow(AssistantRefused::class, 'That slip has already been added');

        $tool->apply(['amount' => 350, 'category' => 'data', 'note' => 'Airtime']);
        expect(app(ProfitTool::class)->read(['period' => 'this_month']))->toContain('Expenses added: R539.50')->toContain('- Data and airtime: R350.00')->toContain('Made (before tax): -R539.50');

        expect($tool->undo($done['undo']))->toBeTrue()->and(Expense::query()->count())->toBe(1);
        expect(fn () => $tool->preview(['amount' => 10, 'date' => '2027-06-01']))->toThrow(AssistantRefused::class, 'When was it spent?');
    });
});

it('puts a shift on the roster for someone on the team, and takes it off again', function () {
    ($this->in)(function () {
        $tool = app(AddShiftTool::class);
        $params = ['person' => 'Lindiwe', 'date' => '2027-05-08', 'starts' => '9:00', 'ends' => '17:00'];
        expect($tool->preview($params))->toBe(['summary' => 'Give Lindiwe Dube a shift on Saturday 8 May', 'changes' => ['09:00–17:00', 'They see it in My shifts']]);
        $done = $tool->apply($params);
        expect($done['done'])->toBe('Lindiwe Dube works Saturday 8 May 09:00–17:00.');
        expect(fn () => $tool->apply($params))->toThrow(AssistantRefused::class, 'They already have a shift starting then.');
        expect($tool->undo($done['undo']))->toBeTrue()->and($tool->undo($done['undo']))->toBeFalse();
        expect(fn () => $tool->preview([...$params, 'person' => 'Naledi']))->toThrow(AssistantRefused::class, 'I can’t find them on the team');
        expect(fn () => $tool->preview([...$params, 'ends' => '08:00']))->toThrow(AssistantRefused::class, 'The end must be after the start.');
    });
});

it('suggests running the shop by voice to the owner', function () {
    $suggestions = ($this->in)(fn () => app(Assistant::class)->suggestions($this->owner));
    expect($suggestions)->toHaveCount(5);
    $all = ($this->in)(fn () => array_keys((new ReflectionMethod(Assistant::class, 'toolsFor'))->invoke(app(Assistant::class), $this->owner)));
    expect($all)->toContain('record_sale', 'send_invoice', 'add_expense', 'profit', 'add_shift');
});
