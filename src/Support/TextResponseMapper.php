<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Support;

use Thecyrilcril\Rekognition\Results\DetectedText;
use Thecyrilcril\Rekognition\Results\TextVerdict;
use Thecyrilcril\Rekognition\Rules\TextRules;

/**
 * Turns a raw DetectText response into a verdict, keeping only LINE and
 * WORD detections at or above the confidence threshold. Shared by the real
 * analyzer and the testing fake.
 *
 * @internal
 */
final readonly class TextResponseMapper
{
    /** @var list<string> */
    private const array KEPT_TYPES = ['LINE', 'WORD'];

    /**
     * @param  array<array-key, mixed>  $response  the DetectText result as an array
     */
    public static function toVerdict(array $response, int $imageWidth, int $imageHeight, TextRules $rules): TextVerdict
    {
        $texts = [];

        foreach (AwsResponse::listOfArrays($response, 'TextDetections') as $detection) {
            $text = DetectedText::fromAws($detection, $imageWidth, $imageHeight);

            if (in_array($text->type, self::KEPT_TYPES, true) && $text->confidence >= $rules->minConfidence) {
                $texts[] = $text;
            }
        }

        return TextVerdict::evaluate($texts, $rules);
    }
}
