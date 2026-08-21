<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Results;

use Thecyrilcril\Rekognition\Support\AwsResponse;

/**
 * One DetectText entry (a LINE or a WORD) with its box in pixels.
 */
final readonly class DetectedText
{
    public function __construct(
        public string $text,
        public string $type,
        public int $id,
        public ?int $parentId,
        public float $confidence,
        public BoundingBox $box,
    ) {}

    /**
     * @param  array<array-key, mixed>  $detection  one TextDetections[] entry
     */
    public static function fromAws(array $detection, int $imageWidth, int $imageHeight): self
    {
        $id = $detection['Id'] ?? 0;
        $parentId = $detection['ParentId'] ?? null;

        return new self(
            text: AwsResponse::string($detection, 'DetectedText'),
            type: AwsResponse::string($detection, 'Type'),
            id: is_int($id) ? $id : 0,
            parentId: is_int($parentId) ? $parentId : null,
            confidence: AwsResponse::float($detection, 'Confidence'),
            box: BoundingBox::fromFractions(
                AwsResponse::array(AwsResponse::array($detection, 'Geometry'), 'BoundingBox'),
                $imageWidth,
                $imageHeight,
            ),
        );
    }

    /**
     * @return array{text: string, type: string, id: int, parent_id: int|null, confidence: float, box: array{left: int, top: int, width: int, height: int}}
     */
    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'type' => $this->type,
            'id' => $this->id,
            'parent_id' => $this->parentId,
            'confidence' => $this->confidence,
            'box' => $this->box->toArray(),
        ];
    }
}
