<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\LeadBook;
use Wurk\Platform\Contracts\JobRequests;
use Wurk\Platform\Contracts\PlatformCredit;
use Wurk\Tenancy\Contracts\CurrentTenant;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Mail\EnquiryMail;
use Wurk\Website\Models\Enquiry;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\FastReply;
use Wurk\Website\Support\Uploads\FormFiles;

/**
 * Public quote form submissions (no session, no CSRF: there is no signed-in state to
 * protect). Spam is handled by a hidden field, per-visitor limits and a daily cap
 * per business; consent is required; the visitor's IP is kept only as a hash.
 */
final class QuoteFormController
{
    public const DAILY_CAP = 200;

    public function __invoke(Request $request, string $handle, TenantDirectory $tenants, TenantContext $context): Response
    {
        $tenant = $tenants->findByHandle($handle) ?? abort(404);

        // Bots fill in every field; people never see this one. Pretend it worked.
        if (trim((string) $request->input('website', '')) !== '') {
            return $this->thanks($tenant, null);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[+0-9 ()-]{6,20}$/', 'required_without:email'],
            'email' => ['nullable', 'email', 'max:120', 'required_without:phone'],
            'service' => ['nullable', 'string', 'max:80'],
            'form' => ['nullable', 'in:quote,enquiry,waiting_list,interest'],
            // Only quote forms require it, and (Sprint 108) only when the form's own questions weren't answered.
            'message' => [$request->input('form', 'quote') === 'quote' && ! collect((array) $request->input('answers', []))->contains(fn ($a) => trim((string) (is_array($a) ? ($a['a'] ?? '') : '')) !== '') ? 'required' : 'nullable', 'string', 'max:2000'],
            'files' => ['nullable', 'array', 'max:'.FormFiles::MAX_FILES],
            'files.*' => ['file', 'max:'.FormFiles::MAX_KB],
            'answers' => ['nullable', 'array', 'max:15'],
            'answers.*.q' => ['required', 'string', 'max:120'],
            'answers.*.a' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
            'news' => ['nullable'],        // optional, unticked: marketing consent only when ticked
            'lead' => ['nullable', 'in:0,1'], // the form's “open a lead for each reply” setting
            'intent' => ['nullable', 'in:booking'], // 122.7: a "Book …" button
        ], [
            'phone.required_without' => 'Give a phone number or an email so the business can reply.',
            'email.required_without' => 'Give a phone number or an email so the business can reply.',
            'consent.accepted' => 'Please agree to be contacted about your request.',
        ]);

        $capKey = 'quote-cap:'.$tenant->tenantId().':'.now()->format('Y-m-d');
        if (RateLimiter::tooManyAttempts($capKey, self::DAILY_CAP)) {
            abort(429);
        }
        RateLimiter::hit($capKey, 86400);

        $job = null;
        $notify = $context->run($tenant, function () use ($data, $request, &$job): ?string {
            // Every file is checked before anything is saved: a bad file refuses the whole reply, clearly.
            $files = array_values(array_filter((array) $request->file('files', []), fn ($f) => $f instanceof UploadedFile));
            foreach ($files as $f) {
                if (($problem = app(FormFiles::class)->problem($f)) !== null) {
                    throw ValidationException::withMessages(['files' => $problem]);
                }
            }
            $news = $request->boolean('news');
            $answers = array_values(array_filter(array_map(fn (array $x) => ['q' => trim((string) $x['q']), 'a' => trim((string) ($x['a'] ?? ''))], $data['answers'] ?? []), fn (array $x) => $x['a'] !== ''));
            $enquiry = Enquiry::query()->create([
                'name' => $data['name'], 'phone' => $data['phone'] ?? null, 'email' => $data['email'] ?? null,
                'form' => $data['form'] ?? 'quote', 'service' => $data['service'] ?? null, 'message' => $data['message'] ?? '', 'consented_at' => now(),
                'marketing_consent_at' => $news ? now() : null, 'answers' => $answers === [] ? null : $answers,
                'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')), 'created_at' => now(),
            ]);
            // The CRM: the person becomes (or joins) a contact; quote forms open a lead by default.
            $kind = $data['form'] ?? 'quote';
            $what = match (true) {
                $kind === 'waiting_list' => 'Waiting list: '.$data['name'],
                $kind === 'interest' => 'Registration of interest: '.$data['name'],
                ($data['service'] ?? null) !== null => 'Quote request: '.$data['service'],
                default => 'Website enquiry',
            };
            $note = trim(implode("\n", [...array_map(fn (array $x) => $x['q'].': '.$x['a'], $answers), (string) ($data['message'] ?? '')]));
            $contact = app(ContactBook::class)->remember($data['name'], $data['phone'] ?? null, $data['email'] ?? null, 'form', $enquiry->id, null, $what, $news ? 'Website form' : null);
            $lead = ($data['lead'] ?? '0') === '1'
                ? app(LeadBook::class)->enquiry($contact, $what, $kind === 'quote' && ($data['service'] ?? null) !== null ? 'quote' : 'form', $note === '' ? null : $note)
                : null;
            $enquiry->update(['contact_id' => $contact, 'lead_id' => $lead]);
            // 138: an instant reply to the visitor, the team's phones told at once, and a reminder if nobody opens it.
            app(FastReply::class)->received($enquiry->refresh(), app(TenantContext::class)->current()->displayName());
            foreach ($files as $f) {
                app(FormFiles::class)->store($f, $enquiry->id); // encrypted; held until scanned clean
            }

            // Sprint 105: at a workshop or trade, a quote request is also a job the customer can follow and approve.
            if (($data['form'] ?? 'quote') === 'quote' && app()->bound(JobRequests::class)) {
                $job = app(JobRequests::class)->fromWebsite($data['name'], $data['phone'] ?? null, $data['email'] ?? null,
                    mb_substr((string) ($data['service'] ?? '') ?: 'Quote request', 0, 160), $note !== '' ? $note : (string) ($data['message'] ?? ''),
                    array_column($answers, 'a', 'q'));
            }

            return Site::query()->first()?->settings['enquiry_email'] ?? null;
        });

        if (is_string($notify) && $notify !== '') {
            Mail::to($notify)->send(new EnquiryMail($tenant->displayName(), $data));
        }

        return $this->thanks($tenant, $job, ($data['intent'] ?? null) === 'booking', $data['name']);
    }

    /**
     * 122.7: the thank-you page in the business's own colour, logo and name (not a plain grey page), worded for what was
     * sent — a booking request or a quote request — with what happens next.
     *
     * @param  array{label: string, link: string}|null  $job
     */
    private function thanks(CurrentTenant $tenant, ?array $job, bool $booking = false, string $name = ''): Response
    {
        $site = app(TenantContext::class)->run($tenant, fn () => Site::query()->find($tenant->tenantId()));
        $brand = (string) ($site?->branding['primary'] ?? '');

        return new Response(view('website::enquiry-thanks', [
            'business' => $tenant->displayName(), 'job' => $job, 'booking' => $booking, 'first' => trim(explode(' ', trim($name))[0] ?? ''),
            'logo' => $site?->branding['logo'] ?? null, 'favicon' => $site?->branding['favicon'] ?? null,
            'brand' => preg_match('/^#[0-9a-fA-F]{3,8}$/', $brand) === 1 ? $brand : '#1b1640', // into a style: colours only
            'credit' => app(PlatformCredit::class)->get(),
        ])->render());
    }
}
