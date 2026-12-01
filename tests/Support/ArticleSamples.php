<?php

declare(strict_types=1);

namespace Tests\Support;

/** A WURK AI answer in the article format (Sprint 32 tests). */
final class ArticleSamples
{
    public static function json(string $title = 'Cutting no-shows: deposits and reminders'): string
    {
        $p = str_repeat('Ask for a small deposit when people book, and send a reminder the day before on WhatsApp. ', 4);

        return 'Here you go: '.json_encode(['title' => $title, 'description' => 'Fewer empty chairs, without awkward calls.',
            'sections' => [['heading' => 'Why <b>people</b> forget', 'paragraphs' => [$p, $p], 'bullets' => []],
                ['heading' => 'What works', 'paragraphs' => [$p], 'bullets' => ['A 20% deposit', 'A reminder <script>x</script>the day before']]],
            'faq' => [['q' => 'Is a deposit legal?', 'a' => 'Yes, if you say so before they book.'], ['q' => '', 'a' => 'dropped']]]);
    }
}
