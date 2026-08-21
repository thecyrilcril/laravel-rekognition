<?php

declare(strict_types=1);

use Aws\Rekognition\RekognitionClient as SdkClient;
use Thecyrilcril\Rekognition\Analyzers\FaceAnalyzer;
use Thecyrilcril\Rekognition\Exceptions\UnknownProfile;
use Thecyrilcril\Rekognition\Facades\Rekognition;
use Thecyrilcril\Rekognition\Rules\FaceRules;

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
