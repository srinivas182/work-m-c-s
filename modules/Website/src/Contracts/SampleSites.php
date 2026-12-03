<?php

declare(strict_types=1);

namespace Wurk\Website\Contracts;

/** A website from one of WURK's designs, published, for a sample business (Sprint 67: the directory's samples). */
interface SampleSites
{
    /** Inside the business's context: applies the design and publishes every page, unless the home page is already live. */
    public function publish(string $design): void;
}
