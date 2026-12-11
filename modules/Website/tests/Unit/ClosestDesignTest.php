<?php

declare(strict_types=1);

use Wurk\Website\Setup\WebsiteSetupStep;

// Sprint 112 (S-02): setting up by talking picks the design closest to what the owner does, not always the first.
it('picks the design that matches what the owner said they do, and the first one when nothing does', function () {
    $designs = [
        ['key' => 'salon-hair-braids', 'name' => 'Hair & braids salon', 'description' => 'Signature: braids and natural hair'],
        ['key' => 'salon-nails-lashes-barbers', 'name' => 'Nails, lashes & barbers', 'description' => 'nail bars, lash studios and grooming'],
        ['key' => 'beauty-makeup-bridal', 'name' => 'Makeup & bridal beauty', 'description' => 'bridal artistry'],
    ];
    expect(WebsiteSetupStep::closest($designs, ['what' => 'A nail bar', 'services' => [['name' => 'Gel nails'], ['name' => 'Lash lift']]])['key'])->toBe('salon-nails-lashes-barbers')
        ->and(WebsiteSetupStep::closest($designs, ['what' => 'Kids parties', 'services' => []])['key'])->toBe('salon-hair-braids') // nothing matches: the first
        ->and(WebsiteSetupStep::closest($designs, ['what' => 'Bridal makeup artist', 'services' => []])['key'])->toBe('beauty-makeup-bridal');
});
