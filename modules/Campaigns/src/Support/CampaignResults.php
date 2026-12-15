<?php

declare(strict_types=1);

namespace Wurk\Campaigns\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Wurk\Crm\Contracts\Takings;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sprint 119.4: what a campaign brought, in rands — the customers it reached who booked, ordered or bought within
 * two weeks of it, and what they paid (net of refunds). Coupons aren't needed for this; a coupon's sales are counted too.
 */
final readonly class CampaignResults
{
    public const WINDOW_DAYS = 14;

    private const PAID = ['booking', 'class', 'order', 'sale'];

    public function __construct(private TenantContext $context) {}

    /** @return array{back: int, cents: int} customers who came back, and what they paid */
    public function forCampaign(string $campaignId, ?string $sentAt): array
    {
        if ($sentAt === null) {
            return ['back' => 0, 'cents' => 0];
        }
        $from = CarbonImmutable::parse($sentAt);
        $ids = $this->db()->table('campaign_messages')->where('tenant_id', $this->context->id())->where('campaign_id', $campaignId)
            ->where('status', 'sent')->pluck('contact_id')->map(fn ($id) => (string) $id)->values()->all();

        return $this->cameBack(array_values($ids), $from, $from->addDays(self::WINDOW_DAYS));
    }

    /**
     * Every campaign (and journey) sent in a period: customers who came back within two weeks, and what they paid.
     *
     * @return array{back: int, cents: int}
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $back = 0;
        $cents = 0;
        foreach ($this->db()->table('campaigns')->where('tenant_id', $this->context->id())->whereNotNull('sent_at')
            ->where('sent_at', '>=', $from->toDateTimeString())->where('sent_at', '<', $to->toDateTimeString())->get(['id', 'sent_at']) as $c) {
            $r = $this->forCampaign((string) $c->id, (string) $c->sent_at);
            $back += $r['back'];
            $cents += $r['cents'];
        }

        return ['back' => $back, 'cents' => $cents];
    }

    /**
     * @param  list<string>  $contactIds
     * @return array{back: int, cents: int}
     */
    private function cameBack(array $contactIds, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $back = [];
        $sources = [];
        foreach (array_chunk($contactIds, 500) as $chunk) {
            foreach ($this->db()->table('contact_links')->where('tenant_id', $this->context->id())->whereIn('contact_id', $chunk)->whereIn('source_type', self::PAID)
                ->where('occurred_at', '>=', $from->toDateTimeString())->where('occurred_at', '<', $to->toDateTimeString())->get(['contact_id', 'source_type', 'source_id']) as $l) {
                $back[(string) $l->contact_id] = true;
                $sources[] = [(string) $l->source_type, (string) $l->source_id];
            }
        }

        return ['back' => count($back), 'cents' => $sources === [] ? 0 : app(Takings::class)->paidFor($sources)];
    }

    private function db(): Connection
    {
        return DB::connection($this->context->connectionName());
    }
}
