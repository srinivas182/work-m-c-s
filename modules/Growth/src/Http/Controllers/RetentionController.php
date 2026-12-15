<?php

declare(strict_types=1);

namespace Wurk\Growth\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Platform\Contracts\RetentionTools;

/** Sprint 121.1: "Bring customers back" — every way to keep customers coming, on one page, with what's on and what to try. */
final readonly class RetentionController
{
    public function __invoke(RetentionTools $tools, BusinessFacts $facts): Response
    {
        return Inertia::render('Growth::Retention', ['tools' => $tools->all($facts->category())]);
    }
}
