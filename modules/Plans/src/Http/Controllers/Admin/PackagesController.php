<?php

declare(strict_types=1);

namespace Wurk\Plans\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Actions\Subscriptions;
use Wurk\Plans\Contracts\CreditCostEstimates;
use Wurk\Plans\Models\Package;
use Wurk\Plans\Models\PackageVersion;
use Wurk\Plans\Models\TenantSubscription;
use Wurk\Plans\Support\ModuleCatalogue;
use Wurk\Plans\Support\StandardPackages;

final class PackagesController
{
    public function __construct(private readonly PackageCatalog $catalog, private readonly ModuleCatalogue $modules) {}

    public function index(): Response
    {
        Gate::authorize('packages.view');
        $subscribers = TenantSubscription::query()->selectRaw('package_id, count(*) as total')->groupBy('package_id')->pluck('total', 'package_id');

        return Inertia::render('Plans::Admin/Packages', [
            'canManage' => Gate::allows('packages.manage'),
            'noneOnSale' => StandardPackages::noneOnSale(),
            'modules' => $this->modules->all(),
            'packages' => Package::query()->with('currentVersion')->orderBy('display_order')->orderBy('name')->get()->map(fn (Package $p) => [
                ...self::present($p),
                'subscribers' => (int) ($subscribers[$p->id] ?? 0),
            ])->all(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('packages.manage');

        return Inertia::render('Plans::Admin/PackageForm', [
            'creditCosts' => $this->creditCosts(), 'package' => null, 'modules' => $this->modules->all(), 'versions' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('packages.manage');
        $data = $request->validate([...$this->rules(), 'key' => ['required', 'regex:/^[a-z0-9-]{2,60}$/', 'unique:packages,key'], 'type' => ['required', Rule::in([Package::SELF_MANAGED, Package::MANAGED])]]);
        $package = $this->catalog->create(self::money($data), (string) $request->user()?->getAuthIdentifier());

        return redirect()->route('admin.packages.edit', $package)->with('status', "Package “{$package->name}” created.");
    }

    /**
     * Puts WURK's standard line-up (Start, Grow, Pro) on sale in one step — offered only while nothing is on sale,
     * because sign-up can't finish without a package. Prices can be changed afterwards like any package.
     */
    public function standard(Request $request, StandardPackages $standard): RedirectResponse
    {
        Gate::authorize('packages.manage');
        if (! StandardPackages::noneOnSale()) {
            return back()->with('status', 'Packages are already on sale; nothing was added.');
        }
        $standard->install((string) $request->user()?->getAuthIdentifier());

        return redirect()->route('admin.packages.index')
            ->with('status', 'Start, Grow and Pro are on sale (R299, R699 and R1,499 a month including VAT). Sign-up shows them now.');
    }

    public function edit(Package $package): Response
    {
        Gate::authorize('packages.view');
        $package->load('currentVersion');

        return Inertia::render('Plans::Admin/PackageForm', [
            'creditCosts' => $this->creditCosts(),
            'package' => self::present($package),
            'modules' => $this->modules->all(),
            'canManage' => Gate::allows('packages.manage'),
            'versions' => PackageVersion::query()->where('package_id', $package->id)->orderByDesc('version')->get()->map(fn (PackageVersion $v) => [
                'version' => $v->version,
                'monthly' => $v->monthly_price_cents,
                'yearly' => $v->yearly_price_cents,
                'created' => $v->created_at?->toIso8601String(),
                'subscribers' => TenantSubscription::query()->where('package_version_id', $v->id)->count(),
            ])->all(),
        ]);
    }

    /** 122.7: everyone on an older version of this package, moved to the current one. */
    public function moveToLatest(Package $package, Subscriptions $subscriptions): RedirectResponse
    {
        Gate::authorize('packages.manage');
        $moved = 0;
        foreach (TenantSubscription::query()->where('package_id', $package->id)->where('package_version_id', '!=', $package->current_version_id)->pluck('tenant_id') as $tenant) {
            $moved += $subscriptions->moveToLatest((string) $tenant) ? 1 : 0;
        }

        return back()->with('status', "{$moved} business(es) moved to the current version.");
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        Gate::authorize('packages.manage');
        $data = $request->validate($this->rules());
        $before = $package->current_version_id;
        $package = $this->catalog->update($package, self::money($data), (string) $request->user()?->getAuthIdentifier());
        if ($package->current_version_id === $before) {
            return back()->with('status', 'Package saved.');
        }
        // 122.7 (WURK's decision, 22 Dec 2026): a package change reaches every business on the package — its modules
        // and limits at once, its price from their next payment.
        $moved = 0;
        foreach (TenantSubscription::query()->where('package_id', $package->id)->where('package_version_id', '!=', $package->current_version_id)->pluck('tenant_id') as $tenant) {
            $moved += app(Subscriptions::class)->moveToLatest((string) $tenant) ? 1 : 0;
        }

        return back()->with('status', "New version saved. {$moved} business(es) on this package have its modules and limits now, and its price from their next payment.");
    }

    public function archive(Package $package): RedirectResponse
    {
        Gate::authorize('packages.manage');
        $this->catalog->archive($package, $package->status === 'active');

        return back()->with('status', $package->status === 'active' ? 'Package archived — hidden from sale.' : 'Package available for sale again.');
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'visibility' => ['required', Rule::in(['public', 'private'])],
            'display_order' => ['required', 'integer', 'between:0,1000'],
            'monthly_price' => ['required', 'numeric', 'between:0,1000000'],
            'yearly_price' => ['required', 'numeric', 'between:0,10000000'],
            'trial_days' => ['required', 'integer', 'between:0,90'],
            'storage_mb' => ['required', 'integer', 'between:50,1048576'],
            'staff_limit' => ['required', 'integer', 'between:1,10000'],
            'multi_branch' => ['boolean'],
            'max_branches' => ['required', 'integer', 'between:1,1000'],
            'custom_domain' => ['boolean'],
            'monthly_credits' => ['required', 'integer', 'between:0,1000000'],
            'credit_packs_allowed' => ['boolean'],
            'prepaid' => ['boolean'],
            'referral_max_levels' => ['required', 'integer', 'between:0,7'],
            'referral_max_commission' => ['required', 'numeric', 'between:0,80'],
            'managed_fee' => ['nullable', 'numeric', 'between:0,1000000'],
            'modules' => ['array'],
            'modules.*' => ['string', Rule::in($this->modules->keys())],
        ];
    }

    /**
     * Rand amounts and percentages from the form → integer cents and basis points.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function money(array $data): array
    {
        return [
            ...$data,
            // Empty form fields arrive as null (ConvertEmptyStringsToNull); the column is NOT NULL.
            'description' => (string) ($data['description'] ?? ''),
            'monthly_price_cents' => (int) round((float) $data['monthly_price'] * 100),
            'yearly_price_cents' => (int) round((float) $data['yearly_price'] * 100),
            'managed_fee_cents' => isset($data['managed_fee']) && $data['managed_fee'] !== '' ? (int) round((float) $data['managed_fee'] * 100) : null,
            'referral_max_commission_bp' => (int) round((float) $data['referral_max_commission'] * 100),
            'modules' => $data['modules'] ?? [],
        ];
    }

    /** @return array<string, mixed> */
    private static function present(Package $p): array
    {
        $v = $p->currentVersion;

        return [
            'id' => $p->id, 'key' => $p->key, 'name' => $p->name, 'description' => $p->description, 'type' => $p->type,
            'visibility' => $p->visibility, 'display_order' => $p->display_order, 'status' => $p->status,
            'version' => $v?->version,
            'terms' => $v === null ? null : [
                'monthly_price' => $v->monthly_price_cents / 100, 'yearly_price' => $v->yearly_price_cents / 100,
                'trial_days' => $v->trial_days, 'storage_mb' => $v->storage_mb, 'staff_limit' => $v->staff_limit,
                'multi_branch' => $v->multi_branch, 'max_branches' => $v->max_branches, 'custom_domain' => $v->custom_domain,
                'monthly_credits' => $v->monthly_credits, 'credit_packs_allowed' => $v->credit_packs_allowed, 'prepaid' => $v->prepaid, 'referral_max_levels' => $v->referral_max_levels,
                'referral_max_commission' => $v->referral_max_commission_bp / 100,
                'managed_fee' => $v->managed_fee_cents === null ? null : $v->managed_fee_cents / 100, 'modules' => $v->modules,
            ],
        ];
    }

    /** @return array{perCredit: array<string, mixed>, assumptions: array<string, float>}|null */
    private function creditCosts(): ?array
    {
        if (! app()->bound(CreditCostEstimates::class)) {
            return null;
        }
        $estimates = app(CreditCostEstimates::class);

        return ['perCredit' => $estimates->perCredit(), 'assumptions' => $estimates->assumptions()];
    }
}
