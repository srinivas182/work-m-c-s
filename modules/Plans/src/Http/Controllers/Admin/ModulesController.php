<?php

declare(strict_types=1);

namespace Wurk\Plans\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Plans\Models\Package;
use Wurk\Plans\Models\PackageVersion;
use Wurk\Plans\Models\TenantSubscription;
use Wurk\Plans\Support\ModuleCatalogue;
use Wurk\Plans\Support\PlatformModules;

/**
 * Admin → Modules (Sprint 67): everything WURK has built, in one place — what each module does, which packages
 * include it, how many businesses have it, and a switch to turn it off for every business at once.
 */
final class ModulesController
{
    public function __construct(private readonly ModuleCatalogue $catalogue, private readonly PlatformModules $platform) {}

    public function index(): Response
    {
        Gate::authorize('packages.view');
        $onSale = Package::query()->with('currentVersion')->where('status', 'active')->orderBy('display_order')->get();
        // Businesses per package version (subscriptions still running), then per module.
        $perVersion = TenantSubscription::query()->where('status', '!=', 'cancelled')->selectRaw('package_version_id, count(*) as n')
            ->groupBy('package_version_id')->pluck('n', 'package_version_id');
        $using = [];
        foreach (PackageVersion::query()->whereIn('id', $perVersion->keys())->get(['id', 'modules']) as $v) {
            foreach ($v->modules as $m) {
                $using[$m] = ($using[$m] ?? 0) + (int) $perVersion[$v->id];
            }
        }
        $off = $this->platform->off();

        return Inertia::render('Plans::Admin/Modules', [
            'canManage' => Gate::allows('packages.manage'),
            'modules' => array_values(array_map(fn (string $key, array $m) => [
                'key' => $key, 'name' => $m['name'], 'about' => $m['about'], 'built' => $m['installed'],
                'on' => ! in_array($key, $off, true),
                'packages' => $onSale->filter(fn (Package $p) => in_array($key, $p->currentVersion?->modules ?? [], true))->pluck('name')->values()->all(),
                'businesses' => $using[$key] ?? 0,
            ], array_keys($this->catalogue->all()), $this->catalogue->all())),
        ]);
    }

    public function update(Request $request, string $module, AuditLog $audit): RedirectResponse
    {
        Gate::authorize('packages.manage');
        abort_unless(array_key_exists($module, $this->catalogue->all()), 404);
        $on = (bool) $request->validate(['on' => ['required', 'boolean']])['on'];
        $this->platform->set($module, $on, (string) $request->user()?->getAuthIdentifier());
        $audit->record($on ? 'module.switched_on' : 'module.switched_off', 'module', $module, [], ['platform' => true]);
        $name = $this->catalogue->all()[$module]['name'];

        return back()->with('status', $on ? "{$name} is on again for every business that has it in its package." : "{$name} is off for every business. Nothing is deleted; switch it on to bring it back.");
    }
}
