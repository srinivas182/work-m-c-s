<?php

declare(strict_types=1);

namespace Wurk\Referrals\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Referrals\Contracts\ReferralRules;
use Wurk\Referrals\Support\Partners;
use Wurk\Tenancy\Contracts\CurrentTenant;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * "Earn with us" on the business's own website (Sprint 68): anyone can apply to promote the business — an influencer,
 * a hairdresser who sends clients, a community page. They wait for the owner's approval before they earn. Like the
 * quote form: no session or CSRF (nothing signed in to protect), a hidden spam field and a per-visitor limit.
 */
final class EarnController
{
    public function show(string $handle, TenantDirectory $tenants, TenantContext $context): Response
    {
        $tenant = $this->tenant($handle, $tenants);

        return $context->run($tenant, fn () => $this->page($tenant, null, []));
    }

    public function apply(Request $request, string $handle, TenantDirectory $tenants, TenantContext $context, Partners $partners): Response
    {
        $tenant = $this->tenant($handle, $tenants);
        $rules = $context->run($tenant, fn () => app(ReferralRules::class)->rules());
        if (! $rules['enabled'] || ! $rules['applications']) {
            return $context->run($tenant, fn () => $this->page($tenant, 'closed', []));
        }
        if (trim((string) $request->input('website', '')) !== '') {
            return $context->run($tenant, fn () => $this->page($tenant, 'thanks', [])); // a bot: pretend it worked
        }
        try {
            $d = $request->validate([
                'name' => ['required', 'string', 'max:80'],
                'phone' => ['nullable', 'string', 'max:20', 'regex:/^[+0-9 ()-]{6,20}$/', 'required_without:email'],
                'email' => ['nullable', 'email', 'max:120', 'required_without:phone'],
                'about' => ['required', 'string', 'max:600'],
                'where' => ['nullable', 'string', 'max:120'],
                'links' => ['nullable', 'string', 'max:600'],
                'consent' => ['accepted'],
            ], ['about.required' => 'Tell the business a little about yourself and how you’d promote them.', 'consent.accepted' => 'Please agree to the terms.',
                'phone.required_without' => 'Give a phone number or an email.', 'email.required_without' => 'Give a phone number or an email.']);
        } catch (ValidationException $e) {
            return $context->run($tenant, fn () => $this->page($tenant, null, $e->errors(), $request->except(['website'])));
        }
        $links = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', (string) ($d['links'] ?? '')) ?: []), fn ($l) => preg_match('#^https?://#', $l) === 1));

        return $context->run($tenant, function () use ($tenant, $d, $links, $partners): Response {
            $partners->apply($d['name'], $d['phone'] ?? null, $d['email'] ?? null, ['about' => $d['about'], 'where' => (string) ($d['where'] ?? ''), 'links' => array_slice($links, 0, 5)]);
            if (app()->bound(PushNotifications::class)) {
                app(PushNotifications::class)->notify('referrals', 'Someone wants to promote you', $d['name'].' applied to earn with you. Approve or decline in Partners.',
                    '/'.$tenant->handle().'/referrals?tab=pending', 'referrals.manage');
            }

            return $this->page($tenant, 'thanks', []);
        });
    }

    private function tenant(string $handle, TenantDirectory $tenants): CurrentTenant
    {
        $tenant = $tenants->findByHandle($handle);
        abort_if($tenant === null || ! $tenant->isActive() || ! app(Entitlements::class)->entitled($tenant->tenantId(), 'referrals'), 404);

        return $tenant;
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @param  array<string, mixed>  $old
     */
    private function page(CurrentTenant $tenant, ?string $state, array $errors, array $old = []): Response
    {
        $rules = app(ReferralRules::class)->rules();
        if (! $rules['enabled'] || ! $rules['applications']) {
            $state = 'closed'; // a shared link still lands somewhere that explains, rather than a dead page
        }
        $rate = $rules['kind_bp']['affiliate'] ?? $rules['level_bp'][0] ?? 0;

        return new Response(view('referrals::earn', [
            'business' => $tenant->displayName(), 'state' => $state, 'errors' => $errors, 'old' => $old,
            'rate' => $rate > 0 ? rtrim(rtrim(number_format($rate / 100, 2, '.', ''), '0'), '.').'%' : null,
            'fixed' => $rules['new_customer_cents'] > 0 ? 'R'.number_format($rules['new_customer_cents'] / 100, 0, '.', ' ') : null,
        ])->render(), $state === null && $errors !== [] ? 422 : 200, ['Content-Type' => 'text/html; charset=UTF-8', 'X-Robots-Tag' => 'noindex',
            'X-Frame-Options' => 'DENY', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'"]);
    }
}
