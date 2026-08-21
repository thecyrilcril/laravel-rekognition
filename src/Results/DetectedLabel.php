<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Results;

use Thecyrilcril\Rekognition\Support\AwsResponse;

/**
 * One DetectLabels entry: the name, its confidence, the parent taxonomy
 * names, and any instance boxes in pixels.
 */
final readonly class DetectedLabel
{
    /**
     * @param  list<string>  $parents
     * @param  list<BoundingBox>  $instances
     */
    public function __construct(
        public string $name,
        public float $confidence,
        public array $parents,
        public array $instances,
    ) {}

    /**
     * @param  array<array-key, mixed>  $label  one Labels[] entry
     */
    public static function fromAws(array $label, int $imageWidth, int $imageHeight): self
    {
        $parents = [];

        foreach (AwsResponse::listOfArrays($label, 'Parents') as $parent) {
            $name = AwsResponse::string($parent, 'Name');

            if ($name !== '') {
                $parents[] = $name;
            }
        }

        $instances = [];

        foreach (AwsResponse::listOfArrays($label, 'Instances') as $instance) {
            $instances[] = BoundingBox::fromFractions(AwsResponse::array($instance, 'BoundingBox'), $imageWidth, $imageHeight);
        }

        return new self(
            name: AwsResponse::string($label, 'Name'),
            confidence: AwsResponse::float($label, 'Confidence'),
            parents: $parents,
            instances: $instances,
        );
    }

    /**
     * Case-insensitive match on the label name or any parent name.
     */
    public function isOrDescendsFrom(string $name): bool
    {
        if ($this->is($name)) {
            return true;
        }

        foreach ($this->parents as $parent) {
            if (strcasecmp($parent, $name) === 0) {
                return true;
            }
        }

        return false;
    }

    public function is(string $name): bool
    {
        return strcasecmp($this->name, $name) === 0;
    }

    /**
     * @return array{name: string, confidence: float, parents: list<string>, instances: list<array{left: int, top: int, width: int, height: int}>}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'confidence' => $this->confidence,
            'parents' => $this->parents,
            'instances' => array_map(static fn (BoundingBox $box): array => $box->toArray(), $this->instances),
        ];
    }
}
