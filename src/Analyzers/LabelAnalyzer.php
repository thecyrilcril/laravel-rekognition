<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Analyzers;

use Aws\Rekognition\RekognitionClient as SdkClient;
use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesLabels;
use Thecyrilcril\Rekognition\Rules\LabelRules;
use Thecyrilcril\Rekognition\Support\ProfileRepository;

final class LabelAnalyzer implements AnalyzesLabels
{
    private ?LabelRules $rules = null;

    public function __construct(
        private readonly SdkClient $client,
        private readonly ProfileRepository $profiles,
    ) {}

    #[Override]
    public function profile(?string $name): static
    {
        $clone = clone $this;
        $clone->rules = $this->profiles->labels($name);

        return $clone;
    }

    /**
     * Rules resolved so far: built-in defaults when no profile was selected.
     */
    public function rules(): LabelRules
    {
        return $this->rules ??= $this->profiles->labels(null);
    }

    public function client(): SdkClient
    {
        return $this->client;
    }
}
