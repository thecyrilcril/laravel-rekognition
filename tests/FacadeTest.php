<?php

declare(strict_types=1);

use Thecyrilcril\Rekognition\Contracts\AnalyzesFaces;
use Thecyrilcril\Rekognition\Contracts\AnalyzesLabels;
use Thecyrilcril\Rekognition\Contracts\AnalyzesText;
use Thecyrilcril\Rekognition\Contracts\RekognitionClient;
use Thecyrilcril\Rekognition\Facades\Rekognition;
use Thecyrilcril\Rekognition\Testing\RekognitionFake;

it('swaps the contract binding for a fake', function (): void {
    $fake = Rekognition::fake();

    expect($fake)->toBeInstanceOf(RekognitionFake::class)
        ->and(app(RekognitionClient::class))->toBe($fake)
        ->and(Rekognition::getFacadeRoot())->toBe($fake);
});

it('exposes the three capabilities through the fake', function (): void {
    Rekognition::fake();

    expect(Rekognition::faces())->toBeInstanceOf(AnalyzesFaces::class)
        ->and(Rekognition::labels())->toBeInstanceOf(AnalyzesLabels::class)
        ->and(Rekognition::text())->toBeInstanceOf(AnalyzesText::class);
});

it('exposes the three capabilities through the real manager', function (): void {
    expect(Rekognition::faces())->toBeInstanceOf(AnalyzesFaces::class)
        ->and(Rekognition::labels())->toBeInstanceOf(AnalyzesLabels::class)
        ->and(Rekognition::text())->toBeInstanceOf(AnalyzesText::class);
});
