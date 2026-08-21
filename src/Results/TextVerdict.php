<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Results;

use Thecyrilcril\Rekognition\Rules\TextRules;
use Thecyrilcril\Rekognition\Support\TextNormalizer;

/**
 * Outcome of a text analysis: the LINE and WORD readings that cleared the
 * confidence threshold, the expected value, and how they compared.
 */
final readonly class TextVerdict
{
    /**
     * @param  list<DetectedText>  $texts
     */
    public function __construct(
        public array $texts,
        public ?string $expected,
        public TextOutcome $outcome,
    ) {}

    /**
     * @param  list<DetectedText>  $texts  already filtered by confidence
     */
    public static function evaluate(array $texts, TextRules $rules): self
    {
        return new self($texts, $rules->expected, self::compare($texts, $rules));
    }

    public function passes(): bool
    {
        return $this->outcome === TextOutcome::Matched || $this->outcome === TextOutcome::NotCompared;
    }

    /**
     * @return list<Reason>
     */
    public function reasons(): array
    {
        return match ($this->outcome) {
            TextOutcome::Unread => [Reason::TextUnread],
            TextOutcome::Mismatched => [Reason::TextMismatched],
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    public function lines(): array
    {
        return $this->ofType('LINE');
    }

    /**
     * @return list<string>
     */
    public function words(): array
    {
        return $this->ofType('WORD');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'outcome' => $this->outcome->value,
            'passes' => $this->passes(),
            'reasons' => array_map(static fn (Reason $reason): string => $reason->value, $this->reasons()),
            'expected' => $this->expected,
            'texts' => array_map(static fn (DetectedText $text): array => $text->toArray(), $this->texts),
        ];
    }

    /**
     * @param  list<DetectedText>  $texts
     */
    private static function compare(array $texts, TextRules $rules): TextOutcome
    {
        if ($texts === []) {
            return TextOutcome::Unread;
        }

        if ($rules->expected === null) {
            return TextOutcome::NotCompared;
        }

        $normalizer = new TextNormalizer($rules);
        $expected = $normalizer->normalise($rules->expected);

        foreach ($texts as $text) {
            if ($normalizer->normalise($text->text) === $expected) {
                return TextOutcome::Matched;
            }
        }

        return TextOutcome::Mismatched;
    }

    /**
     * @return list<string>
     */
    private function ofType(string $type): array
    {
        $values = [];

        foreach ($this->texts as $text) {
            if ($text->type === $type) {
                $values[] = $text->text;
            }
        }

        return $values;
    }
}
