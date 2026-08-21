<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Testing;

use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesFaces;
use Thecyrilcril\Rekognition\Contracts\AnalyzesLabels;
use Thecyrilcril\Rekognition\Contracts\AnalyzesText;
use Thecyrilcril\Rekognition\Contracts\RekognitionClient;

/**
 * In-memory stand-in for the manager. Hands out fake analyzers that never
 * touch AWS; seeding and call recording land in the fake analyzers.
 */
final class RekognitionFake implements RekognitionClient
{
    private readonly FakeFaceAnalyzer $faces;

    private readonly FakeLabelAnalyzer $labels;

    private readonly FakeTextAnalyzer $text;

    public function __construct()
    {
        $this->faces = new FakeFaceAnalyzer;
        $this->labels = new FakeLabelAnalyzer;
        $this->text = new FakeTextAnalyzer;
    }

    #[Override]
    public function faces(): AnalyzesFaces
    {
        return $this->faces;
    }

    #[Override]
    public function labels(): AnalyzesLabels
    {
        return $this->labels;
    }

    #[Override]
    public function text(): AnalyzesText
    {
        return $this->text;
    }
}
