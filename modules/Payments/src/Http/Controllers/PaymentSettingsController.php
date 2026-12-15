<?php

declare(strict_types=1);

namespace Wurk\Payments\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Payments\Gateways\Paystack;
use Wurk\Payments\Gateways\Yoco;
use Wurk\Payments\Models\PaymentAccount;
use Wurk\Payments\Support\KeyFields;
use Wurk\Payments\Support\MobileMoney;
use Wurk\Payments\Support\PlatformMethods;
use Wurk\Payments\Support\ReturnWindow;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Owners: Settings → How customers pay — from the methods WURK allows, each enabled or disabled, test or live, with
 * test and live keys kept separately. Keys are never shown again.
 */
final class PaymentSettingsController
{
    public function __construct(private TenantContext $context, private AuditLog $audit, private PlatformMethods $platform) {}

    public function show(): Response
    {
        $all = PaymentAccount::query()->get();
        $summary = fn (?PaymentAccount $a) => $a === null ? null : ['active' => $a->active, 'mode' => $a->mode, 'label' => $a->label, 'has_test' => $a->hasKeys('test'), 'has_live' => $a->hasKeys('live'),
            ...($a->provider === 'paystack' ? ['channels' => array_values((array) ($a->options['channels'] ?? []))] : [])];
        $root = 'https://'.$this->context->current()->handle().'.'.config('wurk.domains.root').'/payments/notify/';
        $branches = app(BranchDirectory::class)->open();

        return Inertia::render('Payments::Settings', [
            'refundDays' => app(ReturnWindow::class)->days(),
            'methods' => array_map(fn (string $p) => [
                'provider' => $p, 'name' => PlatformMethods::NAMES[$p], 'allowed' => $this->platform->available($p),
                // Paystack: the channels it offers here, and the webhook address to paste into Paystack.
                'channels' => $p === 'paystack' ? array_map(fn (string $c) => ['key' => $c, 'label' => Paystack::CHANNELS[$c]], Paystack::channelsFor($this->context->current()->countryCode())) : null,
                'webhook' => $p === 'paystack' ? $root.'paystack' : null,
                'account' => $summary($all->first(fn (PaymentAccount $a) => $a->provider === $p && $a->branch_id === null)),
                // Several branches: a branch's own account (otherwise it uses the business's).
                'branches' => count($branches) > 1 ? (object) collect($branches)->mapWithKeys(fn (array $b) => [$b['id'] => $summary($all->first(fn (PaymentAccount $a) => $a->provider === $p && $a->branch_id === $b['id']))])->all() : (object) [],
            ], PlatformMethods::forCountry($this->context->current()->countryCode())),
            'branches' => count($branches) > 1 ? array_map(fn (array $b) => ['id' => $b['id'], 'name' => $b['name']], $branches) : [],
        ]);
    }

    /** Keys for one mode (test or live). */
    public function keys(Request $request, string $provider, string $mode): RedirectResponse
    {
        abort_unless($this->platform->available($provider) && $this->serves($provider), 404);
        $keys = array_map(fn ($v) => trim((string) $v), $request->validate(KeyFields::rules($provider, $mode), KeyFields::messages($mode, $provider)));
        if (in_array($provider, PlatformMethods::MOBILE, true) && ! MobileMoney::gateway($provider)->check(new PaymentAccount(['provider' => $provider, 'mode' => $mode, $mode.'_credentials' => $keys]))) {
            throw ValidationException::withMessages([array_key_first($keys) => PlatformMethods::NAMES[$provider].' didn’t accept those keys. Check them and try again.']);
        }
        if ($provider === 'paystack' && ! Paystack::check(new PaymentAccount(['provider' => 'paystack', 'mode' => $mode, $mode.'_credentials' => $keys]))) {
            throw ValidationException::withMessages(['secret_key' => 'Paystack didn’t accept that key. Check it (Settings → API Keys & Webhooks in Paystack) and try again.']);
        }
        if ($provider === 'yoco') { // registering our notification address tests the key, and gives this mode its own signing secret
            $probe = new PaymentAccount(['provider' => 'yoco', 'mode' => $mode, $mode.'_credentials' => $keys]);
            $forBranch = $this->branch($request); // a branch's own key: its webhook says which branch (its own secret)
            $hook = Yoco::register($probe, 'https://'.$this->context->current()->handle().'.'.config('wurk.domains.root').'/payments/notify/yoco'.($forBranch ? '?branch='.$forBranch : ''));
            if ($hook === null) {
                throw ValidationException::withMessages(['secret_key' => 'Yoco didn’t accept that key. Check it and try again.']);
            }
            $keys['webhook_id'] = $hook[0];
            $keys['webhook_secret'] = $hook[1];
        }
        $branch = $this->branch($request);
        $account = $this->find($provider, $branch) ?? new PaymentAccount(['provider' => $provider, 'branch_id' => $branch, 'mode' => $mode, 'active' => false]);
        $account->fill([$mode.'_credentials' => $keys, 'label' => KeyFields::label($provider, $keys)])->save();
        $this->audit->record('payments.keys_saved', 'payment_account', $provider, ['mode' => $mode]);

        return back()->with('status', PlatformMethods::NAMES[$provider].' '.$mode.' keys saved.');
    }

    /** Paystack: which channels customers see (none ticked = every channel Paystack has switched on for the account). */
    public function channels(Request $request): RedirectResponse
    {
        $allowed = Paystack::channelsFor($this->context->current()->countryCode());
        $data = $request->validate(['channels' => ['present', 'array'], 'channels.*' => ['string', 'in:'.implode(',', $allowed)]]);
        $account = $this->find('paystack', $this->branch($request));
        if ($account === null) {
            throw ValidationException::withMessages(['channels' => 'Save your Paystack keys first.']);
        }
        $chosen = array_values(array_intersect($allowed, $data['channels'])); // Paystack's order, no repeats
        $account->update(['options' => [...(array) $account->options, 'channels' => $chosen]]);
        $this->audit->record('payments.channels_saved', 'payment_account', 'paystack', ['channels' => $chosen]);

        return back()->with('status', $chosen === [] ? 'Customers see every way to pay your Paystack account allows.' : 'Customers can pay by '.implode(', ', array_map(fn (string $c) => Paystack::CHANNELS[$c], $chosen)).'.');
    }

    /** On or off, and test or live (live only with live keys). */
    public function settings(Request $request, string $provider): RedirectResponse
    {
        abort_unless($this->serves($provider), 404);
        $data = $request->validate(['active' => ['required', 'boolean'], 'mode' => ['required', 'in:test,live']]);
        $account = $this->find($provider, $this->branch($request));

        if ($data['active'] && ! $this->platform->available($provider)) {
            throw ValidationException::withMessages(['mode' => 'WURK has switched '.PlatformMethods::NAMES[$provider].' off for now.']);
        }
        if (($data['active'] || $data['mode'] === 'live') && ($account === null || ! $account->hasKeys($data['mode']))) {
            throw ValidationException::withMessages(['mode' => 'Save the '.$data['mode'].' keys first.']);
        }
        $account?->update(['active' => (bool) $data['active'], 'mode' => $data['mode']]);
        $this->audit->record('payments.method_settings', 'payment_account', $provider, $data);
        $name = PlatformMethods::NAMES[$provider];

        return back()->with('status', ! $data['active'] ? "{$name} is off." : ($data['mode'] === 'test' ? "{$name} is on in test mode — no real money moves." : "{$name} is live."));
    }

    public function disconnect(Request $request, string $provider): RedirectResponse
    {
        $account = $this->find($provider, $this->branch($request)) ?? abort(404);
        if ($provider === 'yoco') {
            foreach (['test', 'live'] as $mode) { // best effort: stop Yoco calling us
                $keys = $mode === 'live' ? $account->live_credentials : $account->test_credentials;
                if (! empty($keys['webhook_id'])) {
                    try {
                        Http::timeout(10)->withToken((string) ($keys['secret_key'] ?? ''))->delete(Yoco::API.'/webhooks/'.rawurlencode((string) $keys['webhook_id']));
                    } catch (Throwable) {
                    }
                }
            }
        }
        $account->delete();
        $this->audit->record('payments.disconnected', 'payment_account', $provider, []);

        return back()->with('status', PlatformMethods::NAMES[$provider].' is disconnected. Customers can’t pay with it any more.');
    }

    /** The branch a setting is for (?branch=…), or null for the whole business. Only open branches. */
    /** Mobile money only where its provider works (Sprint 22.2). */
    private function serves(string $provider): bool
    {
        return PlatformMethods::servesCountry($provider, $this->context->current()->countryCode());
    }

    private function branch(Request $request): ?string
    {
        $branch = $request->query('branch');
        if ($branch === null || $branch === '') {
            return null;
        }
        abort_unless(in_array($branch, array_column(app(BranchDirectory::class)->open(), 'id'), true), 404);

        return (string) $branch;
    }

    private function find(string $provider, ?string $branch): ?PaymentAccount
    {
        return PaymentAccount::query()->where('provider', $provider)
            ->when($branch === null, fn ($q) => $q->whereNull('branch_id'), fn ($q) => $q->where('branch_id', $branch))->first();
    }

    /** Refunds and returns: N days (0 = no refunds). Also when referral rewards become available. */
    public function refunds(Request $request): RedirectResponse
    {
        $days = (int) $request->validate(['days' => ['required', 'integer', 'min:0', 'max:365']], [
            'days.max' => 'Up to a year (365 days).', 'days.min' => 'Use 0 for no refunds.',
        ])['days'];
        app(ReturnWindow::class)->set($days);
        app(AuditLog::class)->record('payments.refund_window', 'payment_preferences', 'refund_days', ['days' => $days]);

        return back()->with('status', $days === 0 ? 'Saved — no refunds.' : "Saved — refunds and returns within {$days} days.");
    }
}
