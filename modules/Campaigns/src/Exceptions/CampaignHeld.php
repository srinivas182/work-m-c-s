<?php

declare(strict_types=1);

namespace Wurk\Campaigns\Exceptions;

/** Sprint 130: a new business's first big campaign waits for WURK's check; it sends by itself once approved. */
final class CampaignHeld extends \DomainException
{
    public function __construct(public readonly int $recipients)
    {
        parent::__construct('This is your first big campaign, so WURK checks it before it goes out — usually within a few working hours. It sends by itself once it’s approved, and you’ll get a notification.');
    }
}
