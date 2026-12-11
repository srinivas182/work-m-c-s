<?php

declare(strict_types=1);

namespace Wurk\Bookings\Support;

use DomainException;

/** Sprint 112: the coupon on a booking can't be used ("You've already used that code") — the time itself is fine. */
final class CouponRefused extends DomainException {}
