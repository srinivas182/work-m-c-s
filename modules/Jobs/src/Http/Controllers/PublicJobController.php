<?php

declare(strict_types=1);

namespace Wurk\Jobs\Http\Controllers;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Wurk\Jobs\Models\Job;
use Wurk\Jobs\Models\JobEvent;
use Wurk\Jobs\Models\JobItem;
use Wurk\Jobs\Receptionist\JobStatusTool;
use Wurk\Jobs\Support\Jobs;
use Wurk\Jobs\Support\JobSettingsStore;
use Wurk\Jobs\Support\JobTeam;
use Wurk\Platform\Contracts\JobInvoices;
use Wurk\Tenancy\Contracts\CurrentTenant;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * The customer's job page (Sprint 103), on the business's own address: no app and no login — the signed link is the
 * key. Where the job is, when it's promised, the quote to approve line by line, the conversation, and the invoice.
 * Plain HTML that works on any phone, without JavaScript.
 */
final class PublicJobController
{
    public function __construct(private TenantDirectory $tenants, private TenantContext $context) {}

    public function show(Request $request, string $handle, string $job): \Symfony\Component\HttpFoundation\Response
    {
        return $this->within($handle, fn (CurrentTenant $t) => $this->page($t, Job::query()->findOrFail($job), null));
    }

    public function approve(Request $request, string $handle, string $job): \Symfony\Component\HttpFoundation\Response
    {
        return $this->within($handle, function (CurrentTenant $t) use ($request, $job) {
            $j = Job::query()->findOrFail($job);
            $approved = array_values(array_filter((array) $request->input('approve', []), 'is_string'));
            app(Jobs::class)->decide($j, $approved, true, null);

            return $this->page($t, $j->refresh(), $approved === [] ? __('Thank you — we’ve noted that you don’t want this work now.') : __('Thank you — approved. We’re on it.'));
        });
    }

    /** "Track my job" on the business's website (105): the job number and something only the customer knows. */
    public function track(Request $request, string $handle): \Symfony\Component\HttpFoundation\Response
    {
        return $this->within($handle, function (CurrentTenant $t) use ($request) {
            $error = null;
            if ($request->isMethod('post')) {
                $number = (int) preg_replace('/\D/', '', (string) $request->input('number', ''));
                $check = (string) $request->input('check', '');
                $job = $number > 0 && trim($check) !== '' ? Job::query()->where('number', $number)->first() : null;
                if ($job !== null && JobStatusTool::matches($job, $check)) {
                    return redirect()->away(app(Jobs::class)->link($job));
                }
                $error = __('We couldn’t find that job. Check the number and the last 4 digits of the phone number you gave us.');
            }

            return new Response(view('jobs::public.track', ['business' => $t->displayName(), 'error' => $error, 'number' => (string) $request->input('number', ''),
                'action' => route('jobs.track', ['handle' => $t->handle()])])->render(), $error === null ? 200 : 422, ['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
        });
    }

    /** A photo the team shared on the job (104). */
    public function photo(Request $request, string $handle, string $job, string $event): \Symfony\Component\HttpFoundation\Response
    {
        return $this->within($handle, function () use ($job, $event) {
            $file = app(JobTeam::class)->photoFile(Job::query()->findOrFail($job), $event, true);
            abort_if($file === null, 404);

            return new Response($file['bytes'], 200, ['Content-Type' => $file['mime'], 'Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
        });
    }

    public function message(Request $request, string $handle, string $job): \Symfony\Component\HttpFoundation\Response
    {
        return $this->within($handle, function (CurrentTenant $t) use ($request, $job) {
            $j = Job::query()->findOrFail($job);
            try {
                app(Jobs::class)->message($j, (string) $request->input('text', ''), true, null);
                $note = __('Sent. We’ll reply here and let you know.');
            } catch (ValidationException) {
                $note = __('Write a message.');
            }

            return $this->page($t, $j->refresh(), $note);
        });
    }

    private function page(CurrentTenant $t, Job $j, ?string $message): Response
    {
        $tz = $t->timezone();
        $settings = app(JobSettingsStore::class);
        // "Waiting for parts" only shows when it happens.
        $stages = array_values(array_filter($settings->stages(), fn (array $s) => $s['key'] !== 'parts' || $j->stage === 'parts'));
        $at = (int) array_search($j->stage, array_column($stages, 'key'), true);
        $invoiceLink = null;
        foreach ($j->events as $e) {
            if ($e->type === 'invoiced') {
                $invoiceLink = $e->data['link'] ?? null;
            }
        }
        $proposed = $j->items->where('status', 'proposed');

        return new Response(view('jobs::public.job', [
            'business' => $t->displayName(), 'label' => $j->label(), 'subject' => $j->subject, 'customer' => $j->customer_name,
            'stages' => array_map(fn (array $s, int $i) => ['label' => $s['label'], 'state' => $i < $at ? 'done' : ($i === $at ? 'now' : 'next')], $stages, array_keys($stages)),
            'stageNow' => $settings->stage($j->stage)['label'],
            'readyBy' => $j->ready_by?->setTimezone($tz)->isoFormat('dddd D MMMM, HH:mm'),
            'late' => $j->ready_by !== null && $j->ready_by->isPast() && ! in_array($j->stage, ['ready', 'done'], true),
            'items' => $j->items->map(fn (JobItem $i) => ['id' => $i->id, 'description' => $i->description, 'quantity' => rtrim(rtrim(number_format((float) $i->quantity, 2, '.', ''), '0'), '.'),
                'total' => Jobs::rand($i->totalCents()), 'status' => $i->status])->values()->all(),
            'quoteTotal' => Jobs::rand((int) $proposed->sum(fn (JobItem $i) => $i->totalCents())),
            'canApprove' => $j->quote_status === 'sent' && $proposed->isNotEmpty(),
            'timeline' => $j->events->filter(fn (JobEvent $e) => $e->customer_sees)->map(fn (JobEvent $e) => [
                'who' => $e->from_customer ? __('You') : $t->displayName(), 'mine' => $e->from_customer, 'text' => (string) $e->body,
                'type' => $e->type, 'at' => $e->created_at->setTimezone($tz)->isoFormat('D MMM, HH:mm'),
                'photo' => $e->type === 'photo' ? URL::signedRoute('jobs.public.photo', ['handle' => $t->handle(), 'job' => $j->id, 'event' => $e->id]) : null,
            ])->reverse()->values()->all(),
            'invoiceLink' => $invoiceLink, 'paid' => $j->invoice_id !== null && app(JobInvoices::class)->paid($j->invoice_id),
            'approveUrl' => URL::signedRoute('jobs.public.approve', ['handle' => $t->handle(), 'job' => $j->id]),
            'messageUrl' => URL::signedRoute('jobs.public.message', ['handle' => $t->handle(), 'job' => $j->id]),
            'selfUrl' => URL::signedRoute('jobs.public.show', ['handle' => $t->handle(), 'job' => $j->id]),
            'message' => $message,
        ])->render(), 200, ['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
    }

    /** @param Closure(CurrentTenant): \Symfony\Component\HttpFoundation\Response $fn */
    private function within(string $handle, Closure $fn): \Symfony\Component\HttpFoundation\Response
    {
        $t = $this->tenants->findByHandle($handle);
        abort_if($t === null || ! $t->isActive(), 404);

        return $this->context->run($t, fn () => $fn($t));
    }
}
