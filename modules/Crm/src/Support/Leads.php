<?php

declare(strict_types=1);

namespace Wurk\Crm\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Wurk\Crm\Contracts\LeadBook;
use Wurk\Crm\Models\Lead;
use Wurk\Crm\Models\Pipeline;
use Wurk\Crm\Models\Stage;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Tenancy\Contracts\TenantContext;

final readonly class Leads implements LeadBook
{
    /** The pipeline every business starts with (stages can be renamed, added and reordered). */
    public const DEFAULT_STAGES = [['New', 'open'], ['Contacted', 'open'], ['Quoted', 'open'], ['Won', 'won'], ['Lost', 'lost']];

    /** Sprint 118.1: stages in the words each kind of business uses (by its website's industry). */
    public const INDUSTRY_STAGES = [
        'quotes' => [['New enquiry', 'open'], ['Quote sent', 'open'], ['Following up', 'open'], ['Accepted', 'won'], ['Not going ahead', 'lost']],
        'appointments' => [['New enquiry', 'open'], ['Replied', 'open'], ['Booked', 'won'], ['Didn’t book', 'lost']],
        'enrolment' => [['New enquiry', 'open'], ['Info sent', 'open'], ['Visit or trial', 'open'], ['Enrolled', 'won'], ['Didn’t enrol', 'lost']],
        'property' => [['New enquiry', 'open'], ['Viewing booked', 'open'], ['Offer made', 'open'], ['Sold or let', 'won'], ['Lost', 'lost']],
        'events' => [['New enquiry', 'open'], ['Quote sent', 'open'], ['Date held', 'open'], ['Deposit paid', 'won'], ['Not going ahead', 'lost']],
    ];

    /** Which stage set each website industry uses; others keep the general one. */
    private const INDUSTRY_KIND = [
        'car-mechanics' => 'quotes', 'car-wash' => 'quotes', 'trades-home' => 'quotes', 'cleaning' => 'quotes', 'security' => 'quotes',
        'transport-logistics' => 'quotes', 'professional-services' => 'quotes', 'legal-accounting' => 'quotes', 'tailoring-fashion' => 'quotes', 'agriculture' => 'quotes',
        'salon-beauty' => 'appointments', 'barbershop' => 'appointments', 'spa-wellness' => 'appointments', 'health' => 'appointments', 'fitness' => 'appointments',
        'education-training' => 'enrolment', 'school' => 'enrolment',
        'real-estate' => 'property',
        'catering' => 'events', 'events-creative' => 'events', 'hospitality' => 'events', 'funeral-services' => 'events',
    ];

    /** @return list<array{0: string, 1: string}> the stages suggested for an industry (the general ones when unknown) */
    public static function suggestedStages(?string $category): array
    {
        $kind = self::INDUSTRY_KIND[(string) $category] ?? null;

        return $kind === null ? self::DEFAULT_STAGES : self::INDUSTRY_STAGES[$kind];
    }

    public function __construct(private TenantContext $context) {}

    /** The business's first pipeline, created with the default stages the first time it's needed. */
    public function pipeline(): Pipeline
    {
        $p = Pipeline::query()->orderBy('position')->first();
        if ($p !== null) {
            return $p;
        }
        $p = Pipeline::query()->create(['name' => 'Sales', 'position' => 0]);
        foreach (self::suggestedStages(app(BusinessFacts::class)->category()) as $i => [$name, $kind]) { // 118.1: the industry's words
            Stage::query()->create(['pipeline_id' => $p->id, 'name' => $name, 'kind' => $kind, 'position' => $i]);
        }

        return $p;
    }

    public function open(string $contactId, string $title, string $source, ?int $valueCents = null, ?string $branchId = null, ?string $note = null): string
    {
        $p = $this->pipeline();
        $first = Stage::query()->where('pipeline_id', $p->id)->orderBy('position')->firstOrFail();
        $lead = Lead::query()->create(['contact_id' => $contactId, 'pipeline_id' => $p->id, 'stage_id' => $first->id, 'title' => mb_substr($title, 0, 160),
            'value_cents' => $valueCents, 'source' => $source, 'branch_id' => $branchId]);
        $this->log($lead, 'created', $note, null);

        return $lead->id;
    }

    /** Move a lead to a stage of its pipeline; won or lost stages close it, open ones reopen it. */
    public function enquiry(string $contactId, string $title, string $source, ?string $note = null): string
    {
        $open = Lead::query()->withoutGlobalScopes()->where('contact_id', $contactId)->whereNull('closed_at')->latest('updated_at')->first();
        if ($open === null) {
            return $this->open($contactId, $title, $source, null, null, $note);
        }
        $this->log($open, 'enquiry', trim(self::SOURCES[$source] ?? $source).($note !== null && $note !== '' ? ': '.$note : ''), null);
        $open->touch();

        return $open->id;
    }

    /** Reasons a lead didn't go ahead (118.3), in the owner's words. */
    public const LOST_REASONS = ['price' => 'Price', 'timing' => 'Timing', 'elsewhere' => 'Went elsewhere', 'no_reply' => 'Stopped replying', 'not_a_fit' => 'Not something we do', 'other' => 'Something else'];

    /** Where enquiries come from, in the owner's words (118.2). */
    public const SOURCES = ['chat' => 'Website chat', 'form' => 'Website form', 'quote' => 'Quote request', 'whatsapp' => 'WhatsApp', 'call' => 'Phone call', 'manual' => 'Added by hand'];

    public function move(Lead $lead, string $stageId, ?string $by): void
    {
        $to = Stage::query()->where('pipeline_id', $lead->pipeline_id)->whereKey($stageId)->firstOrFail();
        if ($to->id === $lead->stage_id) {
            return;
        }
        $lead->update(['stage_id' => $to->id, 'closed_at' => $to->kind === 'open' ? null : ($lead->closed_at ?? now())]);
        $this->log($lead, 'moved', $to->name, $by);
    }

    public function assign(Lead $lead, ?string $memberId, ?string $name, ?string $by): void
    {
        $lead->update(['assigned_to' => $memberId]);
        $this->log($lead, 'assigned', $name ?? 'No one', $by);
    }

    public function followUp(Lead $lead, ?string $at, ?string $by): void
    {
        $lead->update(['follow_up_at' => $at, 'reminded_at' => null]); // a new date gets its own reminder
        $this->log($lead, 'follow_up', $at, $by);
    }

    /** Sprint 118.3: why a lead didn't go ahead ("Price", "Price: found it cheaper"). */
    public function lostReason(Lead $lead, string $reason, ?string $detail, ?string $by): void
    {
        $label = self::LOST_REASONS[$reason] ?? $reason;
        $this->log($lead, 'lost_reason', $label.($detail !== null && $detail !== '' ? ': '.$detail : ''), $by);
    }

    public function note(Lead $lead, string $text, ?string $by): void
    {
        $this->log($lead, 'note', $text, $by);
        $lead->touch();
    }

    private function log(Lead $lead, string $event, ?string $detail, ?string $by): void
    {
        DB::connection($this->context->connectionName())->table('lead_events')->insert([
            'id' => (string) Str::ulid(), 'tenant_id' => $this->context->id(), 'lead_id' => $lead->id, 'event' => $event,
            'detail' => $detail === null ? null : mb_substr($detail, 0, 1000), 'by' => $by, 'at' => now(),
        ]);
    }
}
