<?php

declare(strict_types=1);

namespace Wurk\Crm\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\ContactRemembered;
use Wurk\Crm\Models\Contact;
use Wurk\Platform\I18n\Locales;
use Wurk\Tenancy\Contracts\TenantContext;

final readonly class Contacts implements ContactBook
{
    public function __construct(private TenantContext $context) {}

    public function link(string $contactId, string $sourceType, string $sourceId, ?string $branchId, string $summary): void
    {
        $db = DB::connection($this->context->connectionName());
        $db->transaction(function () use ($db, $contactId, $sourceType, $sourceId, $branchId, $summary): void {
            $db->table('contact_links')->insert(['tenant_id' => $this->context->id(), 'contact_id' => $contactId, 'original_contact_id' => $contactId, // keyed by the source
                'source_type' => $sourceType, 'source_id' => $sourceId, 'branch_id' => $branchId, 'summary' => mb_substr($summary, 0, 200), 'occurred_at' => now()]);
            event(new ContactRemembered($contactId, false, $sourceType, $sourceId));
        });
    }

    public function erase(string $contactId): void
    {
        $db = DB::connection($this->context->connectionName());
        $db->transaction(function () use ($db, $contactId): void {
            $ids = [$contactId];
            for ($round = 0, $next = [$contactId]; $next !== [] && $round < 5; $round++) { // records merged into them (and into those)
                $next = Contact::withTrashed()->whereIn('merged_into', $next)->pluck('id')->map(fn ($id) => (string) $id)->all();
                $ids = [...$ids, ...$next];
            }
            Contact::withTrashed()->whereIn('id', $ids)->update(['name' => 'Deleted customer', 'phone' => null, 'email' => null, 'tags' => null, 'notes' => null,
                'marketing_consent_at' => null, 'marketing_consent_source' => null]);
            $db->table('contact_links')->where('tenant_id', $this->context->id())->whereIn('contact_id', $ids)->whereIn('source_type', ['form', 'chat'])
                ->update(['summary' => 'Removed at the customer’s request']); // what they wrote to the business
        });
    }

    public function contactFor(string $sourceType, string $sourceId): ?string
    {
        $id = DB::connection($this->context->connectionName())->table('contact_links')
            ->where('tenant_id', $this->context->id())->where('source_type', $sourceType)->where('source_id', $sourceId)->value('contact_id');

        return $id === null ? null : (string) $id;
    }

    /** @param  list<string>  $ids */
    public function names(array $ids): array
    {
        return Contact::query()->whereIn('id', $ids)->pluck('name', 'id')->map(fn ($n) => (string) $n)->all();
    }

    public function remember(string $name, ?string $phone, ?string $email, string $sourceType, string $sourceId, ?string $branchId, string $summary, ?string $consentSource = null): string
    {
        $phone = Phone::normalise($phone);
        $email = $email === null || trim($email) === '' ? null : mb_strtolower(trim($email));
        $db = DB::connection($this->context->connectionName());

        return $db->transaction(function () use ($db, $name, $phone, $email, $sourceType, $sourceId, $branchId, $summary, $consentSource): string {
            $contact = $this->match($phone, $email);
            $created = $contact === null;
            if ($contact === null) {
                $contact = Contact::query()->create(['name' => trim($name) ?: 'Customer', 'phone' => $phone, 'email' => $email]);
            } else { // fill in what was missing; a name, number or email already known is kept
                $contact->fill(array_filter(['phone' => $contact->phone ?? $phone, 'email' => $contact->email ?? $email], fn ($v) => $v !== null));
            }
            // A customer page in their language (24.3 sets this): remember it for their messages, unless already known.
            if (request()->attributes->get('wurk.customer_page') === true && app()->getLocale() !== 'en' && $contact->locale === null) {
                $contact->fill(['locale' => app()->getLocale()]);
            }
            if ($consentSource !== null && $contact->marketing_consent_at === null) {
                $contact->fill(['marketing_consent_at' => now(), 'marketing_consent_source' => $consentSource]);
            }
            $contact->fill(['last_seen_at' => now()])->save();
            $link = ['source_type' => $sourceType, 'source_id' => $sourceId];
            $row = ['tenant_id' => $this->context->id(), 'branch_id' => $branchId, 'summary' => mb_substr($summary, 0, 200)];
            $db->table('contact_links')->where($link)->exists()
                ? $db->table('contact_links')->where($link)->update($row) // already linked: keep its contact and history
                : $db->table('contact_links')->insert([...$link, ...$row, 'contact_id' => $contact->id, 'original_contact_id' => $contact->id, 'occurred_at' => now()]);
            event(new ContactRemembered($contact->id, $created, $sourceType, $sourceId)); // e.g. referral attribution (Sprint 13.2)

            return $contact->id;
        });
    }

    public function locale(?string $phone, ?string $email = null): ?string
    {
        $c = $this->match(Phone::normalise($phone), $email === null || trim($email) === '' ? null : mb_strtolower(trim($email)));

        return $c?->locale !== null && Locales::supported((string) $c->locale) ? (string) $c->locale : null;
    }

    public function setLocale(string $contactId, ?string $locale): void
    {
        Contact::query()->whereKey($contactId)->update(['locale' => $locale !== null && Locales::supported($locale) ? $locale : null]);
    }

    public function profile(string $contactId): ?array
    {
        $c = Contact::query()->find($contactId);

        return $c === null ? null : ['name' => (string) $c->name, 'phone' => $c->phone, 'email' => $c->email, 'tags' => array_values($c->tags ?? []), 'notes' => $c->notes,
            'marketing_consent_at' => $c->marketing_consent_at, 'marketing_consent_source' => $c->marketing_consent_source, 'since' => $c->created_at];
    }

    public function history(string $contactId, array $types, int $limit = 50): array
    {
        return array_values(DB::connection($this->context->connectionName())->table('contact_links')->where('tenant_id', $this->context->id())->where('contact_id', $contactId)
            ->when($types !== [], fn ($q) => $q->whereIn('source_type', $types))->orderByDesc('occurred_at')->limit($limit)->get()
            ->map(fn ($l) => ['type' => (string) $l->source_type, 'summary' => (string) $l->summary, 'at' => CarbonImmutable::parse((string) $l->occurred_at)])->all());
    }

    /** @param  list<string>  $ids */
    public function emails(array $ids): array
    {
        return Contact::query()->whereIn('id', $ids)->whereNotNull('email')->pluck('email', 'id')->map(fn ($e) => (string) $e)->all();
    }

    public function find(?string $phone, ?string $email = null): ?array
    {
        $c = $this->match(Phone::normalise($phone), $email === null || trim($email) === '' ? null : mb_strtolower(trim($email)));

        return $c === null ? null : ['id' => $c->id, 'name' => (string) $c->name, 'phone' => $c->phone, 'email' => $c->email];
    }

    /** Exact phone or email (never fuzzy); merged contacts lead to the one they joined. */
    private function match(?string $phone, ?string $email): ?Contact
    {
        if ($phone === null && $email === null) {
            return null;
        }
        $found = Contact::query()->where(fn ($q) => $q->when($phone !== null, fn ($q) => $q->orWhere('phone', $phone))->when($email !== null, fn ($q) => $q->orWhere('email', $email)))
            ->orderBy('created_at')->first();
        for ($hops = 0; $found !== null && $found->merged_into !== null && $hops < 5; $hops++) {
            $found = Contact::query()->find($found->merged_into);
        }

        return $found;
    }

    /** Merge another contact into this one: its links move here, it points here; nothing is deleted. */
    public function merge(Contact $keep, Contact $other): void
    {
        abort_if($keep->id === $other->id || $other->merged_into !== null, 422);
        DB::connection($this->context->connectionName())->transaction(function () use ($keep, $other): void {
            DB::connection($this->context->connectionName())->table('contact_links')->where('contact_id', $other->id)->update(['contact_id' => $keep->id]);
            $keep->fill(array_filter(['phone' => $keep->phone ?? $other->phone, 'email' => $keep->email ?? $other->email,
                'tags' => array_values(array_unique([...($keep->tags ?? []), ...($other->tags ?? [])])),
                'marketing_consent_at' => $keep->marketing_consent_at ?? $other->marketing_consent_at, 'marketing_consent_source' => $keep->marketing_consent_source ?? $other->marketing_consent_source,
            ], fn ($v) => $v !== null))->save();
            $other->update(['merged_into' => $keep->id]);
        });
    }

    /** Undo a merge: the merged contact gets back exactly the records that were first its own. */
    public function split(Contact $merged): void
    {
        abort_if($merged->merged_into === null, 422);
        DB::connection($this->context->connectionName())->transaction(function () use ($merged): void {
            DB::connection($this->context->connectionName())->table('contact_links')->where('original_contact_id', $merged->id)->update(['contact_id' => $merged->id]);
            $merged->update(['merged_into' => null]);
        });
    }

    public function setBirthday(string $contactId, ?int $month, ?int $day, ?string $consentSource = null): void
    {
        if ($month !== null && ! Birthdays::valid($month, (int) $day)) {
            throw new \InvalidArgumentException('Not a real day of the year.');
        }
        $contact = Contact::query()->find($contactId);
        if ($contact === null) {
            return;
        }
        $contact->fill(['birth_month' => $month, 'birth_day' => $month === null ? null : $day]);
        if ($consentSource !== null && $contact->marketing_consent_at === null) {
            $contact->fill(['marketing_consent_at' => now(), 'marketing_consent_source' => $consentSource]);
        }
        $contact->save();
    }

    public function idsFor(string $sourceType, array $sourceIds): array
    {
        $out = [];
        foreach (array_chunk(array_values(array_unique($sourceIds)), 500) as $chunk) {
            foreach (DB::connection($this->context->connectionName())->table('contact_links')->where('tenant_id', $this->context->id())
                ->where('source_type', $sourceType)->whereIn('source_id', $chunk)->distinct()->pluck('contact_id') as $id) {
                $out[(string) $id] = true;
            }
        }

        return array_keys($out);
    }
}
