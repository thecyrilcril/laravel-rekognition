<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Support;

use Thecyrilcril\Rekognition\Results\DetectedFace;
use Thecyrilcril\Rekognition\Results\FaceVerdict;
use Thecyrilcril\Rekognition\Rules\FaceRules;

/**
 * Turns a raw DetectFaces response into a verdict. The real analyzer and
 * the testing fake share this single path, so consumer tests exercise the
 * same mapping and rule evaluation that production does.
 *
 * @internal
 */
final readonly class FaceResponseMapper
{
    /**
     * @param  array<array-key, mixed>  $response  the DetectFaces result as an array
     */
    public static function toVerdict(array $response, int $imageWidth, int $imageHeight, FaceRules $rules): FaceVerdict
    {
        $faces = AwsResponse::listOfArrays($response, 'FaceDetails');
        $first = $faces === [] ? null : DetectedFace::fromAws($faces[0], $imageWidth, $imageHeight);

        return FaceVerdict::evaluate(count($faces), $first, $imageWidth, $imageHeight, $rules);
    }
}
