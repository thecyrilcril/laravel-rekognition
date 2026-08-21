<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Contracts;

interface AnalyzesLabels
{
    /**
     * Select a named config profile for this call chain; null restores the
     * built-in defaults. Returns a new instance and never mutates the one
     * held by the container.
     */
    public function profile(?string $name): static;
}
