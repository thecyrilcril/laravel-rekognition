<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Support;

use Thecyrilcril\Rekognition\Rules\TextRules;

/**
 * Folds OCR confusables so an expected value and a reading compare fairly:
 * whitespace removed, case folded to upper, and O/o→0, I/i/l→1, B/b→8 when
 * the matching switch is on. The same normaliser runs on both sides.
 */
final readonly class TextNormalizer
{
    public function __construct(private TextRules $rules) {}

    public function normalise(string $text): string
    {
        if ($this->rules->normaliseWhitespace) {
            $text = (string) preg_replace('/\s+/u', '', $text);
        }

        $map = [];

        if ($this->rules->normaliseZeroO) {
            $map += ['O' => '0', 'o' => '0'];
        }

        if ($this->rules->normaliseOneI) {
            $map += ['I' => '1', 'i' => '1', 'l' => '1'];
        }

        if ($this->rules->normaliseEightB) {
            $map += ['B' => '8', 'b' => '8'];
        }

        if ($map !== []) {
            $text = strtr($text, $map);
        }

        if ($this->rules->normaliseCase) {
            $text = mb_strtoupper($text);
        }

        return $text;
    }
}
