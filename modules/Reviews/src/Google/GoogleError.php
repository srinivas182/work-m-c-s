<?php

declare(strict_types=1);

namespace Wurk\Reviews\Google;

/** Google said no (or couldn't be reached); the message is fit to show the owner. */
final class GoogleError extends \RuntimeException {}
