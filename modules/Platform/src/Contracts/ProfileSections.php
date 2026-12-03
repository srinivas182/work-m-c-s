<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Sprint 72: where, on the current business's website, each part of its Shop Local profile is edited — the profile is
 * built from the website, so the owner edits one place. Keys: logo, cover, highlights, about, prices, photos, team,
 * faqs, hours, contact, accreditations.
 */
interface ProfileSections
{
    /**
     * Where to edit each part (the editor of the page that has it); null when the website has no such section yet.
     *
     * @return array<string, string|null>
     */
    public function links(): array;

    /** Adds the section to the website (as a draft to fill in and publish) and returns where to edit it; null for an unknown key. */
    public function add(string $key): ?string;
}
