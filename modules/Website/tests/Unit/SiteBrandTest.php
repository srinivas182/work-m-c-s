<?php

declare(strict_types=1);

use Wurk\Website\Support\SiteBrand;

// 125.6: the text on a business's colour bar is whichever of white or near-black reads better on it.
it('picks readable text for the business’s colour', function () {
    expect(SiteBrand::readableOn('#1b1640'))->toBe('#ffffff')
        ->and(SiteBrand::readableOn('#ffffff'))->toBe('#14121f')
        ->and(SiteBrand::readableOn('#facc15'))->toBe('#14121f') // a yellow brand
        ->and(SiteBrand::readableOn('#6d4aff'))->toBe('#ffffff');
});
