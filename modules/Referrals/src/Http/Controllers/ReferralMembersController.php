<?php

declare(strict_types=1);

namespace Wurk\Referrals\Http\Controllers;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Referrals\Contracts\ReferralRules;
use Wurk\Referrals\Models\ReferralMember;
use Wurk\Referrals\Support\Partners;
use Wurk\Tenancy\Contracts\TenantContext;

/** Customers → Referrals: each customer's code, link and QR code, who referred them and how many they've referred. */
final class ReferralMembersController
{
    public function index(Request $request, TenantContext $context, ContactBook $contacts, ReferralRules $rules): Response
    {
        $code = mb_strtoupper(trim((string) $request->query('code', '')));
        // Sprint 68: tabs — everyone, by kind, and who's waiting for approval.
        $tab = in_array($request->query('tab'), ['all', 'customer', 'staff', 'affiliate', 'partner', 'pending'], true) ? (string) $request->query('tab') : 'all';
        $page = ReferralMember::query()->when($code !== '', fn ($q) => $q->where('code', 'like', $code.'%'))
            ->when($tab === 'pending', fn ($q) => $q->where('status', 'pending'))
            ->when(! in_array($tab, ['all', 'pending'], true), fn ($q) => $q->where('kind', $tab)->where('status', '!=', 'removed'))
            ->orderByRaw("status = 'pending' desc")->orderByDesc('created_at')->paginate(50)->withQueryString();
        $rows = collect($page->items());
        $referrers = ReferralMember::query()->whereIn('id', $rows->pluck('referrer_id')->filter()->unique()->values())->get()->keyBy('id');
        $names = $contacts->names(array_values(array_map('strval', [...$rows->pluck('contact_id')->all(), ...$referrers->pluck('contact_id')->all()])));
        $counts = ReferralMember::query()->whereIn('referrer_id', $rows->pluck('id'))->selectRaw('referrer_id, count(*) as n')->groupBy('referrer_id')->pluck('n', 'referrer_id');
        $handle = $context->current()->handle();
        // Per member on this page (one query): pending rewards, and the wallet — every line already available (rewards less spent, paid out, expired).
        $sums = DB::connection($context->connectionName())->table('referral_ledger')->where('tenant_id', $context->id())->whereIn('member_id', $rows->pluck('id'))
            ->selectRaw('member_id, sum(case when available_at > ? then cents else 0 end) as pending, sum(case when available_at <= ? then cents else 0 end) as available', [now(), now()])
            ->groupBy('member_id')->get()->keyBy('member_id');

        $db = DB::connection($context->connectionName());
        $monthStart = now($context->current()->timezone())->startOfMonth();
        // Top partners this month: what the customers they brought spent, and what they earned for it.
        $top = $db->table('referral_ledger')->where('tenant_id', $context->id())->where('level', 1)->where('kind', 'earned')->where('created_at', '>=', $monthStart)
            ->selectRaw('member_id, sum(cents) as earned, count(distinct purchase_id) as sales')->groupBy('member_id')->orderByDesc('earned')->limit(5)->get();
        $topMembers = ReferralMember::query()->whereIn('id', $top->pluck('member_id'))->get()->keyBy('id');
        $topNames = $contacts->names(array_values(array_map('strval', $topMembers->pluck('contact_id')->all())));

        return Inertia::render('Referrals::Members', [
            'enabled' => $rules->rules()['enabled'],
            'code' => $code,
            'tab' => $tab,
            'counts' => [
                'all' => ReferralMember::query()->where('status', '!=', 'removed')->count(),
                'pending' => ReferralMember::query()->where('status', 'pending')->count(),
                ...ReferralMember::query()->where('status', '!=', 'removed')->selectRaw('kind, count(*) as n')->groupBy('kind')->pluck('n', 'kind')->map(fn ($n) => (int) $n)->all(),
            ],
            'partnerBusinesses' => Gate::allows('use-module', 'partner-businesses'),
            'top' => $top->map(fn ($t) => ['name' => $topMembers[$t->member_id]->business_name ?? ($topNames[$topMembers[$t->member_id]->contact_id ?? ''] ?? 'Partner'),
                'earned_cents' => (int) $t->earned, 'sales' => (int) $t->sales])->values()->all(),
            'members' => $rows->map(fn (ReferralMember $m) => [
                'id' => $m->id, 'name' => $names[$m->contact_id] ?? 'Customer', 'code' => $m->code, 'link' => route('referrals.link', ['handle' => $handle, 'code' => $m->code]),
                'referred_by' => $m->referrer_id === null ? null : ($names[$referrers[$m->referrer_id]->contact_id ?? ''] ?? 'Customer'),
                'referred' => (int) ($counts[$m->id] ?? 0),
                'pending_cents' => (int) ($sums[$m->id]->pending ?? 0), 'available_cents' => (int) ($sums[$m->id]->available ?? 0),
                'kind' => $m->kind ?? 'customer', 'status' => $m->status ?? 'active', 'rate_bp' => $m->rate_bp, 'new_customer_cents' => $m->new_customer_cents,
                'business_name' => $m->business_name, 'application' => $m->application,
            ])->all(),
            'pages' => ['current' => $page->currentPage(), 'last' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /** A customer's referral link as a QR code (SVG), to print or share. */
    public function qr(string $member, TenantContext $context): HttpResponse
    {
        $m = ReferralMember::query()->whereKey($member)->firstOrFail();
        $svg = (new Writer(new ImageRenderer(new RendererStyle(320, 2), new SvgImageBackEnd)))
            ->writeString(route('referrals.link', ['handle' => $context->current()->handle(), 'code' => $m->code]));

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => 'attachment; filename="referral-'.$m->code.'.svg"', 'Cache-Control' => 'private, max-age=3600']);
    }

    /** Add a partner: staff, an affiliate or influencer, or a partner business (Grow and Pro). They earn straight away. */
    public function invite(Request $request, Partners $partners): RedirectResponse
    {
        $d = $request->validate(['kind' => ['required', Rule::in(['staff', 'affiliate', 'partner'])], 'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'required_without:email'], 'email' => ['nullable', 'email', 'max:190'], 'business_name' => ['nullable', 'string', 'max:120', 'required_if:kind,partner']]);
        abort_if($d['kind'] === 'partner' && ! Gate::allows('use-module', 'partner-businesses'), 403);
        $partners->invite($d['kind'], $d['name'], $d['phone'] ?? null, $d['email'] ?? null, $d['business_name'] ?? null, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', $d['name'].' is a partner now. Share their link or QR code with them.');
    }

    /** Approve, pause, resume or remove a partner. */
    public function status(Request $request, string $member, Partners $partners): RedirectResponse
    {
        $m = ReferralMember::query()->whereKey($member)->firstOrFail();
        $status = (string) $request->validate(['status' => ['required', Rule::in(Partners::STATUSES)]])['status'];
        $partners->setStatus($m, $status, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', match ($status) {
            'active' => 'Approved — they earn on the customers they bring from now on.',
            'paused' => 'Paused — they earn nothing until you resume them.',
            'removed' => 'Removed — they earn nothing more; what they’ve earned is still theirs.',
            default => 'Saved.',
        });
    }

    /** One partner's terms: their kind and, if the owner wants, their own rate and reward. */
    public function terms(Request $request, string $member, Partners $partners, ReferralRules $rules): RedirectResponse
    {
        $m = ReferralMember::query()->whereKey($member)->firstOrFail();
        $d = $request->validate(['kind' => ['required', Rule::in(ReferralMember::KINDS)], 'rate_bp' => ['nullable', 'integer', 'min:0', 'max:'.$rules->limits()['max_bp']],
            'new_customer_cents' => ['nullable', 'integer', 'min:0', 'max:10000000'], 'business_name' => ['nullable', 'string', 'max:120']],
            ['rate_bp.max' => 'Your package allows up to '.($rules->limits()['max_bp'] / 100).'% in total.']);
        abort_if($d['kind'] === 'partner' && ! Gate::allows('use-module', 'partner-businesses'), 403);
        $partners->setTerms($m, $d['kind'], $d['rate_bp'] ?? null, $d['new_customer_cents'] ?? null, $d['business_name'] ?? null, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Saved.');
    }
}
