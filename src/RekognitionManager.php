<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition;

use Aws\Rekognition\RekognitionClient as SdkClient;
use Override;
use Thecyrilcril\Rekognition\Analyzers\FaceAnalyzer;
use Thecyrilcril\Rekognition\Analyzers\LabelAnalyzer;
use Thecyrilcril\Rekognition\Analyzers\TextAnalyzer;
use Thecyrilcril\Rekognition\Contracts\AnalyzesFaces;
use Thecyrilcril\Rekognition\Contracts\AnalyzesLabels;
use Thecyrilcril\Rekognition\Contracts\AnalyzesText;
use Thecyrilcril\Rekognition\Contracts\RekognitionClient;
use Thecyrilcril\Rekognition\Support\ProfileRepository;

/**
 * Hands out one analyzer per capability, all sharing a single SDK client.
 */
final readonly class RekognitionManager implements RekognitionClient
{
    public function __construct(
        private SdkClient $client,
        private ProfileRepository $profiles,
    ) {}

    #[Override]
    public function faces(): AnalyzesFaces
    {
        return new FaceAnalyzer($this->client, $this->profiles);
    }

    #[Override]
    public function labels(): AnalyzesLabels
    {
        return new LabelAnalyzer($this->client, $this->profiles);
    }

    #[Override]
    public function text(): AnalyzesText
    {
        return new TextAnalyzer($this->client, $this->profiles);
    }
}
