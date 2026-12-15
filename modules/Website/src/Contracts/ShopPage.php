<?php

declare(strict_types=1);

namespace Wurk\Website\Contracts;

/**
 * Sprint 116.1: the website's Shop page (/shop) — every product, kept up to date, in the website's menu. Made the first
 * time the business starts selling online; the owner can still edit or remove it like any page.
 */
interface ShopPage
{
    /** The Shop page's public address while it is live, or null. */
    public function url(): ?string;

    /**
     * Makes the Shop page (or puts it back live) and adds it to the website's menu when there's room.
     *
     * @return array{url: string, created: bool, in_menu: bool}
     */
    public function ensure(?string $by): array;
}
