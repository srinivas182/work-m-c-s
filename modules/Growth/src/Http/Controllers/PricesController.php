<?php

declare(strict_types=1);

namespace Wurk\Growth\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Wurk\Marketing\Contracts\NearbyPrices;

/** Reports → Prices near you (Sprint 39): the business's prices next to the range similar businesses publish. */
final readonly class PricesController
{
    public function show(NearbyPrices $prices): Response
    {
        return Inertia::render('Growth::Prices', ['compared' => $prices->compare(), 'minOthers' => NearbyPrices::MIN_OTHERS]);
    }
}
