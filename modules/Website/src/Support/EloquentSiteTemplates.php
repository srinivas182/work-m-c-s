<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Wurk\Platform\Contracts\StarterBookings;
use Wurk\Website\Contracts\SiteTemplates;
use Wurk\Website\Models\Page;

final readonly class EloquentSiteTemplates implements SiteTemplates
{
    public function __construct(private Templates $templates, private SiteBuilder $builder) {}

    public function catalogue(): array
    {
        return $this->templates->catalogue();
    }

    public function offers(string $categoryKey, string $templateKey): bool
    {
        foreach ($this->catalogue() as $category) {
            if ($category['key'] === $categoryKey) {
                return in_array($templateKey, array_column($category['templates'], 'key'), true);
            }
        }

        return false;
    }

    public function apply(string $templateKey, ?string $style = null, bool $starterBookings = true, bool $servicesOn = true): void
    {
        $this->builder->apply($templateKey, $style);
        // 70: the design's sample services and hours become the business's starting booking setup (only for a business
        // that takes bookings and has none yet); never stops the website being built.
        $published = $starterBookings ? $this->templates->published($templateKey) : null;
        if ($starterBookings && $published !== null && app()->bound(StarterBookings::class)) {
            try {
                $setup = TemplateBooking::for($published['template'], (array) $published['definition']);
                if ($setup['generic']) {
                    return; // a design with no price list of its own: the owner adds their services (nothing invented)
                }
                app(StarterBookings::class)->seed(['mode' => $setup['mode'], 'services' => $setup['services'], 'hours' => $setup['hours'], 'active' => $servicesOn]);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    public function publishAll(string $note): void
    {
        foreach (Page::query()->get() as $page) {
            app(Pages::class)->publish($page, $note, null);
        }
    }
}
