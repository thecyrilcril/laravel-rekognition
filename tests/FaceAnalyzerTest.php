<?php

declare(strict_types=1);

use Aws\CommandInterface;
use Aws\Exception\AwsException;
use Aws\Rekognition\RekognitionClient as SdkClient;
use Aws\Result;
use Thecyrilcril\Rekognition\Analyzers\FaceAnalyzer;
use Thecyrilcril\Rekognition\Exceptions\InvalidImage;
use Thecyrilcril\Rekognition\Exceptions\InvalidPhoto;
use Thecyrilcril\Rekognition\Exceptions\RekognitionException;
use Thecyrilcril\Rekognition\Exceptions\TransportFailed;
use Thecyrilcril\Rekognition\Exceptions\UnknownProfile;
use Thecyrilcril\Rekognition\Facades\Rekognition;
use Thecyrilcril\Rekognition\Results\DetectedFace;
use Thecyrilcril\Rekognition\Results\FaceVerdict;
use Thecyrilcril\Rekognition\Results\Reason;
use Thecyrilcril\Rekognition\Rules\FaceRules;
use Thecyrilcril\Rekognition\Support\ImageSource;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function faceDetail(array $overrides = []): array
{
    return array_replace_recursive([
        'BoundingBox' => ['Width' => 0.5, 'Height' => 0.5, 'Left' => 0.25, 'Top' => 0.25],
        'Confidence' => 99.9,
        'Pose' => ['Roll' => 1.0, 'Yaw' => 2.0, 'Pitch' => 3.0],
        'Quality' => ['Brightness' => 80.0, 'Sharpness' => 90.0],
        'EyesOpen' => ['Value' => true, 'Confidence' => 60.0],
        'Sunglasses' => ['Value' => false, 'Confidence' => 99.0],
        'Smile' => ['Value' => false, 'Confidence' => 95.0],
    ], $overrides);
}

/**
 * @param  list<array<string, mixed>>  $faces
 */
function mockDetectFaces(array $faces): void
{
    $mock = Mockery::mock(SdkClient::class);
    $mock->shouldReceive('detectFaces')
        ->once()
        ->with(Mockery::on(fn (array $args): bool => $args['Attributes'] === ['ALL'] && is_string($args['Image']['Bytes'])))
        ->andReturn(new Result(['FaceDetails' => $faces]));

    app()->instance(SdkClient::class, $mock);
}

function validJpeg(): string
{
    return __DIR__.'/Fixtures/valid.jpg';
}

it('uses the built-in defaults until a profile is selected', function (): void {
    $analyzer = Rekognition::faces();

    expect($analyzer)->toBeInstanceOf(FaceAnalyzer::class)
        ->and($analyzer->rules())->toEqual(new FaceRules)
        ->and($analyzer->client())->toBe(app(SdkClient::class));
});

it('selects a profile on a new instance and leaves the container one untouched', function (): void {
    $base = Rekognition::faces();
    $profiled = $base->profile('avatar');

    expect($profiled)->not->toBe($base)
        ->and($profiled->rules()->maxPoseDeviation)->toBe(25.0)
        ->and($base->rules())->toEqual(new FaceRules);
});

it('throws for an unknown profile', function (): void {
    Rekognition::faces()->profile('nope');
})->throws(UnknownProfile::class, '[nope]');

it('applies a per-call override on a new instance', function (): void {
    $base = Rekognition::faces()->profile('passport');
    $overridden = $base->with(allowSmile: true, faceRatioMin: 10.0);

    expect($overridden)->not->toBe($base)
        ->and($overridden->rules()->allowSmile)->toBeTrue()
        ->and($overridden->rules()->faceRatioMin)->toBe(10.0)
        ->and($base->rules()->allowSmile)->toBeFalse();
});

// Covers AE7.
it('passes the passport profile with eyes open at low confidence', function (): void {
    mockDetectFaces([faceDetail(['EyesOpen' => ['Value' => true, 'Confidence' => 60.0]])]);

    $verdict = Rekognition::faces()->profile('passport')->validate(validJpeg());

    expect($verdict)->toBeInstanceOf(FaceVerdict::class)
        ->and($verdict->passes())->toBeTrue()
        ->and($verdict->reasons())->toBe([])
        ->and($verdict->faceCount)->toBe(1)
        ->and($verdict->face)->toBeInstanceOf(DetectedFace::class)
        ->and($verdict->imageWidth)->toBe(8)
        ->and($verdict->imageHeight)->toBe(8);
});

it('maps the first face into pixels and exposes summary ratios', function (): void {
    mockDetectFaces([faceDetail()]);

    $verdict = Rekognition::faces()->analyze(ImageSource::fromPath(validJpeg()));
    $face = $verdict->face;

    expect($face)->not->toBeNull()
        ->and($face?->box->left)->toBe(2)
        ->and($face?->box->top)->toBe(2)
        ->and($face?->box->width)->toBe(4)
        ->and($face?->box->height)->toBe(4)
        ->and($face?->yaw)->toBe(2.0)
        ->and($face?->brightness)->toBe(80.0)
        ->and($face?->eyesOpen)->toBeTrue()
        ->and($face?->smileConfidence)->toBe(95.0)
        ->and($verdict->faceWidthRatio())->toBe(50.0)
        ->and($verdict->faceHeightRatio())->toBe(50.0)
        ->and($verdict->faceAreaRatio())->toBe(25.0)
        ->and($verdict->isPortrait())->toBeFalse();
});

it('serialises the verdict to scalars and arrays only', function (): void {
    mockDetectFaces([faceDetail()]);

    $array = Rekognition::faces()->analyze(validJpeg())->toArray();

    expect($array['passes'])->toBeTrue()
        ->and($array['reasons'])->toBe([])
        ->and($array['face_count'])->toBe(1)
        ->and($array['image_width'])->toBe(8)
        ->and($array['face']['box'])->toBe(['left' => 2, 'top' => 2, 'width' => 4, 'height' => 4])
        ->and($array['face']['sharpness'])->toBe(90.0)
        ->and($array['summary']['face_area_ratio'])->toBe(25.0)
        ->and($array['summary']['is_portrait'])->toBeFalse()
        ->and(json_encode($array))->toBeString();
});

it('reports no face with a zero count', function (): void {
    mockDetectFaces([]);

    $verdict = Rekognition::faces()->analyze(validJpeg());

    expect($verdict->faceCount)->toBe(0)
        ->and($verdict->face)->toBeNull()
        ->and($verdict->passes())->toBeFalse()
        ->and($verdict->reasons())->toBe([Reason::NoFaceDetected])
        ->and($verdict->faceWidthRatio())->toBe(0.0)
        ->and($verdict->faceHeightRatio())->toBe(0.0)
        ->and($verdict->faceAreaRatio())->toBe(0.0)
        ->and($verdict->toArray()['face'])->toBeNull();
});

it('throws noFaceDetected from validate', function (): void {
    mockDetectFaces([]);

    try {
        Rekognition::faces()->validate(validJpeg());
        $this->fail('Expected InvalidPhoto.');
    } catch (InvalidPhoto $exception) {
        expect($exception->reason())->toBe(Reason::NoFaceDetected)
            ->and($exception->getMessage())->toBe('No face detected in the photo.')
            ->and($exception)->toBeInstanceOf(RekognitionException::class);
    }
});

it('checks pose before eyes so a turned head reports notFacingCamera', function (): void {
    mockDetectFaces([faceDetail(['Pose' => ['Yaw' => 30.0], 'EyesOpen' => ['Value' => false]])]);

    try {
        Rekognition::faces()->validate(validJpeg());
        $this->fail('Expected InvalidPhoto.');
    } catch (InvalidPhoto $exception) {
        expect($exception->reason())->toBe(Reason::NotFacingCamera)
            ->and($exception->getMessage())->toBe('Please upload a photo with your face looking directly at the camera.');
    }
});

it('throws the matching reason for each failing face', function (array $face, Reason $reason, string $message): void {
    mockDetectFaces([faceDetail($face)]);

    try {
        Rekognition::faces()->profile('passport')->validate(validJpeg());
        $this->fail('Expected InvalidPhoto.');
    } catch (InvalidPhoto $exception) {
        expect($exception->reason())->toBe($reason)
            ->and($exception->getMessage())->toBe($message);
    }
})->with([
    'sunglasses' => [['Sunglasses' => ['Value' => true]], Reason::SunglassesDetected, 'Please remove sunglasses before taking the photo.'],
    'eyes closed' => [['EyesOpen' => ['Value' => false]], Reason::EyesClosed, 'Please keep both eyes open in the photo.'],
    'brightness 10' => [['Quality' => ['Brightness' => 10.0]], Reason::PoorLighting, 'Photo is too dark or unclear — please improve lighting.'],
    'sharpness 10' => [['Quality' => ['Sharpness' => 10.0]], Reason::TooBlurry, 'Photo is too blurry — please upload a clearer photo.'],
    'ratio 20%' => [['BoundingBox' => ['Width' => 0.2, 'Height' => 0.2]], Reason::ImproperFraming, 'Please upload a photo with your face covering 35%–70% of the frame.'],
    'smile 90' => [['Smile' => ['Value' => true, 'Confidence' => 90.0]], Reason::SmilingDetected, 'Please do not smile in the photo.'],
]);

it('reads the framing bounds from the rules', function (): void {
    mockDetectFaces([faceDetail(['BoundingBox' => ['Width' => 0.1, 'Height' => 0.1]])]);

    Rekognition::faces()->profile('avatar')->validate(validJpeg());
})->throws(InvalidPhoto::class, 'Please upload a photo with your face covering 20%–80% of the frame.');

it('formats fractional framing bounds without trailing zeros', function (): void {
    mockDetectFaces([faceDetail(['BoundingBox' => ['Width' => 0.05, 'Height' => 0.05]])]);

    Rekognition::faces()->with(faceRatioMin: 12.5, faceRatioMax: 80.25)->validate(validJpeg());
})->throws(InvalidPhoto::class, '12.5%–80.25%');

it('reports multiple faces', function (): void {
    mockDetectFaces([faceDetail(), faceDetail()]);

    try {
        Rekognition::faces()->validate(validJpeg());
        $this->fail('Expected InvalidPhoto.');
    } catch (InvalidPhoto $exception) {
        expect($exception->reason())->toBe(Reason::MultipleFacesDetected)
            ->and($exception->getMessage())->toBe('Multiple faces detected — please upload a photo with only one face.');
    }
});

it('accepts multiple faces when a single face is not required', function (): void {
    mockDetectFaces([faceDetail(), faceDetail()]);

    $verdict = Rekognition::faces()->with(requireSingleFace: false)->analyze(validJpeg());

    expect($verdict->faceCount)->toBe(2)
        ->and($verdict->passes())->toBeTrue();
});

it('passes a smile under the avatar profile', function (): void {
    mockDetectFaces([faceDetail(['Smile' => ['Value' => true, 'Confidence' => 90.0]])]);

    expect(Rekognition::faces()->profile('avatar')->analyze(validJpeg())->passes())->toBeTrue();
});

it('accepts sunglasses when allowed', function (): void {
    mockDetectFaces([faceDetail(['Sunglasses' => ['Value' => true]])]);

    expect(Rekognition::faces()->with(allowSunglasses: true)->analyze(validJpeg())->passes())->toBeTrue();
});

it('passes framing when only the height ratio is in range', function (): void {
    mockDetectFaces([faceDetail(['BoundingBox' => ['Width' => 0.2, 'Height' => 0.5]])]);

    expect(Rekognition::faces()->analyze(validJpeg())->passes())->toBeTrue();
});

it('returns every failing reason in check order from analyze without throwing', function (): void {
    mockDetectFaces([faceDetail([
        'Pose' => ['Yaw' => 30.0],
        'EyesOpen' => ['Value' => false],
        'Quality' => ['Brightness' => 10.0, 'Sharpness' => 10.0],
        'Smile' => ['Value' => true, 'Confidence' => 90.0],
    ])]);

    $verdict = Rekognition::faces()->analyze(validJpeg());

    expect($verdict->passes())->toBeFalse()
        ->and($verdict->reasons())->toBe([
            Reason::NotFacingCamera,
            Reason::EyesClosed,
            Reason::PoorLighting,
            Reason::TooBlurry,
            Reason::SmilingDetected,
        ])
        ->and($verdict->toArray()['reasons'])->toBe([
            'not_facing_camera', 'eyes_closed', 'poor_lighting', 'too_blurry', 'smiling_detected',
        ]);
});

it('wraps an SDK failure in TransportFailed with the original as previous', function (): void {
    $mock = Mockery::mock(SdkClient::class);
    $original = new AwsException('throttled', Mockery::mock(CommandInterface::class));
    $mock->shouldReceive('detectFaces')->once()->andThrow($original);
    app()->instance(SdkClient::class, $mock);

    try {
        Rekognition::faces()->analyze(validJpeg());
        $this->fail('Expected TransportFailed.');
    } catch (TransportFailed $exception) {
        expect($exception->getPrevious())->toBe($original)
            ->and($exception->getMessage())->toContain('DetectFaces')
            ->and($exception->getMessage())->toContain('throttled')
            ->and($exception)->toBeInstanceOf(RekognitionException::class);
    }
});

it('propagates a pre-validation failure and never calls the SDK', function (): void {
    $mock = Mockery::mock(SdkClient::class);
    $mock->shouldNotReceive('detectFaces');
    app()->instance(SdkClient::class, $mock);

    Rekognition::faces()->analyze(__DIR__.'/Fixtures/not-image.txt');
})->throws(InvalidImage::class);

it('exposes a factory per reason on InvalidPhoto', function (): void {
    expect(InvalidPhoto::noFaceDetected()->reason())->toBe(Reason::NoFaceDetected)
        ->and(InvalidPhoto::multipleFacesDetected()->reason())->toBe(Reason::MultipleFacesDetected)
        ->and(InvalidPhoto::sunglassesDetected()->reason())->toBe(Reason::SunglassesDetected)
        ->and(InvalidPhoto::notFacingCamera()->reason())->toBe(Reason::NotFacingCamera)
        ->and(InvalidPhoto::eyesClosed()->reason())->toBe(Reason::EyesClosed)
        ->and(InvalidPhoto::poorLighting()->reason())->toBe(Reason::PoorLighting)
        ->and(InvalidPhoto::tooBlurry()->reason())->toBe(Reason::TooBlurry)
        ->and(InvalidPhoto::improperFraming(35.0, 70.0)->reason())->toBe(Reason::ImproperFraming)
        ->and(InvalidPhoto::smilingDetected()->reason())->toBe(Reason::SmilingDetected);
});

it('rejects building InvalidPhoto from a non-face reason', function (): void {
    InvalidPhoto::fromReason(Reason::ImageTooDark, new FaceRules);
})->throws(InvalidArgumentException::class);
