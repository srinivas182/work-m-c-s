<?php

declare(strict_types=1);

use Tests\Support\ArticleSamples;
use Wurk\Platform\Support\ArticleText;

/* Sprint 32: articles are kept and shown as plain text — never HTML. */

it('turns WURK AI’s answer into a clean article and refuses a thin one', function () {
    $a = ArticleText::fromAi(ArticleSamples::json());
    expect($a['title'])->toBe('Cutting no-shows: deposits and reminders')
        ->and($a['body'])->toContain('## Why people forget')->toContain('- A reminder xthe day before')->not->toContain('<')
        ->and($a['faq'])->toHaveCount(1);
    expect(ArticleText::fromAi('{"title": "Short", "sections": [{"heading": "x", "paragraphs": ["too short"]}]}'))->toBeNull()
        ->and(ArticleText::fromAi('not json'))->toBeNull();
});

it('reads the plain-text format into headings, paragraphs and lists', function () {
    expect(ArticleText::blocks("## One\nFirst line\nsame paragraph\n\n- a\n- b\n\n<i>Plain</i>"))->toBe([
        ['type' => 'heading', 'text' => 'One'], ['type' => 'paragraph', 'text' => 'First line same paragraph'],
        ['type' => 'list', 'items' => ['a', 'b']], ['type' => 'paragraph', 'text' => 'Plain'],
    ])->and(ArticleText::slug('Braids that last — 5 tips!'))->toBe('braids-that-last-5-tips');
});
