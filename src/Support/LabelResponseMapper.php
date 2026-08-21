<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Support;

use Thecyrilcril\Rekognition\Results\DetectedLabel;
use Thecyrilcril\Rekognition\Results\ImageQuality;
use Thecyrilcril\Rekognition\Results\LabelVerdict;
use Thecyrilcril\Rekognition\Rules\LabelRules;

/**
 * Turns a raw DetectLabels response into a verdict. Shared by the real
 * analyzer and the testing fake.
 *
 * @internal
 */
final readonly class LabelResponseMapper
{
    /**
     * @param  array<array-key, mixed>  $response  the DetectLabels result as an array
     */
    public static function toVerdict(array $response, int $imageWidth, int $imageHeight, LabelRules $rules): LabelVerdict
    {
        $labels = array_map(
            static fn (array $label): DetectedLabel => DetectedLabel::fromAws($label, $imageWidth, $imageHeight),
            AwsResponse::listOfArrays($response, 'Labels'),
        );

        $quality = ImageQuality::fromAws(AwsResponse::array(AwsResponse::array($response, 'ImageProperties'), 'Quality'));

        return LabelVerdict::evaluate($labels, $quality, $imageWidth, $imageHeight, $rules);
    }
}
