<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Results;

use Thecyrilcril\Rekognition\Support\AwsResponse;

/**
 * One face from DetectFaces (Attributes: ALL), with its box in pixels.
 */
final readonly class DetectedFace
{
    public function __construct(
        public float $confidence,
        public BoundingBox $box,
        public float $pitch,
        public float $roll,
        public float $yaw,
        public float $brightness,
        public float $sharpness,
        public bool $eyesOpen,
        public float $eyesOpenConfidence,
        public bool $sunglasses,
        public float $sunglassesConfidence,
        public bool $smiling,
        public float $smileConfidence,
    ) {}

    /**
     * @param  array<array-key, mixed>  $detail  one FaceDetails[] entry
     */
    public static function fromAws(array $detail, int $imageWidth, int $imageHeight): self
    {
        $pose = AwsResponse::array($detail, 'Pose');
        $quality = AwsResponse::array($detail, 'Quality');
        $eyes = AwsResponse::array($detail, 'EyesOpen');
        $sunglasses = AwsResponse::array($detail, 'Sunglasses');
        $smile = AwsResponse::array($detail, 'Smile');

        return new self(
            confidence: AwsResponse::float($detail, 'Confidence'),
            box: BoundingBox::fromFractions(AwsResponse::array($detail, 'BoundingBox'), $imageWidth, $imageHeight),
            pitch: AwsResponse::float($pose, 'Pitch'),
            roll: AwsResponse::float($pose, 'Roll'),
            yaw: AwsResponse::float($pose, 'Yaw'),
            brightness: AwsResponse::float($quality, 'Brightness'),
            sharpness: AwsResponse::float($quality, 'Sharpness'),
            eyesOpen: AwsResponse::bool($eyes, 'Value'),
            eyesOpenConfidence: AwsResponse::float($eyes, 'Confidence'),
            sunglasses: AwsResponse::bool($sunglasses, 'Value'),
            sunglassesConfidence: AwsResponse::float($sunglasses, 'Confidence'),
            smiling: AwsResponse::bool($smile, 'Value'),
            smileConfidence: AwsResponse::float($smile, 'Confidence'),
        );
    }

    /**
     * @return array<string, scalar|array<string, int>>
     */
    public function toArray(): array
    {
        return [
            'confidence' => $this->confidence,
            'box' => $this->box->toArray(),
            'pitch' => $this->pitch,
            'roll' => $this->roll,
            'yaw' => $this->yaw,
            'brightness' => $this->brightness,
            'sharpness' => $this->sharpness,
            'eyes_open' => $this->eyesOpen,
            'eyes_open_confidence' => $this->eyesOpenConfidence,
            'sunglasses' => $this->sunglasses,
            'sunglasses_confidence' => $this->sunglassesConfidence,
            'smiling' => $this->smiling,
            'smile_confidence' => $this->smileConfidence,
        ];
    }
}
