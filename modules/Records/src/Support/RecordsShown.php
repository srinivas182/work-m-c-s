<?php

declare(strict_types=1);

namespace Wurk\Records\Support;

use Throwable;
use Wurk\Bookings\Contracts\HealthPracticeStatus;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Records\Models\Patient;

/**
 * Sprint 111: Patient records only in the menu of a health or wellness practice (or one that keeps records already) —
 * not a salon's or a shop's.
 */
final readonly class RecordsShown
{
    public const INDUSTRIES = ['health', 'fitness', 'spa-wellness'];

    public function __construct(private BusinessFacts $facts) {}

    public function __invoke(): bool
    {
        try {
            return in_array($this->facts->category(), self::INDUSTRIES, true)
                || (app()->bound(HealthPracticeStatus::class) && app(HealthPracticeStatus::class)->on())
                || Patient::query()->exists();
        } catch (Throwable) {
            return true;
        }
    }
}
