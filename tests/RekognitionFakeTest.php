<?php

declare(strict_types=1);

use Thecyrilcril\Rekognition\Exceptions\InvalidPhoto;
use Thecyrilcril\Rekognition\Results\FaceVerdict;
use Thecyrilcril\Rekognition\Results\ImageQuality;
use Thecyrilcril\Rekognition\Results\LabelVerdict;
use Thecyrilcril\Rekognition\Results\Reason;
use Thecyrilcril\Rekognition\Results\TextOutcome;
use Thecyrilcril\Rekognition\Results\TextVerdict;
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

it('returns the seeded verdicts and keeps overrides fluent', function (): void {
    $fake = new RekognitionFake;
    $faceVerdict = new FaceVerdict(1, null, 10, 10, []);
    $labelVerdict = new LabelVerdict([], new ImageQuality(1.0, 1.0, 1.0), 10, 10, []);
    $textVerdict = new TextVerdict([], null, TextOutcome::NotCompared);

    $faces = $fake->faces();
    $labels = $fake->labels();
    $text = $fake->text();
    $faces->verdict = $faceVerdict;
    $labels->verdict = $labelVerdict;
    $text->verdict = $textVerdict;

    expect($faces->with(allowSmile: true)->analyze('any.jpg'))->toBe($faceVerdict)
        ->and($faces->validate('any.jpg'))->toBe($faceVerdict)
        ->and($labels->with(maxLabels: 1)->analyze('any.jpg'))->toBe($labelVerdict)
        ->and($text->with(minConfidence: 1.0)->expect('X')->analyze('any.jpg'))->toBe($textVerdict);
});

it('throws from validate on the fake when the seeded verdict fails', function (): void {
    $fake = new RekognitionFake;
    $fake->faces()->verdict = new FaceVerdict(0, null, 10, 10, [Reason::NoFaceDetected]);

    $fake->faces()->validate('any.jpg');
})->throws(InvalidPhoto::class, 'No face detected');

it('throws a LogicException when a fake was not seeded', function (string $capability): void {
    (new RekognitionFake)->{$capability}()->analyze('any.jpg');
})->with(['faces', 'labels', 'text'])->throws(LogicException::class, 'Seed a');
