<?php

declare(strict_types=1);

use PHPUnit\Framework\AssertionFailedError;
use Thecyrilcril\Rekognition\Exceptions\InvalidImage;
use Thecyrilcril\Rekognition\Exceptions\InvalidPhoto;
use Thecyrilcril\Rekognition\Exceptions\TransportFailed;
use Thecyrilcril\Rekognition\Exceptions\UnknownProfile;
use Thecyrilcril\Rekognition\Facades\Rekognition;
use Thecyrilcril\Rekognition\Results\Reason;
use Thecyrilcril\Rekognition\Results\TextOutcome;
use Thecyrilcril\Rekognition\Support\ImageSource;
use Thecyrilcril\Rekognition\Support\ProfileRepository;
use Thecyrilcril\Rekognition\Testing\FakeFaceAnalyzer;
use Thecyrilcril\Rekognition\Testing\FakeLabelAnalyzer;
use Thecyrilcril\Rekognition\Testing\FakeTextAnalyzer;
use Thecyrilcril\Rekognition\Testing\RecordedCall;
use Thecyrilcril\Rekognition\Testing\RekognitionFake;

it('hands out fake analyzers that never touch AWS', function (): void {
    $fake = Rekognition::fake();

    expect($fake->faces())->toBeInstanceOf(FakeFaceAnalyzer::class)
        ->and($fake->labels())->toBeInstanceOf(FakeLabelAnalyzer::class)
        ->and($fake->text())->toBeInstanceOf(FakeTextAnalyzer::class);
});

it('can be constructed without the container and without profiles', function (): void {
    $fake = new RekognitionFake;

    expect($fake->faces()->analyze('missing.jpg')->faceCount)->toBe(0);

    $fake->faces()->profile('passport');
})->throws(UnknownProfile::class, 'Unknown Rekognition faces profile [passport]');

it('runs a seeded label response through the real mapping and records the call', function (): void {
    $fake = Rekognition::fake();
    $fake->seedLabels([['Name' => 'Trash Can', 'Confidence' => 95]]);

    $verdict = Rekognition::labels()->profile('proof')->analyze('/proof/photo.jpg');

    expect($verdict->has('Trash Can'))->toBeTrue()
        ->and($verdict->passes())->toBeTrue()
        ->and($verdict->imageWidth)->toBe(1000)
        ->and($verdict->imageHeight)->toBe(1000);

    $fake->assertLabelsAnalyzed();
    $fake->assertLabelsAnalyzed(fn (RecordedCall $call): bool => $call->path === '/proof/photo.jpg' && $call->profile === 'proof');
    $fake->assertLabelsAnalyzed(fn (RecordedCall $call): bool => $call->capability === 'labels' && $call->bytes === 0);
});

it('applies the real label rules to seeded quality values', function (): void {
    $fake = Rekognition::fake();
    $fake->seedLabels([['Name' => 'Trash Can', 'Confidence' => 95]], ['Brightness' => 5.0]);

    $verdict = Rekognition::labels()->profile('proof')->analyze('/proof/photo.jpg');

    expect($verdict->reasons())->toBe([Reason::ImageTooDark])
        ->and($verdict->quality->sharpness)->toBe(100.0);
});

it('honours per-call label overrides on top of a profile', function (): void {
    $fake = Rekognition::fake();
    $fake->seedLabels([['Name' => 'Cat', 'Confidence' => 95]]);

    $verdict = Rekognition::labels()->profile('proof')->with(requiredAnyOf: ['Cat'], forbidden: ['Dog'])->analyze('/proof/photo.jpg');

    expect($verdict->passes())->toBeTrue();
});

it('throws InvalidPhoto from validate when a seeded face fails the passport rules', function (): void {
    $fake = Rekognition::fake();
    $fake->seedFaces([fakeFace(['Sunglasses' => ['Value' => true]])]);

    try {
        Rekognition::faces()->profile('passport')->validate('/uploads/selfie.jpg');
        $this->fail('InvalidPhoto was not thrown.');
    } catch (InvalidPhoto $exception) {
        expect($exception->reason())->toBe(Reason::SunglassesDetected);
    }

    $fake->assertFacesAnalyzed(fn (RecordedCall $call): bool => $call->profile === 'passport' && $call->path === '/uploads/selfie.jpg');
});

it('returns a passing face verdict for a well-framed seeded face', function (): void {
    $fake = Rekognition::fake();
    $fake->seedFaces([fakeFace()]);

    $verdict = Rekognition::faces()->profile('passport')->validate('/uploads/selfie.jpg');

    expect($verdict->passes())->toBeTrue()
        ->and($verdict->faceCount)->toBe(1)
        ->and($verdict->faceWidthRatio())->toBe(50.0);
});

it('honours per-call face overrides in the fake', function (): void {
    $fake = Rekognition::fake();
    $fake->seedFaces([fakeFace(['Smile' => ['Value' => true, 'Confidence' => 99.0]])]);
    $fake->seedFaces([fakeFace(['Smile' => ['Value' => true, 'Confidence' => 99.0]])]);

    expect(Rekognition::faces()->analyze('a.jpg')->reasons())->toBe([Reason::SmilingDetected])
        ->and(Rekognition::faces()->with(allowSmile: true)->analyze('a.jpg')->passes())->toBeTrue();
});

it('records the byte length of an ImageSource and of a real file', function (): void {
    $fake = Rekognition::fake();

    Rekognition::faces()->analyze(ImageSource::fromBytes('abcd'));
    Rekognition::faces()->analyze(__DIR__.'/Fixtures/valid.jpg');

    $fake->assertFacesAnalyzed(fn (RecordedCall $call): bool => $call->path === null && $call->bytes === 4);
    $fake->assertFacesAnalyzed(fn (RecordedCall $call): bool => $call->path === __DIR__.'/Fixtures/valid.jpg' && $call->bytes === filesize(__DIR__.'/Fixtures/valid.jpg'));
});

it('runs seeded text through the real normaliser and expect()', function (): void {
    $fake = Rekognition::fake();
    $fake->seedText([
        ['DetectedText' => 'ABC 123', 'Type' => 'LINE', 'Id' => 0, 'Confidence' => 99.0],
        ['DetectedText' => 'ABC', 'Type' => 'WORD', 'Id' => 1, 'ParentId' => 0, 'Confidence' => 99.0],
        ['DetectedText' => 'low', 'Type' => 'WORD', 'Id' => 2, 'ParentId' => 0, 'Confidence' => 10.0],
    ]);

    $verdict = Rekognition::text()->profile('default')->expect('abc-123')->analyze('/bins/sticker.jpg');

    expect($verdict->outcome)->toBe(TextOutcome::Mismatched)
        ->and($verdict->lines())->toBe(['ABC 123'])
        ->and($verdict->words())->toBe(['ABC']);

    $fake->seedText([['DetectedText' => 'abc 123', 'Type' => 'LINE', 'Id' => 0, 'Confidence' => 99.0]]);

    expect(Rekognition::text()->with(minConfidence: 50.0)->expect('ABC 123')->analyze('/bins/sticker.jpg')->outcome)->toBe(TextOutcome::Matched);

    $fake->assertTextAnalyzed(fn (RecordedCall $call): bool => $call->profile === 'default');
    $fake->assertTextAnalyzed(fn (RecordedCall $call): bool => $call->profile === null);
});

it('returns empty responses once the seed queues are drained', function (): void {
    Rekognition::fake();

    expect(Rekognition::faces()->analyze('a.jpg')->reasons())->toBe([Reason::NoFaceDetected])
        ->and(Rekognition::labels()->analyze('a.jpg')->labels)->toBe([])
        ->and(Rekognition::text()->analyze('a.jpg')->outcome)->toBe(TextOutcome::Unread);
});

it('drains seeds first-in first-out per capability', function (): void {
    $fake = Rekognition::fake();
    $fake->seedFaces([])->seedFaces([fakeFace()]);

    expect(Rekognition::faces()->analyze('a.jpg')->faceCount)->toBe(0)
        ->and(Rekognition::faces()->analyze('a.jpg')->faceCount)->toBe(1)
        ->and(Rekognition::faces()->analyze('a.jpg')->faceCount)->toBe(0);
});

it('throws the queued failure on the next call and still records it', function (string $capability): void {
    $fake = Rekognition::fake();
    $fake->failWith(TransportFailed::during('DetectFaces', new RuntimeException('timeout')));

    try {
        Rekognition::{$capability}()->analyze('/x.jpg');
        $this->fail('TransportFailed was not thrown.');
    } catch (TransportFailed $exception) {
        expect($exception->getMessage())->toBe('Rekognition DetectFaces failed: timeout');
    }

    $fake->{'assert'.ucfirst($capability).'Analyzed'}(fn (RecordedCall $call): bool => $call->path === '/x.jpg');
})->with(['faces', 'labels', 'text']);

it('consumes a queued failure once, then serves seeds again', function (): void {
    $fake = Rekognition::fake();
    $fake->failWith(InvalidImage::undecodable())->seedFaces([fakeFace()]);

    expect(fn () => Rekognition::faces()->validate('/x.jpg'))->toThrow(InvalidImage::class)
        ->and(Rekognition::faces()->analyze('/x.jpg')->faceCount)->toBe(1);
});

it('fails assertNothingAnalyzed with a named message after any call', function (): void {
    $fake = Rekognition::fake();
    $fake->assertNothingAnalyzed();

    Rekognition::labels()->analyze('/x.jpg');

    $fake->assertNothingAnalyzed();
})->throws(AssertionFailedError::class, 'Expected nothing to have been analyzed, but 1 call was recorded (labels).');

it('fails assertFacesAnalyzed when faces were never analysed', function (): void {
    $fake = Rekognition::fake();

    Rekognition::labels()->analyze('/x.jpg');

    $fake->assertFacesAnalyzed();
})->throws(AssertionFailedError::class, 'Expected faces to have been analyzed, but no faces call was recorded.');

it('fails a callback assertion when no recorded call matches', function (): void {
    $fake = Rekognition::fake();

    Rekognition::text()->analyze('/x.jpg');

    $fake->assertTextAnalyzed(fn (RecordedCall $call): bool => $call->profile === 'default');
})->throws(AssertionFailedError::class, 'Expected a text call matching the callback, but none of the 1 recorded text call did.');

it('fails assertLabelsAnalyzed when labels were never analysed', function (): void {
    Rekognition::fake()->assertLabelsAnalyzed();
})->throws(AssertionFailedError::class, 'Expected labels to have been analyzed');

it('exposes the recorded calls and resolves profiles through the injected repository', function (): void {
    $fake = new RekognitionFake(new ProfileRepository(['faces' => ['strict' => ['allow_sunglasses' => true]]]));
    $fake->seedFaces([fakeFace(['Sunglasses' => ['Value' => true]])]);

    expect($fake->faces()->profile('strict')->analyze('a.jpg')->passes())->toBeTrue()
        ->and($fake->calls())->toHaveCount(1)
        ->and($fake->calls()[0]->toArray())->toBe(['capability' => 'faces', 'path' => 'a.jpg', 'bytes' => 0, 'profile' => 'strict']);
});

it('resets the selected profile with profile(null) on each fake analyzer', function (): void {
    $fake = Rekognition::fake();

    Rekognition::faces()->profile('passport')->profile(null)->analyze('a.jpg');
    Rekognition::labels()->profile('proof')->profile(null)->analyze('a.jpg');
    Rekognition::text()->profile('default')->profile(null)->analyze('a.jpg');

    expect(array_map(static fn (RecordedCall $call): ?string => $call->profile, $fake->calls()))->toBe([null, null, null]);
});
