<?php

declare(strict_types=1);

namespace Wurk\Website\Contracts;

/** What signup may ask the website module: which templates are offered, and apply one. */
interface SiteTemplates
{
    /**
     * The categories with published designs, each design with its main colour and first photo (signup's cards, 27.3).
     *
     * @return list<array{key: string, name: string, description: string|null, icon: string, templates: list<array{key: string, name: string, description: string|null, colour: string|null, image: string|null}>}>
     */
    public function catalogue(): array;

    public function offers(string $categoryKey, string $templateKey): bool;

    /** Builds the current business's site from the template (run inside its tenant context), in one of its styles (20.1). */
    /**
     * Builds the business's website from a design. With `$starterBookings` (70), the design's sample services and hours
     * become its starting booking setup — off when the owner has named their own services (setting up by talking).
     * With `$servicesOn` false (Sprint 97: a site that goes live at sign-up) those services are added switched off,
     * so the design's example prices are never shown until the owner has checked them.
     */
    public function apply(string $templateKey, ?string $style = null, bool $starterBookings = true, bool $servicesOn = true): void;

    /** Publishes every page of the current business's site at once (an agent's demo — 14.8; a new business — 97). */
    public function publishAll(string $note): void;
}
