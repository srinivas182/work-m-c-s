<?php

declare(strict_types=1);

namespace Wurk\Campaigns\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\CurrentTenant;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Sprint 120.2: "Stay in touch" — a page on the business's own address where customers say yes to specials and news
 * (POPIA: an explicit tick, recorded with where it came from). The owner shares the link or its QR code.
 */
final class StayInTouchController
{
    public function show(Request $request, string $handle, TenantDirectory $tenants): Response
    {
        $tenant = $this->tenant($handle, $tenants);

        return $this->page($tenant, (bool) $request->query('done'), null, []);
    }

    public function store(Request $request, string $handle, TenantDirectory $tenants, TenantContext $context): Response
    {
        $tenant = $this->tenant($handle, $tenants);
        if (trim((string) $request->input('website', '')) !== '') {
            return $this->page($tenant, true, null, []); // a bot: pretend it worked
        }
        $v = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[+0-9 ()-]{6,20}$/', 'required_without:email'],
            'email' => ['nullable', 'email', 'max:120', 'required_without:phone'],
            'agree' => ['accepted'],
        ], [
            'phone.required_without' => __('Give a mobile number or an email.'), 'email.required_without' => __('Give a mobile number or an email.'),
            'agree.accepted' => __('Tick the box to say yes to specials and news.'), 'phone.regex' => __('That mobile number doesn’t look right.'),
        ]);
        if ($v->fails()) {
            return $this->page($tenant, false, (string) $v->errors()->first(), $request->only(['name', 'phone', 'email']), 422);
        }
        $d = $v->validated();
        $context->run($tenant, fn () => app(ContactBook::class)->remember(trim((string) $d['name']), $d['phone'] ?? null, isset($d['email']) ? (string) $d['email'] : null,
            'opt_in', (string) Str::ulid(), null, __('Said yes to specials and news'), 'stay_in_touch_page'));

        return $this->page($tenant, true, null, []);
    }

    private function tenant(string $handle, TenantDirectory $tenants): CurrentTenant
    {
        $tenant = $tenants->findByHandle($handle);
        abort_if($tenant === null || ! $tenant->isActive() || ! app(Entitlements::class)->entitled($tenant->tenantId(), 'marketing'), 404);

        return $tenant;
    }

    /** @param array<string, mixed> $old */
    private function page(CurrentTenant $tenant, bool $done, ?string $error, array $old, int $status = 200): Response
    {
        // Drawn inside the business, so the page wears its look (125.6).
        $html = app(TenantContext::class)->run($tenant, fn () => view('campaigns::public.stay-in-touch', ['business' => $tenant->displayName(), 'done' => $done,
            'error' => $error, 'old' => $old, 'action' => '/stay-in-touch'])->render());

        return new Response($html, $status, ['X-Robots-Tag' => 'noindex']);
    }
}
