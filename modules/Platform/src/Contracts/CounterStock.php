<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Sprint 109: products sold at the counter (Sell → Record sale) come off the shop's stock, like an online order.
 * Offered by the shop; without it, a sale is an amount only.
 */
interface CounterStock
{
    /**
     * What can be sold at a branch: each product option, its price there and what's in stock (null = not counted).
     *
     * @return list<array{id: string, name: string, price_cents: int, stock: int|null}>
     */
    public function items(?string $branchId): array;

    /**
     * Take what was sold off the branch's stock (all or nothing).
     *
     * @param  list<array{id: string, quantity: int}>  $lines
     * @return list<array{id: string, name: string, quantity: int, price_cents: int}> the lines as sold
     *
     * @throws \DomainException not enough of something (the message names it)
     */
    public function sell(array $lines, ?string $branchId): array;

    /**
     * Put sold items back (a declined or refunded sale).
     *
     * @param  list<array{id: string, quantity: int}>  $lines
     */
    public function putBack(array $lines, ?string $branchId): void;
}
