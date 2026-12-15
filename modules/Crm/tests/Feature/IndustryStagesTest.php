<?php

declare(strict_types=1);

use Wurk\Crm\Support\Leads;

/* Sprint 118.1: a new business's lead stages come in the words its kind of business uses. */

it('suggests stages in the industry’s own words, and the general ones otherwise', function () {
    $names = fn (?string $category) => array_column(Leads::suggestedStages($category), 0);
    expect($names('car-mechanics'))->toBe(['New enquiry', 'Quote sent', 'Following up', 'Accepted', 'Not going ahead'])
        ->and($names('salon-beauty'))->toBe(['New enquiry', 'Replied', 'Booked', 'Didn’t book'])
        ->and($names('school'))->toContain('Enrolled')
        ->and($names(null))->toBe(['New', 'Contacted', 'Quoted', 'Won', 'Lost']);
    foreach (Leads::INDUSTRY_STAGES as $stages) {
        $kinds = array_column($stages, 1);
        expect($kinds)->toContain('open')->toContain('won')->toContain('lost'); // every set can be won and lost
    }
});
