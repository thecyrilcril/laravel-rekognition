<?php

declare(strict_types=1);

use Thecyrilcril\Rekognition\Contracts\RekognitionClient;
use Thecyrilcril\Rekognition\Exceptions\InvalidPhoto;
use Thecyrilcril\Rekognition\Facades\Rekognition;
use Thecyrilcril\Rekognition\Results\FaceVerdict;
use Thecyrilcril\Rekognition\Results\LabelVerdict;
use Thecyrilcril\Rekognition\Results\TextOutcome;
use Thecyrilcril\Rekognition\Results\TextVerdict;
use Thecyrilcril\Rekognition\Testing\RecordedCall;

/**
 * The README's quick-start snippets, executed against the fake so the docs
 * cannot drift from the API. Each test mirrors one README section.
 */
$path = '/uploads/photo.jpg';

it('README quick start: faces validate() and analyze()', function () use ($path): void {
    $fake = Rekognition::fake();
    $fake->seedFaces([fakeFace(['Smile' => ['Value' => true, 'Confidence' => 99.0]])]);

    try {
        Rekognition::faces()->profile('passport')->validate($path);
        $this->fail('InvalidPhoto was not thrown.');
    } catch (InvalidPhoto $exception) {
        expect($exception->getMessage())->toBe('Please do not smile in the photo.');
    }

    $fake->seedFaces([fakeFace(['Smile' => ['Value' => true, 'Confidence' => 99.0]])]);

    $verdict = Rekognition::faces()->profile('avatar')->analyze($path);

    expect($verdict)->toBeInstanceOf(FaceVerdict::class)
        ->and($verdict->passes())->toBeTrue()
        ->and($verdict->reasons())->toBe([])
        ->and($verdict->faceCount)->toBe(1)
        ->and($verdict->face?->sharpness)->toBe(90.0)
        ->and($verdict->faceWidthRatio())->toBe(50.0)
        ->and($verdict->toArray())->toHaveKeys(['passes', 'reasons', 'face', 'summary']);
});

it('README quick start: labels', function () use ($path): void {
    Rekognition::fake()->seedLabels([['Name' => 'Trash Can', 'Confidence' => 95.0]]);

    $verdict = Rekognition::labels()->profile('proof')->analyze($path);

    expect($verdict)->toBeInstanceOf(LabelVerdict::class)
        ->and($verdict->passes())->toBeTrue()
        ->and($verdict->has('Trash Can', 80.0))->toBeTrue()
        ->and($verdict->best('Trash Can')?->confidence)->toBe(95.0)
        ->and($verdict->quality->brightness)->toBe(100.0)
        ->and($verdict->labels)->toHaveCount(1);
});

it('README quick start: text', function () use ($path): void {
    Rekognition::fake()->seedText([['DetectedText' => 'bin 0O42', 'Type' => 'LINE', 'Id' => 0, 'Confidence' => 99.0]]);

    $verdict = Rekognition::text()->expect('BIN0042')->analyze($path);

    expect($verdict)->toBeInstanceOf(TextVerdict::class)
        ->and($verdict->outcome === TextOutcome::Matched)->toBeTrue()
        ->and($verdict->lines())->toBe(['bin 0O42'])
        ->and($verdict->words())->toBe([]);
});

it('README configuration: per-call overrides chain on profiles', function () use ($path): void {
    $fake = Rekognition::fake();
    $fake->seedFaces([fakeFace(['Smile' => ['Value' => true, 'Confidence' => 99.0]])]);
    $fake->seedLabels([['Name' => 'Bin', 'Confidence' => 95.0]]);
    $fake->seedText([['DetectedText' => 'ABC 123', 'Type' => 'LINE', 'Id' => 0, 'Confidence' => 95.0]]);

    expect(Rekognition::faces()->profile('passport')->with(allowSmile: true)->validate($path)->passes())->toBeTrue()
        ->and(Rekognition::labels()->with(requiredAnyOf: ['Bin', 'Waste Container'], minImageSharpness: 40.0)->analyze($path)->passes())->toBeTrue()
        ->and(Rekognition::text()->with(minConfidence: 90.0, normaliseCase: false)->expect('ABC 123')->analyze($path)->passes())->toBeTrue();
});

it('README testing: the fake example and the injected contract', function (): void {
    $fake = Rekognition::fake();
    $fake->seedLabels([['Name' => 'Trash Can', 'Confidence' => 95]]);

    $verdict = Rekognition::labels()->profile('proof')->analyze('/proof/photo.jpg');

    expect($verdict->has('Trash Can'))->toBeTrue()
        ->and(app(RekognitionClient::class))->toBe($fake);

    $fake->assertLabelsAnalyzed(fn (RecordedCall $call) => $call->profile === 'proof');
});
