<?php

declare(strict_types=1);

namespace Wurk\Identity\Contracts;

/** Sprint 113 (E-06): a code channel that can say whether it can reach anyone right now (texts need a provider). */
interface OtpChannelStatus
{
    public function available(): bool;
}
