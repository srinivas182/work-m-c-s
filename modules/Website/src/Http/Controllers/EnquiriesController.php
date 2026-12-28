<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Enquiry;
use Wurk\Website\Models\EnquiryFile;
use Wurk\Website\Support\FastReply;
use Wurk\Website\Support\Pages;
use Wurk\Website\Support\Uploads\FormFiles;

/** Owners: Website → Enquiries (quote requests until the CRM). */
final class EnquiriesController
{
    public function index(Request $request, Pages $pages): Response
    {
        $site = $pages->ensureSite();
        $view = $request->query('show') === 'archived' ? 'archived' : 'open';

        $files = EnquiryFile::query()->orderBy('created_at')->get()->groupBy('enquiry_id');
        // 144: "Send a quote" — for people who handle money, in a business that has it.
        $quote = Gate::allows('money.manage') && Route::has('tenant.money.owed') && app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'money');

        return Inertia::render('Website::Enquiries', [
            'view' => $view,
            'enquiries' => Enquiry::query()->when($view === 'archived', fn ($q) => $q->where('status', 'archived'), fn ($q) => $q->where('status', '!=', 'archived'))
                ->latest('created_at')->limit(200)->get()
                ->map(fn (Enquiry $e) => [...$e->only(['id', 'name', 'phone', 'email', 'service', 'message', 'status', 'form']), 'at' => $e->created_at->toIso8601String(),
                    'answers' => $e->answers ?? [],
                    'files' => ($files[$e->id] ?? collect())->map(fn (EnquiryFile $f) => ['id' => $f->id, 'name' => $f->name, 'size' => $f->size, 'status' => $f->status])->values()->all(),
                    // Links into the CRM, for people allowed to see contacts and leads.
                    'contact_id' => Gate::allows('contacts.view') ? $e->contact_id : null, 'lead_id' => Gate::allows('leads.view') ? $e->lead_id : null,
                    'quote_url' => $quote ? $this->quoteUrl($e) : null])->all(), // 144
            'newCount' => Enquiry::query()->where('status', 'new')->count(),
            'notifyEmail' => $site->settings['enquiry_email'] ?? '',
            'fastReply' => [...app(FastReply::class)->settings(), 'whatsappReady' => app(FastReply::class)->whatsappReady(), 'speed' => app(FastReply::class)->speed()], // 138
            'open' => is_string($o = $request->query('open')) ? $o : null,
            'base' => route('tenant.website.enquiries', [], false),
        ]);
    }

    public function status(Request $request, string $enquiry): RedirectResponse
    {
        $status = (string) $request->validate(['status' => ['required', 'in:new,read,archived']])['status'];
        $e = Enquiry::query()->findOrFail($enquiry);
        $e->update(['status' => $status]);
        app(FastReply::class)->answered($e); // 138: how fast the business answers

        return back();
    }

    public function settings(Request $request, Pages $pages): RedirectResponse
    {
        $email = $request->validate(['notify_email' => ['nullable', 'email', 'max:120']])['notify_email'] ?? null;
        $site = $pages->ensureSite();
        $site->update(['settings' => [...$site->settings, 'enquiry_email' => $email]]);

        return back()->with('status', $email ? "New requests will be emailed to {$email}." : 'Email notifications turned off.');
    }

    /** Sprint 144: Money's new-quote form, filled in from the enquiry (and its estimate or service price, if any). */
    private function quoteUrl(Enquiry $e): string
    {
        $amount = null;
        if (preg_match('/Estimate on your website: R([\d ]+)–R([\d ]+)/u', $e->message, $m) === 1) {
            $amount = (int) str_replace(' ', '', $m[1]); // the low end: the owner adjusts it
        }

        return route('tenant.money.owed', array_filter(['new' => 'quote', 'name' => $e->name, 'phone' => $e->phone, 'email' => $e->email,
            'line' => $e->service ?? ($e->form === 'quote' ? 'Quote' : null), 'amount' => $amount], fn ($v) => $v !== null && $v !== '')).'#new-invoice';
    }

    /** Sprint 138: the instant reply and the reminder. */
    public function fastReply(Request $request, AuditLog $audit): RedirectResponse
    {
        $data = $request->validate(['enabled' => ['required', 'boolean'], 'whatsapp' => ['required', 'boolean'], 'minutes' => ['required', 'integer', 'in:'.implode(',', FastReply::MINUTES)]]);
        $settings = ['enabled' => (bool) $data['enabled'], 'whatsapp' => (bool) $data['whatsapp'], 'minutes' => (int) $data['minutes']];
        app(FastReply::class)->save($settings);
        $audit->record('website.fast_reply_changed', 'site', null, $settings);

        return back()->with('status', $settings['enabled'] ? 'Instant replies are on.' : 'Instant replies are off.');
    }

    /** A visitor's file: clean files only, for this enquiry; always saved (never opened in the browser); logged; not cached. */
    public function file(string $enquiry, string $file): \Symfony\Component\HttpFoundation\Response
    {
        $f = EnquiryFile::query()->where('enquiry_id', $enquiry)->whereKey($file)->firstOrFail();
        $contents = app(FormFiles::class)->read($f);
        abort_if($contents === null, 404);
        app(AuditLog::class)->record('website.upload_downloaded', 'enquiry_file', $f->id, ['enquiry' => $enquiry]);

        return response($contents, 200, [
            'Content-Type' => $f->mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store, private',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $f->name, 'file.'.(FormFiles::TYPES[$f->mime] ?? 'bin')),
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
