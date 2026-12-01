<?php

declare(strict_types=1);

namespace Wurk\Counter\Drivers;

use RuntimeException;

/** The provider couldn't make the QR code; the message is safe to show the business. */
final class QrProviderError extends RuntimeException {}
