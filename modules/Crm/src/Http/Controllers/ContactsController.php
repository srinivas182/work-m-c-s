<?php

declare(strict_types=1);

namespace Wurk\Crm\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Access\Contracts\BranchRestriction;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Crm\Contracts\Takings;
use Wurk\Crm\Models\Contact;
use Wurk\Crm\Models\Lead;
use Wurk\Crm\Models\Stage;
use Wurk\Crm\Support\Birthdays;
use Wurk\Crm\Support\ContactImport;
use Wurk\Crm\Support\Contacts;
use Wurk\Crm\Support\Phone;
use Wurk\Platform\Support\Undo;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

/** Customers → Contacts: one row per person, with what they've done. Branch managers see their branches' contacts. */
final class ContactsController
{
    public function __construct(private TenantContext $context, private Contacts $contacts, private AuditLog $audit) {}

    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $tag = trim((string) $request->query('tag', ''));
        $page = $this->visible($request)->when($q !== '', function (Builder $b) use ($q): void {
            $phone = Phone::normalise($q);
            $b->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.mb_strtolower($q).'%')
                ->when($phone !== null && strlen($phone) > 5, fn ($w) => $w->orWhere('phone', 'like', '%'.ltrim((string) $phone, '+').'%')));
        })->when($tag !== '', fn (Builder $b) => $b->where('tags', 'like', '%"'.str_replace(['%', '"'], '', $tag).'"%'))
            ->orderByDesc('last_seen_at')->paginate(50)->withQueryString();

        return Inertia::render('Crm::Contacts', [
            'contacts' => array_map(fn (Contact $c) => ['id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'email' => $c->email, 'tags' => $c->tags ?? [],
                'last_seen' => $c->last_seen_at?->setTimezone($this->context->current()->timezone())->format('j M Y')], $page->items()),
            'pages' => ['current' => $page->currentPage(), 'last' => $page->lastPage(), 'total' => $page->total()],
            'q' => $q, 'tag' => $tag, 'canManage' => Gate::allows('contacts.manage'),
            // 125.2: the customer book at a glance — how many, how many new this month, came back lately, may be messaged.
            'stats' => [
                'total' => Contact::query()->whereNull('merged_into')->count(),
                'new_month' => Contact::query()->whereNull('merged_into')->where('created_at', '>=', CarbonImmutable::now($this->context->current()->timezone())->startOfMonth()->utc())->count(),
                'seen_30' => Contact::query()->whereNull('merged_into')->where('last_seen_at', '>=', now()->subDays(30))->count(),
                'agreed' => Contact::query()->whereNull('merged_into')->whereNotNull('marketing_consent_at')->count(),
            ],
            'growth' => $this->growth(), // 126.3
        ]);
    }

    /**
     * 126.3: new customers in each of the last 6 months (oldest first), in the business's time zone — is the book growing?
     *
     * @return list<array{label: string, value: int}>
     */
    private function growth(): array
    {
        $tz = $this->context->current()->timezone();
        $from = CarbonImmutable::now($tz)->startOfMonth()->subMonths(5);
        $months = [];
        for ($m = $from; $m <= CarbonImmutable::now($tz); $m = $m->addMonth()) {
            $months[$m->format('Y-m')] = ['label' => $m->format('M'), 'value' => 0];
        }
        foreach (Contact::query()->whereNull('merged_into')->where('created_at', '>=', $from->utc())->pluck('created_at') as $at) {
            $key = CarbonImmutable::parse($at)->setTimezone($tz)->format('Y-m');
            if (isset($months[$key])) {
                $months[$key]['value']++;
            }
        }

        return array_values($months);
    }

    /** Contacts matching a name, number or email (for merging), as JSON. */
    public function search(Request $request): JsonResponse
    {
        Gate::authorize('contacts.manage');
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return new JsonResponse(['contacts' => []]);
        }
        $phone = Phone::normalise($q);
        $rows = $this->visible($request)->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.mb_strtolower($q).'%')
            ->when($phone !== null && strlen($phone) > 5, fn ($w) => $w->orWhere('phone', 'like', '%'.ltrim((string) $phone, '+').'%')))->orderBy('name')->limit(10)->get();

        return new JsonResponse(['contacts' => $rows->map(fn (Contact $c) => ['id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'email' => $c->email])->all()]);
    }

    public function show(Request $request, string $contact): Response
    {
        $c = $this->visible($request)->whereKey($contact)->firstOrFail();
        $names = array_column(app(BranchDirectory::class)->all(), 'name', 'id');
        $tz = $this->context->current()->timezone();

        return Inertia::render('Crm::Contact', [
            'contact' => ['id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'email' => $c->email, 'tags' => $c->tags ?? [], 'notes' => $c->notes, 'birth_month' => $c->birth_month, 'birth_day' => $c->birth_day, // 89
                'consent' => $c->marketing_consent_at === null ? null : ['at' => $c->marketing_consent_at->setTimezone($tz)->format('j M Y'), 'source' => $c->marketing_consent_source]],
            'history' => DB::connection($this->context->connectionName())->table('contact_links')->where('contact_id', $c->id)->orderByDesc('occurred_at')->limit(200)->get()
                ->map(fn ($l) => ['type' => (string) $l->source_type, 'summary' => (string) $l->summary, 'branch' => $names[(string) $l->branch_id] ?? null,
                    'at' => CarbonImmutable::parse((string) $l->occurred_at)->setTimezone($tz)->format('j M Y'),
                    'at_iso' => CarbonImmutable::parse((string) $l->occurred_at)->setTimezone($tz)->toIso8601String()])->all(), // 126.2: for the timeline
            'merged' => Contact::query()->where('merged_into', $c->id)->get(['id', 'name'])->map(fn (Contact $m) => ['id' => $m->id, 'name' => $m->name])->all(),
            'summary' => $this->summary($c), // 118.4: the customer at a glance
            'canManage' => Gate::allows('contacts.manage'),
        ]);
    }

    /**
     * Sprint 118.4: one card for a customer — since when, visits, orders, what they've spent, the open lead, and the
     * ways to reach them.
     *
     * @return array<string, mixed>
     */
    private function summary(Contact $c): array
    {
        $links = DB::connection($this->context->connectionName())->table('contact_links')->where('tenant_id', $this->context->id())->where('contact_id', $c->id)
            ->get(['source_type', 'source_id']);
        $count = fn (array $types) => $links->whereIn('source_type', $types)->count();
        $paid = [];
        foreach ($links->whereIn('source_type', ['booking', 'class', 'order', 'sale']) as $l) {
            $paid[] = [(string) $l->source_type, (string) $l->source_id];
        }
        $lead = Lead::query()->withoutGlobalScopes()->where('tenant_id', $this->context->id())->where('contact_id', $c->id)->whereNull('closed_at')->latest('updated_at')->first();
        $digits = preg_replace('/\D/', '', (string) $c->phone);

        return [
            'since' => $c->created_at?->setTimezone($this->context->current()->timezone())->format('M Y'),
            'visits' => $count(['booking', 'class']),
            'orders' => $count(['order', 'sale']),
            'spent_cents' => $paid === [] ? 0 : app(Takings::class)->paidFor($paid),
            'lead' => $lead === null ? null : ['id' => $lead->id, 'title' => $lead->title, 'stage' => (string) Stage::query()->whereKey($lead->stage_id)->value('name')],
            'whatsapp' => $digits !== '' ? 'https://wa.me/'.$digits : null,
            'book' => Route::has('tenant.bookings.calendar') && Gate::allows('use-module', 'bookings') && Gate::allows('bookings.view') ? route('tenant.bookings.calendar') : null,
        ];
    }

    /**
     * Sprint 122.2: "Bring your customers" — a CSV from Excel, Fresha, Booksy…: checked first (what was recognised, how
     * many, a few examples), then added on confirm.
     */
    public function importCheck(Request $request): JsonResponse
    {
        Gate::authorize('contacts.manage');
        $request->validate(['file' => ['required', 'file', 'max:5120', 'mimes:csv,txt']], ['file.mimes' => 'Save your spreadsheet as CSV first (File → Save as → CSV), then choose it here.']);
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);
        $parsed = ContactImport::parse((string) file_get_contents($file->getRealPath()));
        if ($parsed['rows'] === []) {
            return new JsonResponse(['message' => __('No customers with a phone number or email were found. Check the first row has column names like Name, Mobile and Email.')], 422);
        }
        $token = Str::random(32);
        Cache::put('contact-import:'.$this->context->id().':'.$token, ['rows' => $parsed['rows'], 'from' => mb_substr($file->getClientOriginalName(), 0, 60)], now()->addMinutes(30));

        return new JsonResponse(['token' => $token, 'count' => count($parsed['rows']), 'skipped' => $parsed['skipped'], 'columns' => $parsed['columns'],
            'consent' => count(array_filter($parsed['rows'], fn (array $r) => $r['consent'])), 'examples' => array_slice($parsed['rows'], 0, 5)]);
    }

    public function importConfirm(Request $request): RedirectResponse
    {
        Gate::authorize('contacts.manage');
        $token = (string) $request->validate(['token' => ['required', 'string', 'size:32']])['token'];
        $key = 'contact-import:'.$this->context->id().':'.$token;
        $data = Cache::pull($key);
        if (! is_array($data)) {
            return back()->with('warning', __('That import has expired. Choose the file again.'));
        }
        $done = ContactImport::import($data['rows'], (string) $data['from']);
        $this->audit->record('contacts.imported', 'contact', 'import', ['added' => $done['added'], 'matched' => $done['matched']]);

        return back()->with('status', __(':added customers added, :matched already here (updated).', $done));
    }

    public function update(Request $request, string $contact): RedirectResponse
    {
        Gate::authorize('contacts.manage');
        $c = $this->visible($request)->whereKey($contact)->firstOrFail();
        $d = $request->validate(['name' => ['required', 'string', 'max:160'], 'phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:160'],
            'tags' => ['array', 'max:20'], 'tags.*' => ['string', 'max:40'], 'notes' => ['nullable', 'string', 'max:5000'],
            'birth_month' => ['nullable', 'integer', 'between:1,12', 'required_with:birth_day'], 'birth_day' => ['nullable', 'integer', 'between:1,31', 'required_with:birth_month']]);
        if (isset($d['birth_month']) && ! Birthdays::valid((int) $d['birth_month'], (int) $d['birth_day'])) {
            throw ValidationException::withMessages(['birth_day' => 'That day isn’t in that month.']);
        }
        $c->update(['name' => trim($d['name']), 'phone' => Phone::normalise($d['phone'] ?? null), 'email' => isset($d['email']) ? mb_strtolower($d['email']) : null,
            'tags' => array_values(array_unique(array_map('trim', $d['tags'] ?? []))), 'notes' => $d['notes'] ?? null,
            'birth_month' => $d['birth_month'] ?? null, 'birth_day' => isset($d['birth_month']) ? $d['birth_day'] : null]);
        $this->audit->record('contacts.updated', 'contact', $c->id, []);

        return back()->with('status', 'Contact saved.');
    }

    /** Delete a customer (Sprint 16.6c): hidden everywhere and never messaged; restorable for 30 days, then erased. */
    public function destroy(Request $request, string $contact): RedirectResponse
    {
        Gate::authorize('contacts.manage');
        $c = $this->visible($request)->whereKey($contact)->firstOrFail();
        $c->delete();
        $this->audit->record('contacts.deleted', 'contact', $c->id, ['erase_after_days' => 30]);

        return redirect()->route('tenant.contacts')->with('status', "{$c->name} deleted. Their details are erased after 30 days.")->with('undo', Undo::restore('customers', $c->id)); // 128.4
    }

    public function merge(Request $request, string $contact): RedirectResponse
    {
        Gate::authorize('contacts.manage');
        $keep = $this->visible($request)->whereKey($contact)->firstOrFail();
        $other = $this->visible($request)->whereKey((string) $request->validate(['other' => ['required', 'string']])['other'])->firstOrFail();
        $this->contacts->merge($keep, $other);
        $this->audit->record('contacts.merged', 'contact', $keep->id, ['merged' => $other->id]);

        return back()->with('status', "{$other->name} merged into {$keep->name}. You can split them again from this page.");
    }

    public function split(Request $request, string $contact, string $merged): RedirectResponse
    {
        Gate::authorize('contacts.manage');
        $m = Contact::query()->whereKey($merged)->where('merged_into', $contact)->firstOrFail();
        $this->contacts->split($m);
        $this->audit->record('contacts.split', 'contact', $contact, ['split' => $m->id]);

        return back()->with('status', "{$m->name} is a separate contact again.");
    }

    /**
     * CSV of the contacts this person can see (POPIA: logged). Built before responding: a streamed response would run
     * after the business's database context has ended.
     */
    public function export(Request $request): HttpResponse
    {
        Gate::authorize('contacts.manage');
        $this->audit->record('contacts.exported', 'contact', 'all', []);
        $out = fopen('php://temp', 'r+');
        abort_if($out === false, 500);
        fputcsv($out, ['Name', 'Phone', 'Email', 'Tags', 'Marketing consent', 'Last seen'], escape: '');
        foreach ($this->visible($request)->orderBy('name')->lazy(500) as $c) {
            fputcsv($out, [$c->name, $c->phone, $c->email, implode(', ', $c->tags ?? []), $c->marketing_consent_at?->format('Y-m-d') ?? '', $c->last_seen_at?->format('Y-m-d') ?? ''], escape: '');
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return new HttpResponse($csv, 200, ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="contacts.csv"', 'Cache-Control' => 'no-store']);
    }

    /** @return Builder<Contact> contacts this person may see: not merged away; branch managers only their branches' */
    private function visible(Request $request): Builder
    {
        $limit = app(BranchRestriction::class)->branchRestriction((string) $request->user()?->getAuthIdentifier());

        return Contact::query()->whereNull('merged_into')->when($limit !== null, fn (Builder $b) => $b->whereIn('id',
            DB::connection($this->context->connectionName())->table('contact_links')->whereIn('branch_id', $limit)->select('contact_id')));
    }
}
