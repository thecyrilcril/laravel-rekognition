<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Testing;

use Override;
use PHPUnit\Framework\Assert;
use Thecyrilcril\Rekognition\Contracts\AnalyzesFaces;
use Thecyrilcril\Rekognition\Contracts\AnalyzesLabels;
use Thecyrilcril\Rekognition\Contracts\AnalyzesText;
use Thecyrilcril\Rekognition\Contracts\RekognitionClient;
use Thecyrilcril\Rekognition\Exceptions\RekognitionException;
use Thecyrilcril\Rekognition\Support\ImageSource;
use Thecyrilcril\Rekognition\Support\ProfileRepository;

/**
 * In-memory stand-in for the manager. The fake analyzers it hands out honour
 * profile() / with() with the real rules and run seeded AWS-shaped responses
 * through the real verdict mapping, so a consumer test exercises the same
 * rule evaluation as production without an AWS call or a real image file.
 *
 * Seeds are FIFO queues per capability; a drained queue answers with an
 * empty response (no faces, no labels, no text). A queued failure is thrown
 * by the next call of any capability, and that call is still recorded.
 */
final class RekognitionFake implements RekognitionClient
{
    /** The frame size assumed for every fake call, since no image is probed. */
    public const int IMAGE_WIDTH = 1000;

    public const int IMAGE_HEIGHT = 1000;

    private readonly ProfileRepository $profiles;

    /** @var list<array<array-key, mixed>> */
    private array $faceResponses = [];

    /** @var list<array<array-key, mixed>> */
    private array $labelResponses = [];

    /** @var list<array<array-key, mixed>> */
    private array $textResponses = [];

    /** @var list<RekognitionException> */
    private array $failures = [];

    /** @var list<RecordedCall> */
    private array $calls = [];

    public function __construct(?ProfileRepository $profiles = null)
    {
        $this->profiles = $profiles ?? new ProfileRepository([]);
    }

    #[Override]
    public function faces(): AnalyzesFaces
    {
        return new FakeFaceAnalyzer($this, $this->profiles);
    }

    #[Override]
    public function labels(): AnalyzesLabels
    {
        return new FakeLabelAnalyzer($this, $this->profiles);
    }

    #[Override]
    public function text(): AnalyzesText
    {
        return new FakeTextAnalyzer($this, $this->profiles);
    }

    /**
     * Queue a DetectFaces response.
     *
     * @param  list<array<string, mixed>>  $faceDetails  AWS FaceDetails entries
     */
    public function seedFaces(array $faceDetails): self
    {
        $this->faceResponses[] = ['FaceDetails' => $faceDetails];

        return $this;
    }

    /**
     * Queue a DetectLabels response. Quality values not given default to 100
     * so a seeded label set passes the quality rules unless you say otherwise.
     *
     * @param  list<array<string, mixed>>  $labels  AWS Labels entries
     * @param  array<string, float|int>  $quality  Brightness / Sharpness / Contrast
     */
    public function seedLabels(array $labels, array $quality = []): self
    {
        $this->labelResponses[] = [
            'Labels' => $labels,
            'ImageProperties' => [
                'Quality' => $quality + ['Brightness' => 100.0, 'Sharpness' => 100.0, 'Contrast' => 100.0],
            ],
        ];

        return $this;
    }

    /**
     * Queue a DetectText response.
     *
     * @param  list<array<string, mixed>>  $textDetections  AWS TextDetections entries
     */
    public function seedText(array $textDetections): self
    {
        $this->textResponses[] = ['TextDetections' => $textDetections];

        return $this;
    }

    /**
     * Make the next call (of any capability) throw this exception, typically
     * a TransportFailed or InvalidImage, so a consumer can test its own
     * outage and pre-validation handling.
     */
    public function failWith(RekognitionException $exception): self
    {
        $this->failures[] = $exception;

        return $this;
    }

    /**
     * @return list<RecordedCall>
     */
    public function calls(): array
    {
        return $this->calls;
    }

    public function assertFacesAnalyzed(?callable $callback = null): void
    {
        $this->assertAnalyzed('faces', $callback);
    }

    public function assertLabelsAnalyzed(?callable $callback = null): void
    {
        $this->assertAnalyzed('labels', $callback);
    }

    public function assertTextAnalyzed(?callable $callback = null): void
    {
        $this->assertAnalyzed('text', $callback);
    }

    public function assertNothingAnalyzed(): void
    {
        $count = count($this->calls);
        $capabilities = implode(', ', array_map(static fn (RecordedCall $call): string => $call->capability, $this->calls));

        Assert::assertSame(0, $count, sprintf(
            'Expected nothing to have been analyzed, but %d %s recorded (%s).',
            $count,
            $count === 1 ? 'call was' : 'calls were',
            $capabilities,
        ));
    }

    /**
     * Record a call and hand back the next seeded response for the
     * capability. Called by the fake analyzers.
     *
     * @param  'faces'|'labels'|'text'  $capability
     * @return array<array-key, mixed>
     *
     * @internal
     *
     * @throws RekognitionException when a failure was queued
     */
    public function respond(string $capability, ImageSource|string $image, ?string $profile): array
    {
        $this->calls[] = new RecordedCall(
            $capability,
            is_string($image) ? $image : $image->path,
            self::byteLength($image),
            $profile,
        );

        $failure = array_shift($this->failures);

        if ($failure !== null) {
            throw $failure;
        }

        return match ($capability) {
            'faces' => array_shift($this->faceResponses) ?? [],
            'labels' => array_shift($this->labelResponses) ?? [],
            'text' => array_shift($this->textResponses) ?? [],
        };
    }

    /**
     * @param  'faces'|'labels'|'text'  $capability
     */
    private function assertAnalyzed(string $capability, ?callable $callback): void
    {
        $calls = array_values(array_filter(
            $this->calls,
            static fn (RecordedCall $call): bool => $call->capability === $capability,
        ));

        Assert::assertNotSame([], $calls, sprintf(
            'Expected %s to have been analyzed, but no %s call was recorded.',
            $capability,
            $capability,
        ));

        if ($callback === null) {
            return;
        }

        $matched = array_filter($calls, static fn (RecordedCall $call): bool => (bool) $callback($call));

        Assert::assertNotSame([], $matched, sprintf(
            'Expected a %s call matching the callback, but none of the %d recorded %s %s did.',
            $capability,
            count($calls),
            $capability,
            count($calls) === 1 ? 'call' : 'calls',
        ));
    }

    /**
     * Bytes handed in, without requiring the path to exist.
     */
    private static function byteLength(ImageSource|string $image): int
    {
        if ($image instanceof ImageSource) {
            return strlen($image->bytes);
        }

        if (! is_file($image)) {
            return 0;
        }

        $size = filesize($image);

        return $size === false ? 0 : $size;
    }
}
