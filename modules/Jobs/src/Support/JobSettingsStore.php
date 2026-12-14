<?php

declare(strict_types=1);

namespace Wurk\Jobs\Support;

use Wurk\Jobs\Models\Job;
use Wurk\Jobs\Models\JobSettings;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Whether a business uses job cards, and its stages (Sprint 103). On by default for workshops and trades — the
 * industries where work comes in, gets quoted and is done over hours or days — and one switch away for everyone else.
 */
final readonly class JobSettingsStore
{
    /** Whole industries where jobs are on by default. */
    public const INDUSTRIES = ['car-mechanics', 'car-wash', 'trades-home', 'cleaning'];

    /** Single templates in other industries. */
    public const TEMPLATES = ['alterations-repairs', 'tailor-made-to-measure', 'security-installations', 'transport-couriers-removals'];

    /** The stage keys never change (reports and messages rely on them); each business names them its own way. */
    public const STAGE_KEYS = ['received', 'checking', 'quote', 'in_progress', 'parts', 'ready', 'done'];

    public function __construct(private TenantContext $context, private BusinessFacts $facts) {}

    public function enabled(): bool
    {
        $saved = JobSettings::query()->find($this->context->id())?->enabled;

        return $saved ?? $this->onByDefault();
    }

    /**
     * Sprint 112: whether the business uses jobs — switched on, or already has jobs on its board. One answer for the
     * menu, the website's quote form (W-15: a workshop's form opened no job) and the footer's "Track my job" (W-13).
     */
    public function inUse(): bool
    {
        $settings = JobSettings::query()->find($this->context->id());
        if ($settings?->enabled === false) {
            // Switched off in Job settings stays off — unless jobs were opened after that (113): then it's in use.
            return $settings->updated_at !== null && Job::query()->where('created_at', '>', $settings->updated_at)->exists();
        }

        return $settings?->enabled ?? ($this->onByDefault() || Job::query()->exists());
    }

    /** Sprint 108: whether this business's jobs are at the customer's place (cleaning, trades, security), not brought in. */
    public function onSite(): bool
    {
        return in_array($this->facts->category(), self::ON_SITE, true);
    }

    /** Industries whose jobs are done at the customer's place. */
    public const ON_SITE = ['trades-home', 'cleaning', 'security'];

    public function onByDefault(): bool
    {
        $template = (string) $this->facts->template();

        // Sprint 111: also by the design's own name, for a site whose design came without its industry (a workshop
        // showed "Jobs are switched off" and lost its Jobs link).
        return in_array($this->facts->category(), self::INDUSTRIES, true) || in_array($template, self::TEMPLATES, true)
            || collect(self::TEMPLATE_PREFIXES)->contains(fn (string $p) => str_starts_with($template, $p));
    }

    /** Designs of the job industries, by name (car mechanics, car wash, trades & home, cleaning). */
    public const TEMPLATE_PREFIXES = ['mechanics-', 'carwash-', 'trades-', 'cleaning-'];

    /** @return list<array{key: string, label: string, tell: bool}> */
    public function stages(): array
    {
        $saved = JobSettings::query()->find($this->context->id())?->stages;
        $defaults = self::defaults($this->facts->category());
        if (! is_array($saved)) {
            return $defaults;
        }
        $byKey = [];
        foreach ($saved as $s) {
            if (is_array($s) && isset($s['key']) && in_array($s['key'], self::STAGE_KEYS, true)) {
                $byKey[$s['key']] = $s;
            }
        }

        return array_map(fn (array $d) => [
            'key' => $d['key'],
            'label' => trim((string) ($byKey[$d['key']]['label'] ?? '')) ?: $d['label'],
            'tell' => isset($byKey[$d['key']]['tell']) ? (bool) $byKey[$d['key']]['tell'] : $d['tell'],
        ], $defaults);
    }

    /** @return array{key: string, label: string, tell: bool} */
    public function stage(string $key): array
    {
        foreach ($this->stages() as $s) {
            if ($s['key'] === $key) {
                return $s;
            }
        }

        return ['key' => $key, 'label' => $key, 'tell' => false];
    }

    /**
     * @param  list<array{key: string, label?: string|null, tell?: bool|null}>  $stages
     */
    public function save(?bool $enabled, array $stages): void
    {
        JobSettings::query()->updateOrCreate(['tenant_id' => $this->context->id()], [
            'enabled' => $enabled,
            'stages' => array_values(array_filter(array_map(fn ($s) => in_array($s['key'] ?? null, self::STAGE_KEYS, true)
                ? ['key' => $s['key'], 'label' => mb_substr(trim((string) ($s['label'] ?? '')), 0, 40), 'tell' => (bool) ($s['tell'] ?? false)] : null, $stages))),
        ]);
    }

    /**
     * The stages in words the industry uses. "Tell" stages message the customer when the job reaches them.
     *
     * @return list<array{key: string, label: string, tell: bool}>
     */
    public static function defaults(?string $category): array
    {
        $workshop = in_array($category, ['car-mechanics', 'car-wash'], true);
        $onSite = in_array($category, self::ON_SITE, true);

        return [
            ['key' => 'received', 'label' => $onSite ? 'Request received' : 'Booked in', 'tell' => true],
            ['key' => 'checking', 'label' => $workshop ? 'Being checked' : ($onSite ? 'Visit booked' : 'Being checked'), 'tell' => $onSite],
            ['key' => 'quote', 'label' => 'Waiting for your OK', 'tell' => false], // the quote message itself tells them
            ['key' => 'in_progress', 'label' => $workshop ? 'Being worked on' : 'Work under way', 'tell' => true],
            ['key' => 'parts', 'label' => 'Waiting for parts', 'tell' => true],
            ['key' => 'ready', 'label' => $workshop ? 'Ready for collection' : ($onSite ? 'Finished' : 'Ready'), 'tell' => true],
            ['key' => 'done', 'label' => $onSite ? 'Done' : 'Collected', 'tell' => false],
        ];
    }
}
