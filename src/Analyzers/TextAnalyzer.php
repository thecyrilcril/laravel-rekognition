<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Analyzers;

use Aws\Rekognition\RekognitionClient as SdkClient;
use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesText;
use Thecyrilcril\Rekognition\Rules\TextRules;
use Thecyrilcril\Rekognition\Support\ProfileRepository;

final class TextAnalyzer implements AnalyzesText
{
    private ?TextRules $rules = null;

    public function __construct(
        private readonly SdkClient $client,
        private readonly ProfileRepository $profiles,
    ) {}

    #[Override]
    public function profile(?string $name): static
    {
        $clone = clone $this;
        $clone->rules = $this->profiles->text($name);

        return $clone;
    }

    /**
     * Rules resolved so far: built-in defaults when no profile was selected.
     */
    public function rules(): TextRules
    {
        return $this->rules ??= $this->profiles->text(null);
    }

    public function client(): SdkClient
    {
        return $this->client;
    }
}
