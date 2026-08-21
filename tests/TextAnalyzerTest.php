<?php

declare(strict_types=1);

use Aws\CommandInterface;
use Aws\Exception\AwsException;
use Aws\Rekognition\RekognitionClient as SdkClient;
use Aws\Result;
use Thecyrilcril\Rekognition\Analyzers\TextAnalyzer;
use Thecyrilcril\Rekognition\Exceptions\InvalidImage;
use Thecyrilcril\Rekognition\Exceptions\TransportFailed;
use Thecyrilcril\Rekognition\Exceptions\UnknownProfile;
use Thecyrilcril\Rekognition\Facades\Rekognition;
use Thecyrilcril\Rekognition\Results\Reason;
use Thecyrilcril\Rekognition\Results\TextOutcome;
use Thecyrilcril\Rekognition\Rules\TextRules;
use Thecyrilcril\Rekognition\Support\ImageSource;

/**
 * @param  list<array<string, mixed>>  $detections
 */
function mockDetectText(array $detections): void
{
    $mock = Mockery::mock(SdkClient::class);
    $mock->shouldReceive('detectText')
        ->once()
        ->with(Mockery::on(fn (array $args): bool => is_string($args['Image']['Bytes'])))
        ->andReturn(new Result(['TextDetections' => $detections]));

    app()->instance(SdkClient::class, $mock);
}

/**
 * @return array<string, mixed>
 */
function detection(string $text, float $confidence, string $type = 'LINE', int $id = 0, ?int $parentId = null): array
{
    return [
        'DetectedText' => $text,
        'Type' => $type,
        'Id' => $id,
        'ParentId' => $parentId,
        'Confidence' => $confidence,
        'Geometry' => ['BoundingBox' => ['Width' => 0.5, 'Height' => 0.25, 'Left' => 0.25, 'Top' => 0.0]],
    ];
}

it('uses the built-in defaults until a profile is selected', function (): void {
    $analyzer = Rekognition::text();

    expect($analyzer)->toBeInstanceOf(TextAnalyzer::class)
        ->and($analyzer->rules())->toEqual(new TextRules)
        ->and($analyzer->client())->toBe(app(SdkClient::class));
});

it('selects a profile on a new instance and leaves the container one untouched', function (): void {
    $base = Rekognition::text();
    $profiled = $base->profile('default');

    expect($profiled)->not->toBe($base)
        ->and($profiled->rules()->minConfidence)->toBe(80.0)
        ->and($base->rules())->toEqual(new TextRules);
});

it('throws for an unknown profile', function (): void {
    Rekognition::text()->profile('nope');
})->throws(UnknownProfile::class, '[nope]');

it('sets the expected value on a new instance', function (): void {
    $base = Rekognition::text();
    $expecting = $base->expect('ABC-123');

    expect($expecting)->not->toBe($base)
        ->and($expecting->rules()->expected)->toBe('ABC-123')
        ->and($base->rules()->expected)->toBeNull()
        ->and($base->with(minConfidence: 50.0)->rules()->minConfidence)->toBe(50.0);
});

it('matches a normalised reading against the expected value', function (): void {
    mockDetectText([detection('ABC-l23', 85.0), detection('ABC-l23', 85.0, 'WORD', 1, 0)]);

    $verdict = Rekognition::text()->expect('ABC-123')->analyze(__DIR__.'/Fixtures/valid.jpg');

    expect($verdict->outcome)->toBe(TextOutcome::Matched)
        ->and($verdict->passes())->toBeTrue()
        ->and($verdict->reasons())->toBe([])
        ->and($verdict->expected)->toBe('ABC-123')
        ->and($verdict->texts)->toHaveCount(2)
        ->and($verdict->texts[0]->text)->toBe('ABC-l23')
        ->and($verdict->texts[0]->type)->toBe('LINE')
        ->and($verdict->texts[0]->confidence)->toBe(85.0)
        ->and($verdict->texts[0]->box->width)->toBe(4)
        ->and($verdict->texts[1]->parentId)->toBe(0)
        ->and($verdict->lines())->toBe(['ABC-l23'])
        ->and($verdict->words())->toBe(['ABC-l23']);
});

it('reports unread when nothing clears the confidence threshold', function (): void {
    mockDetectText([detection('ABC-123', 40.0)]);

    $verdict = Rekognition::text()->expect('ABC-123')->analyze(ImageSource::fromPath(__DIR__.'/Fixtures/valid.jpg'));

    expect($verdict->outcome)->toBe(TextOutcome::Unread)
        ->and($verdict->passes())->toBeFalse()
        ->and($verdict->reasons())->toBe([Reason::TextUnread])
        ->and($verdict->texts)->toBe([]);
});

it('reports mismatched when the reading differs', function (): void {
    mockDetectText([detection('XYZ-999', 95.0)]);

    $verdict = Rekognition::text()->expect('ABC-123')->analyze(__DIR__.'/Fixtures/valid.jpg');

    expect($verdict->outcome)->toBe(TextOutcome::Mismatched)
        ->and($verdict->passes())->toBeFalse()
        ->and($verdict->reasons())->toBe([Reason::TextMismatched]);
});

it('keeps l distinct from 1 when normalisation is off', function (): void {
    mockDetectText([detection('ABC-l23', 85.0)]);

    $verdict = Rekognition::text()->expect('ABC-123')->with(normaliseOneI: false)->analyze(__DIR__.'/Fixtures/valid.jpg');

    expect($verdict->outcome)->toBe(TextOutcome::Mismatched);
});

it('reports not compared when no expected value is set but text was read', function (): void {
    mockDetectText([detection('HELLO', 90.0)]);

    $verdict = Rekognition::text()->analyze(__DIR__.'/Fixtures/valid.jpg');

    expect($verdict->outcome)->toBe(TextOutcome::NotCompared)
        ->and($verdict->passes())->toBeTrue()
        ->and($verdict->expected)->toBeNull();
});

it('drops entries of an unknown type', function (): void {
    mockDetectText([detection('HELLO', 90.0, 'OTHER')]);

    expect(Rekognition::text()->analyze(__DIR__.'/Fixtures/valid.jpg')->outcome)->toBe(TextOutcome::Unread);
});

it('serialises the verdict to scalars and arrays only', function (): void {
    mockDetectText([detection('ABC-123', 90.0)]);

    $array = Rekognition::text()->expect('abc -123')->with(normaliseWhitespace: true)->analyze(__DIR__.'/Fixtures/valid.jpg')->toArray();

    expect($array['outcome'])->toBe('matched')
        ->and($array['passes'])->toBeTrue()
        ->and($array['reasons'])->toBe([])
        ->and($array['expected'])->toBe('abc -123')
        ->and($array['texts'][0])->toBe([
            'text' => 'ABC-123',
            'type' => 'LINE',
            'id' => 0,
            'parent_id' => null,
            'confidence' => 90.0,
            'box' => ['left' => 2, 'top' => 0, 'width' => 4, 'height' => 2],
        ])
        ->and(json_encode($array))->toBeString();
});

it('wraps an SDK failure in TransportFailed', function (): void {
    $mock = Mockery::mock(SdkClient::class);
    $original = new AwsException('down', Mockery::mock(CommandInterface::class));
    $mock->shouldReceive('detectText')->once()->andThrow($original);
    app()->instance(SdkClient::class, $mock);

    try {
        Rekognition::text()->analyze(__DIR__.'/Fixtures/valid.jpg');
        $this->fail('Expected TransportFailed.');
    } catch (TransportFailed $exception) {
        expect($exception->getPrevious())->toBe($original)
            ->and($exception->getMessage())->toContain('DetectText');
    }
});

it('propagates a pre-validation failure and never calls the SDK', function (): void {
    $mock = Mockery::mock(SdkClient::class);
    $mock->shouldNotReceive('detectText');
    app()->instance(SdkClient::class, $mock);

    Rekognition::text()->analyze(__DIR__.'/Fixtures/not-image.txt');
})->throws(InvalidImage::class);
