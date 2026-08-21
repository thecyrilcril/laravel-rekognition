<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Analyzers;

use Aws\Rekognition\RekognitionClient as SdkClient;
use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesLabels;
use Thecyrilcril\Rekognition\Exceptions\TransportFailed;
use Thecyrilcril\Rekognition\Results\LabelVerdict;
use Thecyrilcril\Rekognition\Rules\LabelRules;
use Thecyrilcril\Rekognition\Support\ImageProbe;
use Thecyrilcril\Rekognition\Support\ImageSource;
use Thecyrilcril\Rekognition\Support\LabelResponseMapper;
use Thecyrilcril\Rekognition\Support\ProfileRepository;
use Throwable;

final class LabelAnalyzer implements AnalyzesLabels
{
    private ?LabelRules $rules = null;

    public function __construct(
        private readonly SdkClient $client,
        private readonly ProfileRepository $profiles,
        private readonly ImageProbe $probe = new ImageProbe,
    ) {}

    #[Override]
    public function profile(?string $name): static
    {
        $clone = clone $this;
        $clone->rules = $this->profiles->labels($name);

        return $clone;
    }

    #[Override]
    public function with(
        ?float $minLabelConfidence = null,
        ?array $requiredAnyOf = null,
        ?array $forbidden = null,
        ?int $maxLabels = null,
        ?float $minImageBrightness = null,
        ?float $minImageSharpness = null,
    ): static {
        $clone = clone $this;
        $clone->rules = $this->rules()->with(
            minLabelConfidence: $minLabelConfidence,
            requiredAnyOf: $requiredAnyOf,
            forbidden: $forbidden,
            maxLabels: $maxLabels,
            minImageBrightness: $minImageBrightness,
            minImageSharpness: $minImageSharpness,
        );

        return $clone;
    }

    #[Override]
    public function analyze(ImageSource|string $image): LabelVerdict
    {
        $source = is_string($image) ? ImageSource::fromPath($image) : $image;
        $info = $this->probe->probe($source);
        $rules = $this->rules();

        try {
            $result = $this->client->detectLabels([
                'Image' => ['Bytes' => $source->bytes],
                'Features' => ['GENERAL_LABELS', 'IMAGE_PROPERTIES'],
                'MaxLabels' => $rules->maxLabels,
                'MinConfidence' => $rules->minLabelConfidence,
            ]);
        } catch (Throwable $exception) {
            throw TransportFailed::during('DetectLabels', $exception);
        }

        return LabelResponseMapper::toVerdict($result->toArray(), $info->width, $info->height, $rules);
    }

    /**
     * Rules resolved so far: built-in defaults when no profile was selected.
     */
    public function rules(): LabelRules
    {
        return $this->rules ??= $this->profiles->labels(null);
    }

    public function client(): SdkClient
    {
        return $this->client;
    }
}
