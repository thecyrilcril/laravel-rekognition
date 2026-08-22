<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Contracts;

use Thecyrilcril\Rekognition\Exceptions\InvalidImage;
use Thecyrilcril\Rekognition\Exceptions\TransportFailed;
use Thecyrilcril\Rekognition\Results\LabelVerdict;
use Thecyrilcril\Rekognition\Rules\LabelRules;
use Thecyrilcril\Rekognition\Support\ImageSource;

interface AnalyzesLabels
{
    /**
     * Select a named config profile for this call chain; null restores the
     * built-in defaults. Returns a new instance and never mutates the one
     * held by the container.
     */
    public function profile(?string $name): static;

    /**
     * Per-call rule override, scoped to the returned instance.
     *
     * @param  list<string>|null  $requiredAnyOf
     * @param  list<string>|null  $forbidden
     */
    public function with(
        ?float $minLabelConfidence = null,
        ?array $requiredAnyOf = null,
        ?array $forbidden = null,
        ?int $maxLabels = null,
        ?float $minImageBrightness = null,
        ?float $minImageSharpness = null,
    ): static;

    /**
     * Analyse a local path or an ImageSource and return the verdict.
     *
     * @throws InvalidImage
     * @throws TransportFailed
     */
    public function analyze(ImageSource|string $image): LabelVerdict;

    /**
     * The rule set this analyzer will apply, resolved in order:
     * built-in defaults, then the selected profile, then with() overrides.
     * Use it when your own code needs the same thresholds.
     */
    public function rules(): LabelRules;
}
