<?php

declare(strict_types=1);

use Wurk\Website\Console\RetireSampleClaimsCommand;

// Sprint 113 (S-02, T-03): old design claims leave existing sites; on-site quote forms ask for the street address.
it('replaces whole sample claims only, and adds the street address before the suburb once', function () {
    $page = ['blocks' => [
        ['type' => 'Hero', 'props' => ['facts' => [['text' => 'Open Saturdays from 07:00'], ['text' => 'Open Saturdays from 07:00 and Sundays']]]],
        ['type' => 'QuoteForm', 'props' => ['questions' => [['label' => 'Suburb', 'type' => 'short', 'choices' => '', 'required' => 'yes']]]],
    ]];
    $fixed = json_decode((string) RetireSampleClaimsCommand::fix((string) json_encode($page), true), true);
    expect($fixed['blocks'][0]['props']['facts'][0]['text'])->toBe('Open on Saturdays — see our hours')
        ->and($fixed['blocks'][0]['props']['facts'][1]['text'])->toBe('Open Saturdays from 07:00 and Sundays') // the owner's own wording stays
        ->and(array_column($fixed['blocks'][1]['props']['questions'], 'label'))->toBe(['Street address', 'Suburb'])
        ->and(RetireSampleClaimsCommand::fix((string) json_encode($fixed), true))->toBeNull() // nothing left to do
        ->and(json_decode((string) RetireSampleClaimsCommand::fix((string) json_encode($page), false), true)['blocks'][1]['props']['questions'])->toHaveCount(1); // not an on-site business
});
