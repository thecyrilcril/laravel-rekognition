<?php

declare(strict_types=1);

use Thecyrilcril\Rekognition\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

/**
 * A passport-grade face: framed at 50% of a 1000×1000 frame, sharp, lit,
 * eyes open, no sunglasses, no smile, facing the camera.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function fakeFace(array $overrides = []): array
{
    return array_replace_recursive([
        'BoundingBox' => ['Width' => 0.5, 'Height' => 0.5, 'Left' => 0.25, 'Top' => 0.25],
        'Confidence' => 99.9,
        'Pose' => ['Roll' => 1.0, 'Yaw' => 2.0, 'Pitch' => 3.0],
        'Quality' => ['Brightness' => 80.0, 'Sharpness' => 90.0],
        'EyesOpen' => ['Value' => true, 'Confidence' => 60.0],
        'Sunglasses' => ['Value' => false, 'Confidence' => 99.0],
        'Smile' => ['Value' => false, 'Confidence' => 95.0],
    ], $overrides);
}
