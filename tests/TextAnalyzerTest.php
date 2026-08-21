<?php

declare(strict_types=1);

use Aws\Rekognition\RekognitionClient as SdkClient;
use Thecyrilcril\Rekognition\Analyzers\TextAnalyzer;
use Thecyrilcril\Rekognition\Exceptions\UnknownProfile;
use Thecyrilcril\Rekognition\Facades\Rekognition;
use Thecyrilcril\Rekognition\Rules\TextRules;

it('uses the built-in defaults until a profile is selected', function (): void {
    $analyzer = Rekognition::text();

    expect($analyzer)->toBeInstanceOf(TextAnalyzer::class)
        ->and($analyzer->rules())->toEqual(new TextRules)
        ->and($analyzer->client())->toBe(app(SdkClient::class));
});

it('selects a profile on a new instance and leaves the container one untouched', function (): void {
    $base = Rekognition::text();
    $profiled = $base->profile('default');

    expect($profiled)->not->toBe($base)
        ->and($profiled->rules()->minConfidence)->toBe(80.0)
        ->and($base->rules())->toEqual(new TextRules);
});

it('throws for an unknown profile', function (): void {
    Rekognition::text()->profile('nope');
})->throws(UnknownProfile::class, '[nope]');
