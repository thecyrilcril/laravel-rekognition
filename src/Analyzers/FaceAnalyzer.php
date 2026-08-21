<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Analyzers;

use Aws\Rekognition\RekognitionClient as SdkClient;
use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesFaces;
use Thecyrilcril\Rekognition\Rules\FaceRules;
use Thecyrilcril\Rekognition\Support\ProfileRepository;

final class FaceAnalyzer implements AnalyzesFaces
{
    private ?FaceRules $rules = null;

    public function __construct(
        private readonly SdkClient $client,
        private readonly ProfileRepository $profiles,
    ) {}

    #[Override]
    public function profile(?string $name): static
    {
        $clone = clone $this;
        $clone->rules = $this->profiles->faces($name);

        return $clone;
    }

    /**
     * Rules resolved so far: built-in defaults when no profile was selected.
     */
    public function rules(): FaceRules
    {
        return $this->rules ??= $this->profiles->faces(null);
    }

    public function client(): SdkClient
    {
        return $this->client;
    }
}
