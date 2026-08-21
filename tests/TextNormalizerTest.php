<?php

declare(strict_types=1);

use Thecyrilcril\Rekognition\Rules\TextRules;
use Thecyrilcril\Rekognition\Support\TextNormalizer;

it('applies every normalisation by default', function (): void {
    $normalizer = new TextNormalizer(new TextRules);

    expect($normalizer->normalise(" ab c-\tOil\n8B "))->toBe('A8C-01188');
});

it('maps confusable characters in both cases', function (): void {
    $normalizer = new TextNormalizer(new TextRules);

    expect($normalizer->normalise('oO iI l bB'))->toBe('0011188');
});

it('honours each switch independently', function (TextRules $rules, string $input, string $expected): void {
    expect((new TextNormalizer($rules))->normalise($input))->toBe($expected);
})->with([
    'no case' => [new TextRules(normaliseCase: false, normaliseZeroO: false, normaliseOneI: false, normaliseEightB: false), 'Ab 1', 'Ab1'],
    'no whitespace' => [new TextRules(normaliseWhitespace: false, normaliseZeroO: false, normaliseOneI: false, normaliseEightB: false), 'a b', 'A B'],
    'no zero/O' => [new TextRules(normaliseZeroO: false), 'O0', 'O0'],
    'no one/I' => [new TextRules(normaliseOneI: false), 'Il1', 'IL1'],
    'no eight/B' => [new TextRules(normaliseEightB: false), 'B8', 'B8'],
    'nothing' => [new TextRules(normaliseZeroO: false, normaliseOneI: false, normaliseEightB: false, normaliseCase: false, normaliseWhitespace: false), ' oIlb ', ' oIlb '],
]);
