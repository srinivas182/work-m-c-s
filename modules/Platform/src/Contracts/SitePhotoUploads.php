<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * A photo added to the business's website photos from outside the editor (Sprint 88: sent to WURK's WhatsApp number),
 * described by WURK AI so Ask WURK can place it. Runs inside the business, for a person who may edit the website.
 */
interface SitePhotoUploads
{
    /**
     * @return array{alt: string}
     *
     * @throws AssistantRefused when this person can't edit the website, or the photo can't be used
     */
    public function add(string $contents, string $mime, string $identityId, string $caption = ''): array;
}
