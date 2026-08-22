<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Contracts;

use Thecyrilcril\Rekognition\Exceptions\InvalidImage;
use Thecyrilcril\Rekognition\Exceptions\TransportFailed;
use Thecyrilcril\Rekognition\Results\TextVerdict;
use Thecyrilcril\Rekognition\Rules\TextRules;
use Thecyrilcril\Rekognition\Support\ImageSource;

interface AnalyzesText
{
    /**
     * Select a named config profile for this call chain; null restores the
     * built-in defaults. Returns a new instance and never mutates the one
     * held by the container.
     */
    public function profile(?string $name): static;

    /**
     * Per-call rule override, scoped to the returned instance.
     */
    public function with(
        ?float $minConfidence = null,
        ?string $expected = null,
        ?bool $normaliseZeroO = null,
        ?bool $normaliseOneI = null,
        ?bool $normaliseEightB = null,
        ?bool $normaliseCase = null,
        ?bool $normaliseWhitespace = null,
    ): static;

    /**
     * The value the reading must match after normalisation. Shorthand for
     * with(expected: ...).
     */
    public function expect(string $expected): static;

    /**
     * Analyse a local path or an ImageSource and return the verdict.
     *
     * @throws InvalidImage
     * @throws TransportFailed
     */
    public function analyze(ImageSource|string $image): TextVerdict;

    /**
     * The rule set this analyzer will apply, resolved in order:
     * built-in defaults, then the selected profile, then with() overrides.
     * Use it when your own code needs the same thresholds.
     */
    public function rules(): TextRules;
}
