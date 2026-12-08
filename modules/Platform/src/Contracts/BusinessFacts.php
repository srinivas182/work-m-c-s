<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * What the current business's published website says about it (Sprint 31: compared with its Google listing). Only
 * what the owner has published; hours only once confirmed (Mon–Sun, empty times when closed).
 */
interface BusinessFacts
{
    /**
     * @return array{name: string, description: string, image: string|null, contact: array{address: string, phone: string, whatsapp: string, email: string},
     *   hours: list<array{opens: string, closes: string}>|null, services: list<array{name: string, description: string, price: int, from: bool}>,
     *   pages: list<array{title: string, path: string, description: string|null, lastmod: string|null}>,
     *   logo?: string|null, gallery?: list<string>, book_path?: string|null, profile?: array<string, mixed>}  70: the logo, photos and booking page,
     *   for Shop Local; 71: profile — what the website says about the business (highlights, main button, story, offer, team, …)
     */
    public function collect(): array;

    /** The kind of business its website was set up as (a design category key, e.g. "salon-beauty"), or null (Sprint 34). */
    public function category(): ?string;

    /** The design (template) its website was built from, e.g. "salon-hair-braids", or null (Sprint 102: owners' ideas). */
    public function template(): ?string;
}
