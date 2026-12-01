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
    public function apply(string $templateKey, ?string $style = null): void;

    /** Publishes every page of the current business's site at once (an agent's demo — Sprint 14.8). */
    public function publishAll(string $note): void;
}
