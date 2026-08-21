<?php

declare(strict_types=1);

use Thecyrilcril\Rekognition\Exceptions\InvalidProfile;
use Thecyrilcril\Rekognition\Exceptions\UnknownProfile;
use Thecyrilcril\Rekognition\Rules\FaceRules;
use Thecyrilcril\Rekognition\Rules\LabelRules;
use Thecyrilcril\Rekognition\Rules\TextRules;
use Thecyrilcril\Rekognition\Support\ProfileRepository;

function profiles(): ProfileRepository
{
    return app(ProfileRepository::class);
}

// Covers AE9.
it('resolves the proof label profile and overrides per call without touching the original', function (): void {
    $proof = profiles()->labels('proof');
    $strict = $proof->with(minLabelConfidence: 90.0);

    expect($proof->minLabelConfidence)->toBe(70.0)
        ->and($strict->minLabelConfidence)->toBe(90.0)
        ->and($proof->minLabelConfidence)->toBe(70.0)
        ->and($proof->requiredAnyOf)->toContain('Bin', 'Courtyard', 'Gate');
});

it('returns built-in defaults when no profile name is given', function (): void {
    expect(profiles()->faces(null))->toEqual(new FaceRules)
        ->and(profiles()->labels(null))->toEqual(new LabelRules)
        ->and(profiles()->text(null))->toEqual(new TextRules);
});

it('ships a strict passport profile equal to the built-in defaults', function (): void {
    expect(profiles()->faces('passport'))->toEqual(new FaceRules);
});

it('ships an avatar profile that allows smiles with a wider ratio range than passport', function (): void {
    $passport = profiles()->faces('passport');
    $avatar = profiles()->faces('avatar');

    expect($avatar->allowSmile)->toBeTrue()
        ->and($avatar->allowSunglasses)->toBeFalse()
        ->and($avatar->requireSingleFace)->toBeTrue()
        ->and($avatar->maxPoseDeviation)->toBe(25.0)
        ->and($avatar->faceRatioMin)->toBeLessThan($passport->faceRatioMin)
        ->and($avatar->faceRatioMax)->toBeGreaterThan($passport->faceRatioMax);
});

it('ships a default text profile', function (): void {
    expect(profiles()->text('default'))->toEqual(new TextRules);
});

it('throws UnknownProfile listing the available names', function (): void {
    profiles()->faces('selfie');
})->throws(UnknownProfile::class, 'Unknown Rekognition faces profile [selfie]. Available: passport, avatar.');

it('reports none when a capability has no profiles configured', function (): void {
    (new ProfileRepository([]))->text('default');
})->throws(UnknownProfile::class, 'Unknown Rekognition text profile [default]. Available: none.');

it('validates lazily so a broken profile only fails when it is read', function (): void {
    $repository = new ProfileRepository([
        'faces' => ['passport' => ['min_sharpness' => 'high']],
        'labels' => ['proof' => []],
    ]);

    expect($repository->labels('proof'))->toBeInstanceOf(LabelRules::class);

    $repository->faces('passport');
})->throws(InvalidProfile::class, '[passport]');

it('reads profiles from config when resolved from the container', function (): void {
    config()->set('rekognition.profiles.labels.proof.min_label_confidence', 95.0);
    app()->forgetInstance(ProfileRepository::class);

    expect(profiles()->labels('proof')->minLabelConfidence)->toBe(95.0);
});
