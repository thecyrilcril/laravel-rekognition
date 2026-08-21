<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Contracts;

/**
 * The public API of the package. Applications type-hint this contract; the
 * facade resolves it, and Rekognition::fake() swaps it.
 */
interface RekognitionClient
{
    public function faces(): AnalyzesFaces;

    public function labels(): AnalyzesLabels;

    public function text(): AnalyzesText;
}
