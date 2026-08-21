<?php

declare(strict_types=1);

use Thecyrilcril\Rekognition\Testing\FakeFaceAnalyzer;
use Thecyrilcril\Rekognition\Testing\FakeLabelAnalyzer;
use Thecyrilcril\Rekognition\Testing\FakeTextAnalyzer;
use Thecyrilcril\Rekognition\Testing\RekognitionFake;

it('hands out one fake analyzer per capability and remembers it', function (): void {
    $fake = new RekognitionFake;

    expect($fake->faces())->toBeInstanceOf(FakeFaceAnalyzer::class)
        ->and($fake->faces())->toBe($fake->faces())
        ->and($fake->labels())->toBeInstanceOf(FakeLabelAnalyzer::class)
        ->and($fake->labels())->toBe($fake->labels())
        ->and($fake->text())->toBeInstanceOf(FakeTextAnalyzer::class)
        ->and($fake->text())->toBe($fake->text());
});

it('records the profile selected on each fake analyzer', function (): void {
    $fake = new RekognitionFake;

    $faces = $fake->faces()->profile('avatar');
    $labels = $fake->labels()->profile('proof');
    $text = $fake->text()->profile(null);

    expect($faces)->toBe($fake->faces())
        ->and($fake->faces()->profile)->toBe('avatar')
        ->and($labels->profile)->toBe('proof')
        ->and($text->profile)->toBeNull();
});
