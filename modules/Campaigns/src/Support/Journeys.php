<?php

declare(strict_types=1);

namespace Wurk\Campaigns\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Wurk\Platform\Contracts\AudienceFilters;
use Wurk\Platform\Contracts\AudienceSegments;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sprint 119.3: ready-made journeys — switch one on, and each morning WURK sends its message to the customers it fits
 * (only those who agreed to marketing), each customer at most once in the journey's quiet period. Every run is a
 * normal campaign, so its opens, clicks and sales show in Campaigns.
 */
final readonly class Journeys
{
    /** key => what it is, who it's for, how often one customer may get it (days), and the starting message. */
    public const JOURNEYS = [
        'win_back' => ['name' => 'Win back', 'about' => 'Customers who haven’t been back for a while (you choose how long).', 'quiet' => 180, 'days' => 60,
            'subject' => 'We miss you, {first_name}', 'body' => "Hi {first_name},\n\nIt’s been a while — we’d love to see you again. Book or order online any time.\n\nSee you soon!"],
        'due_back' => ['name' => 'Time to rebook', 'about' => 'Customers whose usual visit is due (from how often they come).', 'quiet' => 30, 'days' => null,
            'subject' => 'Time for your next visit, {first_name}?', 'body' => "Hi {first_name},\n\nIt’s about time for your next visit. Book online in a minute — we’ll keep a spot for you.\n\nSee you soon!"],
        'birthday' => ['name' => 'Birthday treat', 'about' => 'Customers with a birthday in the next 7 days (when they told you their birthday).', 'quiet' => 300, 'days' => null,
            'subject' => 'Happy birthday, {first_name}!', 'body' => "Happy birthday, {first_name}!\n\nTo celebrate, here’s a treat from us on your next visit. Show this message when you come in.\n\nEnjoy your day!"],
    ];

    public function __construct(private TenantContext $context, private CampaignSender $sender) {}

    /** @return list<array<string, mixed>> each journey with its settings, whether it fits this business, and its last run */
    public function all(): array
    {
        $saved = $this->db()->table('campaign_journeys')->where('tenant_id', $this->context->id())->get()->keyBy('key');
        $out = [];
        foreach (self::JOURNEYS as $key => $j) {
            $s = $saved[$key] ?? null;
            $last = $this->db()->table('journey_sends')->where('tenant_id', $this->context->id())->where('journey', $key)->max('sent_at');
            $out[] = ['key' => $key, 'name' => __($j['name']), 'about' => __($j['about']), 'fits' => $this->candidates($key, $j['days']) !== null,
                'on' => (bool) ($s->on ?? false), 'channel' => (string) ($s->channel ?? 'email'), 'subject' => (string) ($s->subject ?? __($j['subject'])),
                'body' => (string) ($s->body ?? __($j['body'])), 'days' => $s->days ?? $j['days'],
                'reached' => $this->db()->table('journey_sends')->where('tenant_id', $this->context->id())->where('journey', $key)->count(),
                'last' => $last === null ? null : (string) $last];
        }

        return $out;
    }

    /** @param array{on: bool, channel: string, subject?: string|null, body: string, days?: int|null} $d */
    public function save(string $key, array $d): void
    {
        $this->db()->table('campaign_journeys')->updateOrInsert(['tenant_id' => $this->context->id(), 'key' => $key], [
            'on' => $d['on'], 'channel' => $d['channel'], 'subject' => $d['subject'] ?? null, 'body' => $d['body'],
            'days' => self::JOURNEYS[$key]['days'] === null ? null : max(14, min(730, (int) ($d['days'] ?? self::JOURNEYS[$key]['days']))),
            'updated_at' => now(), 'created_at' => now(),
        ]);
    }

    /** Sprint 145: every journey on, by email, with the wording the owner already has (or WURK's). */
    public function enableAll(): void
    {
        foreach ($this->all() as $j) {
            if (! $j['on']) {
                $this->save((string) $j['key'], ['on' => true, 'channel' => (string) $j['channel'], 'subject' => (string) $j['subject'], 'body' => (string) $j['body'], 'days' => $j['days'] === null ? null : (int) $j['days']]);
            }
        }
    }

    /** Today's run for this business: one campaign per journey that's on and has someone new to reach. Returns how many customers. */
    public function run(): int
    {
        $n = 0;
        foreach ($this->db()->table('campaign_journeys')->where('tenant_id', $this->context->id())->where('on', true)->get() as $j) {
            $def = self::JOURNEYS[(string) $j->key] ?? null;
            $ids = $def === null ? null : $this->candidates((string) $j->key, $j->days === null ? $def['days'] : (int) $j->days);
            if ($ids === null || $ids === []) {
                continue;
            }
            $recent = $this->db()->table('journey_sends')->where('tenant_id', $this->context->id())->where('journey', $j->key)
                ->where('sent_at', '>=', now()->subDays($def['quiet']))->pluck('contact_id')->map(fn ($id) => (string) $id)->all();
            $ids = array_values(array_diff($ids, $recent));
            $reachable = array_column($this->sender->recipients((string) $j->channel, 'list', null, ['ids' => $ids]), 'id');
            if ($reachable === []) {
                continue;
            }
            $campaign = (string) Str::ulid();
            $this->db()->table('campaigns')->insert(['id' => $campaign, 'tenant_id' => $this->context->id(), 'name' => __($def['name']).' · '.now()->format('j M'),
                'channel' => $j->channel, 'segment' => 'list', 'rules' => json_encode(['ids' => $reachable]), 'subject' => $j->subject, 'body' => $j->body,
                'status' => 'draft', 'created_by' => null, 'created_at' => now(), 'updated_at' => now()]);
            try {
                $this->sender->send($campaign);
            } catch (\DomainException $e) {
                // Never quietly: the owner hears why (e.g. not enough credits for SMS), and the draft waits in Campaigns.
                app(PushNotifications::class)->notify('campaign', __(':name didn’t send', ['name' => __($def['name'])]), $e->getMessage(),
                    'https://'.config('wurk.domains.app').'/'.$this->context->current()->handle().'/campaigns/'.$campaign, 'campaigns.manage');

                continue;
            }
            $this->db()->table('journey_sends')->insert(array_map(fn (string $id) => ['id' => (string) Str::ulid(), 'tenant_id' => $this->context->id(),
                'journey' => $j->key, 'contact_id' => $id, 'campaign_id' => $campaign, 'sent_at' => now()], $reachable));
            $n += count($reachable);
        }

        return $n;
    }

    /** @return list<string>|null the customers a journey fits now (null when it doesn't apply to this business) */
    private function candidates(string $key, ?int $days): ?array
    {
        return match ($key) {
            'win_back' => app(AudienceFilters::class)->contacts([['key' => 'not_seen', 'value' => (string) ($days ?? 60)]]),
            'due_back', 'birthday' => app(AudienceSegments::class)->contacts($key === 'due_back' ? 'due_back' : 'birthdays'),
            default => null,
        };
    }

    private function db(): Connection
    {
        return DB::connection($this->context->connectionName());
    }
}
