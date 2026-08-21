<?php

declare(strict_types=1);

use Thecyrilcril\Rekognition\Exceptions\InvalidProfile;
use Thecyrilcril\Rekognition\Rules\FaceRules;

it('ships the kwadatis production defaults', function (): void {
    $rules = new FaceRules;

    expect($rules->minSharpness)->toBe(50.0)
        ->and($rules->minBrightness)->toBe(20.0)
        ->and($rules->maxPoseDeviation)->toBe(15.0)
        ->and($rules->faceRatioMin)->toBe(35.0)
        ->and($rules->faceRatioMax)->toBe(70.0)
        ->and($rules->smileConfidence)->toBe(80.0)
        ->and($rules->allowSmile)->toBeFalse()
        ->and($rules->allowSunglasses)->toBeFalse()
        ->and($rules->requireSingleFace)->toBeTrue()
        ->and(property_exists($rules, 'eyesOpenConfidence'))->toBeFalse()
        ->and(property_exists($rules, 'minEyesOpenConfidence'))->toBeFalse();
});

it('builds from a snake_case array and fills omitted keys with defaults', function (): void {
    $rules = FaceRules::fromArray([
        'face_ratio_min' => 20,
        'face_ratio_max' => 80.0,
        'allow_smile' => true,
    ], 'avatar');

    expect($rules->faceRatioMin)->toBe(20.0)
        ->and($rules->faceRatioMax)->toBe(80.0)
        ->and($rules->allowSmile)->toBeTrue()
        ->and($rules->minSharpness)->toBe(50.0);
});

it('throws InvalidProfile naming the profile and key for a non-numeric value', function (): void {
    FaceRules::fromArray(['min_sharpness' => 'high'], 'passport');
})->throws(InvalidProfile::class, 'Invalid Rekognition profile [passport]: min_sharpness must be a number between 0 and 100, got "high".');

it('rejects out-of-range numbers for every numeric key', function (string $key, mixed $value): void {
    FaceRules::fromArray([$key => $value], 'passport');
})->with([
    ['min_sharpness', -1],
    ['min_brightness', 101],
    ['max_pose_deviation', 181],
    ['face_ratio_min', '35'],
    ['face_ratio_max', 100.5],
    ['smile_confidence', null],
])->throws(InvalidProfile::class);

it('rejects non-boolean flags', function (string $key): void {
    FaceRules::fromArray([$key => 'yes'], 'passport');
})->with(['allow_smile', 'allow_sunglasses', 'require_single_face'])->throws(InvalidProfile::class, 'must be a boolean');

it('rejects a face ratio minimum above the maximum', function (): void {
    FaceRules::fromArray(['face_ratio_min' => 70, 'face_ratio_max' => 35], 'passport');
})->throws(InvalidProfile::class, 'face_ratio_min must not exceed face_ratio_max');

it('rejects unknown keys instead of ignoring them', function (): void {
    FaceRules::fromArray(['eyes_open_confidence' => 90], 'passport');
})->throws(InvalidProfile::class, 'Unknown key [eyes_open_confidence] in Rekognition profile [passport]');

it('clones with named overrides and leaves the original untouched', function (): void {
    $original = new FaceRules;
    $clone = $original->with(maxPoseDeviation: 25.0, allowSunglasses: true);

    expect($clone)->not->toBe($original)
        ->and($clone->maxPoseDeviation)->toBe(25.0)
        ->and($clone->allowSunglasses)->toBeTrue()
        ->and($clone->minSharpness)->toBe(50.0)
        ->and($original->maxPoseDeviation)->toBe(15.0)
        ->and($original->allowSunglasses)->toBeFalse();
});

it('re-validates the ratio bounds when cloning', function (): void {
    (new FaceRules)->with(faceRatioMin: 90.0);
})->throws(InvalidProfile::class, 'face_ratio_min');
