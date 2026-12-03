<?php

declare(strict_types=1);

use Wurk\Website\Support\SiteBuilder;

/* Sprint 71: a design's search title with a long business name filled in still fits (70 characters; MySQL refused it). */

it('keeps a filled-in search title within its limit, at a word', function () {
    $title = 'Dentist — family, cosmetic and emergency dentistry | Smile Dental Practice';
    $fit = SiteBuilder::fit($title, 70);
    expect(mb_strlen((string) $fit))->toBeLessThanOrEqual(70)
        ->and($fit)->toBe('Dentist — family, cosmetic and emergency dentistry | Smile Dental')
        ->and(SiteBuilder::fit('Short', 70))->toBe('Short')
        ->and(SiteBuilder::fit(null, 70))->toBeNull();
});
