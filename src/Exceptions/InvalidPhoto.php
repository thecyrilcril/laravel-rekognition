<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Exceptions;

use InvalidArgumentException;
use Thecyrilcril\Rekognition\Results\Reason;
use Thecyrilcril\Rekognition\Rules\FaceRules;

/**
 * A face rule failed on the validation path. One factory per reason, each
 * with the plain-language message shown to the person who took the photo.
 */
final class InvalidPhoto extends RekognitionException
{
    private function __construct(
        private readonly Reason $reason,
        string $message,
    ) {
        parent::__construct($message);
    }

    public function reason(): Reason
    {
        return $this->reason;
    }

    /**
     * @throws InvalidArgumentException when the reason is not a face reason
     */
    public static function fromReason(Reason $reason, FaceRules $rules): self
    {
        return match ($reason) {
            Reason::NoFaceDetected => self::noFaceDetected(),
            Reason::MultipleFacesDetected => self::multipleFacesDetected(),
            Reason::SunglassesDetected => self::sunglassesDetected(),
            Reason::NotFacingCamera => self::notFacingCamera(),
            Reason::EyesClosed => self::eyesClosed(),
            Reason::PoorLighting => self::poorLighting(),
            Reason::TooBlurry => self::tooBlurry(),
            Reason::ImproperFraming => self::improperFraming($rules->faceRatioMin, $rules->faceRatioMax),
            Reason::SmilingDetected => self::smilingDetected(),
            default => throw new InvalidArgumentException(sprintf('[%s] is not a face reason.', $reason->value)),
        };
    }

    public static function noFaceDetected(): self
    {
        return new self(Reason::NoFaceDetected, 'No face detected in the photo.');
    }

    public static function multipleFacesDetected(): self
    {
        return new self(Reason::MultipleFacesDetected, 'Multiple faces detected — please upload a photo with only one face.');
    }

    public static function sunglassesDetected(): self
    {
        return new self(Reason::SunglassesDetected, 'Please remove sunglasses before taking the photo.');
    }

    public static function notFacingCamera(): self
    {
        return new self(Reason::NotFacingCamera, 'Please upload a photo with your face looking directly at the camera.');
    }

    public static function eyesClosed(): self
    {
        return new self(Reason::EyesClosed, 'Please keep both eyes open in the photo.');
    }

    public static function poorLighting(): self
    {
        return new self(Reason::PoorLighting, 'Photo is too dark or unclear — please improve lighting.');
    }

    public static function tooBlurry(): self
    {
        return new self(Reason::TooBlurry, 'Photo is too blurry — please upload a clearer photo.');
    }

    public static function improperFraming(float $ratioMin, float $ratioMax): self
    {
        return new self(Reason::ImproperFraming, sprintf(
            'Please upload a photo with your face covering %s%%–%s%% of the frame.',
            self::percent($ratioMin),
            self::percent($ratioMax),
        ));
    }

    public static function smilingDetected(): self
    {
        return new self(Reason::SmilingDetected, 'Please do not smile in the photo.');
    }

    private static function percent(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }
}
