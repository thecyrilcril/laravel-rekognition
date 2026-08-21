<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Analyzers;

use Aws\Rekognition\RekognitionClient as SdkClient;
use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesText;
use Thecyrilcril\Rekognition\Exceptions\TransportFailed;
use Thecyrilcril\Rekognition\Results\DetectedText;
use Thecyrilcril\Rekognition\Results\TextVerdict;
use Thecyrilcril\Rekognition\Rules\TextRules;
use Thecyrilcril\Rekognition\Support\AwsResponse;
use Thecyrilcril\Rekognition\Support\ImageProbe;
use Thecyrilcril\Rekognition\Support\ImageSource;
use Thecyrilcril\Rekognition\Support\ProfileRepository;
use Throwable;

final class TextAnalyzer implements AnalyzesText
{
    /** @var list<string> */
    private const array KEPT_TYPES = ['LINE', 'WORD'];

    private ?TextRules $rules = null;

    public function __construct(
        private readonly SdkClient $client,
        private readonly ProfileRepository $profiles,
        private readonly ImageProbe $probe = new ImageProbe,
    ) {}

    #[Override]
    public function profile(?string $name): static
    {
        $clone = clone $this;
        $clone->rules = $this->profiles->text($name);

        return $clone;
    }

    #[Override]
    public function with(
        ?float $minConfidence = null,
        ?string $expected = null,
        ?bool $normaliseZeroO = null,
        ?bool $normaliseOneI = null,
        ?bool $normaliseEightB = null,
        ?bool $normaliseCase = null,
        ?bool $normaliseWhitespace = null,
    ): static {
        $clone = clone $this;
        $clone->rules = $this->rules()->with(
            minConfidence: $minConfidence,
            expected: $expected,
            normaliseZeroO: $normaliseZeroO,
            normaliseOneI: $normaliseOneI,
            normaliseEightB: $normaliseEightB,
            normaliseCase: $normaliseCase,
            normaliseWhitespace: $normaliseWhitespace,
        );

        return $clone;
    }

    #[Override]
    public function expect(string $expected): static
    {
        return $this->with(expected: $expected);
    }

    #[Override]
    public function analyze(ImageSource|string $image): TextVerdict
    {
        $source = is_string($image) ? ImageSource::fromPath($image) : $image;
        $info = $this->probe->probe($source);
        $rules = $this->rules();

        try {
            $result = $this->client->detectText([
                'Image' => ['Bytes' => $source->bytes],
            ]);
        } catch (Throwable $exception) {
            throw TransportFailed::during('DetectText', $exception);
        }

        $texts = [];

        foreach (AwsResponse::listOfArrays($result->toArray(), 'TextDetections') as $detection) {
            $text = DetectedText::fromAws($detection, $info->width, $info->height);

            if (in_array($text->type, self::KEPT_TYPES, true) && $text->confidence >= $rules->minConfidence) {
                $texts[] = $text;
            }
        }

        return TextVerdict::evaluate($texts, $rules);
    }

    /**
     * Rules resolved so far: built-in defaults when no profile was selected.
     */
    public function rules(): TextRules
    {
        return $this->rules ??= $this->profiles->text(null);
    }

    public function client(): SdkClient
    {
        return $this->client;
    }
}
