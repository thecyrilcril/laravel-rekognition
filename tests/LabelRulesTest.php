<?php

declare(strict_types=1);

use Thecyrilcril\Rekognition\Exceptions\InvalidProfile;
use Thecyrilcril\Rekognition\Rules\LabelRules;

it('ships sensible defaults', function (): void {
    $rules = new LabelRules;

    expect($rules->minLabelConfidence)->toBe(70.0)
        ->and($rules->requiredAnyOf)->toBe([])
        ->and($rules->forbidden)->toBe([])
        ->and($rules->maxLabels)->toBe(25)
        ->and($rules->minImageBrightness)->toBe(20.0)
        ->and($rules->minImageSharpness)->toBe(30.0);
});

it('builds from a snake_case array', function (): void {
    $rules = LabelRules::fromArray([
        'min_label_confidence' => 85,
        'required_any_of' => ['Bin', 'Trash'],
        'forbidden' => ['Person'],
        'max_labels' => 10,
    ], 'proof');

    expect($rules->minLabelConfidence)->toBe(85.0)
        ->and($rules->requiredAnyOf)->toBe(['Bin', 'Trash'])
        ->and($rules->forbidden)->toBe(['Person'])
        ->and($rules->maxLabels)->toBe(10)
        ->and($rules->minImageBrightness)->toBe(20.0);
});

it('rejects bad values per key', function (string $key, mixed $value, string $fragment): void {
    LabelRules::fromArray([$key => $value], 'proof');
})->with([
    ['min_label_confidence', 'x', 'min_label_confidence must be a number between 0 and 100'],
    ['min_image_brightness', 101, 'min_image_brightness'],
    ['min_image_sharpness', -0.1, 'min_image_sharpness'],
    ['max_labels', 0, 'max_labels must be an integer between 1 and 1000'],
    ['max_labels', 1001, 'max_labels'],
    ['max_labels', '25', 'max_labels'],
    ['required_any_of', 'Bin', 'required_any_of must be a list of strings'],
    ['required_any_of', [1], 'required_any_of'],
    ['forbidden', ['a' => 'b'], 'forbidden must be a list of strings'],
])->throws(InvalidProfile::class);

it('rejects unknown keys', function (): void {
    LabelRules::fromArray(['minimum' => 1], 'proof');
})->throws(InvalidProfile::class, 'Unknown key [minimum]');

it('clones with named overrides and leaves the original untouched', function (): void {
    $original = new LabelRules;
    $clone = $original->with(minLabelConfidence: 90.0, forbidden: ['Person']);

    expect($clone->minLabelConfidence)->toBe(90.0)
        ->and($clone->forbidden)->toBe(['Person'])
        ->and($clone->maxLabels)->toBe(25)
        ->and($original->minLabelConfidence)->toBe(70.0)
        ->and($original->forbidden)->toBe([]);
});
