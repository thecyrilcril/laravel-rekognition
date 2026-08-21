<?php

declare(strict_types=1);

use Thecyrilcril\Rekognition\Exceptions\InvalidProfile;
use Thecyrilcril\Rekognition\Rules\TextRules;

it('ships defaults with every normalisation on', function (): void {
    $rules = new TextRules;

    expect($rules->minConfidence)->toBe(80.0)
        ->and($rules->expected)->toBeNull()
        ->and($rules->normaliseZeroO)->toBeTrue()
        ->and($rules->normaliseOneI)->toBeTrue()
        ->and($rules->normaliseEightB)->toBeTrue()
        ->and($rules->normaliseCase)->toBeTrue()
        ->and($rules->normaliseWhitespace)->toBeTrue();
});

it('builds from a snake_case array', function (): void {
    $rules = TextRules::fromArray([
        'min_confidence' => 60,
        'expected' => 'BIN-001',
        'normalise_case' => false,
    ], 'default');

    expect($rules->minConfidence)->toBe(60.0)
        ->and($rules->expected)->toBe('BIN-001')
        ->and($rules->normaliseCase)->toBeFalse()
        ->and($rules->normaliseZeroO)->toBeTrue();
});

it('rejects bad values per key', function (string $key, mixed $value, string $fragment): void {
    TextRules::fromArray([$key => $value], 'default');
})->with([
    ['min_confidence', 'high', 'min_confidence must be a number between 0 and 100'],
    ['expected', 123, 'expected must be a string or null'],
    ['normalise_zero_o', 1, 'must be a boolean'],
    ['normalise_one_i', 'true', 'must be a boolean'],
    ['normalise_eight_b', null, 'must be a boolean'],
    ['normalise_case', 0, 'must be a boolean'],
    ['normalise_whitespace', [], 'must be a boolean'],
])->throws(InvalidProfile::class);

it('rejects unknown keys', function (): void {
    TextRules::fromArray(['normalize_case' => true], 'default');
})->throws(InvalidProfile::class, 'Unknown key [normalize_case]');

it('clones with named overrides and leaves the original untouched', function (): void {
    $original = new TextRules;
    $clone = $original->with(expected: 'ABC', normaliseWhitespace: false);

    expect($clone->expected)->toBe('ABC')
        ->and($clone->normaliseWhitespace)->toBeFalse()
        ->and($clone->minConfidence)->toBe(80.0)
        ->and($original->expected)->toBeNull()
        ->and($original->normaliseWhitespace)->toBeTrue();
});
