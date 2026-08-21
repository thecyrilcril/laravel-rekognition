<?php

declare(strict_types=1);

use Aws\Rekognition\RekognitionClient as SdkClient;
use Thecyrilcril\Rekognition\Analyzers\LabelAnalyzer;
use Thecyrilcril\Rekognition\Exceptions\UnknownProfile;
use Thecyrilcril\Rekognition\Facades\Rekognition;
use Thecyrilcril\Rekognition\Rules\LabelRules;

it('uses the built-in defaults until a profile is selected', function (): void {
    $analyzer = Rekognition::labels();

    expect($analyzer)->toBeInstanceOf(LabelAnalyzer::class)
        ->and($analyzer->rules())->toEqual(new LabelRules)
        ->and($analyzer->client())->toBe(app(SdkClient::class));
});

it('selects a profile on a new instance and leaves the container one untouched', function (): void {
    $base = Rekognition::labels();
    $profiled = $base->profile('proof');

    expect($profiled)->not->toBe($base)
        ->and($profiled->rules()->maxLabels)->toBe(25)
        ->and($base->rules())->toEqual(new LabelRules);
});

it('throws for an unknown profile', function (): void {
    Rekognition::labels()->profile('nope');
})->throws(UnknownProfile::class, '[nope]');
