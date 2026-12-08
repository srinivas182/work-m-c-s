<?php

declare(strict_types=1);

namespace Wurk\Ideas\Support;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Wurk\Ideas\Models\Idea;

/** Sprint 102: compares a new idea with what's already asked for or built, after the owner has their thank-you. */
final class MatchIdea implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 2;

    public function __construct(public readonly string $ideaId) {}

    public function handle(IdeaMatcher $matcher): void
    {
        $idea = Idea::query()->find($this->ideaId);
        if ($idea !== null) {
            $matcher->handle($idea);
        }
    }
}
