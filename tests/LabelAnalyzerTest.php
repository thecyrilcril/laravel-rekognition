<?php

declare(strict_types=1);

use Aws\CommandInterface;
use Aws\Exception\AwsException;
use Aws\Rekognition\RekognitionClient as SdkClient;
use Aws\Result;
use Thecyrilcril\Rekognition\Analyzers\LabelAnalyzer;
use Thecyrilcril\Rekognition\Exceptions\InvalidImage;
use Thecyrilcril\Rekognition\Exceptions\TransportFailed;
use Thecyrilcril\Rekognition\Exceptions\UnknownProfile;
use Thecyrilcril\Rekognition\Facades\Rekognition;
use Thecyrilcril\Rekognition\Results\DetectedLabel;
use Thecyrilcril\Rekognition\Results\ImageQuality;
use Thecyrilcril\Rekognition\Results\Reason;
use Thecyrilcril\Rekognition\Rules\LabelRules;
use Thecyrilcril\Rekognition\Support\ImageSource;

/**
 * @param  list<array<string, mixed>>  $labels
 * @param  array<string, float>  $quality
 */
function mockDetectLabels(array $labels, array $quality = ['Brightness' => 60.0, 'Sharpness' => 70.0, 'Contrast' => 50.0], ?Closure $assertArgs = null): void
{
    $mock = Mockery::mock(SdkClient::class);
    $mock->shouldReceive('detectLabels')
        ->once()
        ->with(Mockery::on(fn (array $args): bool => is_string($args['Image']['Bytes']) && ($assertArgs === null || $assertArgs($args))))
        ->andReturn(new Result([
            'Labels' => $labels,
            'ImageProperties' => ['Quality' => $quality],
        ]));

    app()->instance(SdkClient::class, $mock);
}

/**
 * @param  list<string>  $parents
 * @return array<string, mixed>
 */
function label(string $name, float $confidence, array $parents = [], bool $withInstance = false): array
{
    return [
        'Name' => $name,
        'Confidence' => $confidence,
        'Parents' => array_map(fn (string $parent): array => ['Name' => $parent], $parents),
        'Instances' => $withInstance
            ? [['BoundingBox' => ['Width' => 0.5, 'Height' => 0.25, 'Left' => 0.0, 'Top' => 0.5], 'Confidence' => $confidence]]
            : [],
    ];
}

it('uses the built-in defaults until a profile is selected', function (): void {
    $analyzer = Rekognition::labels();

    expect($analyzer)->toBeInstanceOf(LabelAnalyzer::class)
        ->and($analyzer->rules())->toEqual(new LabelRules)
        ->and($analyzer->client())->toBe(app(SdkClient::class));
});

it('selects a profile on a new instance and leaves the container one untouched', function (): void {
    $base = Rekognition::labels();
    $profiled = $base->profile('proof');

    expect($profiled)->not->toBe($base)
        ->and($profiled->rules()->maxLabels)->toBe(25)
        ->and($base->rules())->toEqual(new LabelRules);
});

it('throws for an unknown profile', function (): void {
    Rekognition::labels()->profile('nope');
})->throws(UnknownProfile::class, '[nope]');

it('applies a per-call override on a new instance', function (): void {
    $base = Rekognition::labels();
    $overridden = $base->with(forbidden: ['Weapon'], maxLabels: 5);

    expect($overridden)->not->toBe($base)
        ->and($overridden->rules()->forbidden)->toBe(['Weapon'])
        ->and($overridden->rules()->maxLabels)->toBe(5)
        ->and($base->rules()->forbidden)->toBe([]);
});

it('passes the proof profile with a trash can and good quality', function (): void {
    mockDetectLabels([label('Trash Can', 94.0, ['Container'], true), label('Outdoors', 88.0)]);

    $verdict = Rekognition::labels()->profile('proof')->analyze(__DIR__.'/Fixtures/valid.jpg');

    expect($verdict->passes())->toBeTrue()
        ->and($verdict->reasons())->toBe([])
        ->and($verdict->has('Trash Can'))->toBeTrue()
        ->and($verdict->has('trash can'))->toBeTrue()
        ->and($verdict->has('Trash Can', 95.0))->toBeFalse()
        ->and($verdict->has('Weapon'))->toBeFalse()
        ->and($verdict->best('Trash Can'))->toBeInstanceOf(DetectedLabel::class)
        ->and($verdict->best('Trash Can')?->confidence)->toBe(94.0)
        ->and($verdict->best('Trash Can')?->parents)->toBe(['Container'])
        ->and($verdict->best('Weapon'))->toBeNull()
        ->and($verdict->quality)->toBeInstanceOf(ImageQuality::class)
        ->and($verdict->quality->brightness)->toBe(60.0)
        ->and($verdict->quality->sharpness)->toBe(70.0)
        ->and($verdict->quality->contrast)->toBe(50.0)
        ->and($verdict->imageWidth)->toBe(8)
        ->and($verdict->labels)->toHaveCount(2);
});

it('returns the highest-confidence label for best when names repeat', function (): void {
    mockDetectLabels([label('Bin', 70.0), label('Bin', 91.0)]);

    expect(Rekognition::labels()->analyze(ImageSource::fromPath(__DIR__.'/Fixtures/valid.jpg'))->best('Bin')?->confidence)->toBe(91.0);
});

it('serialises the verdict to scalars and arrays only', function (): void {
    mockDetectLabels([label('Trash Can', 94.0, ['Container'], true)]);

    $array = Rekognition::labels()->profile('proof')->analyze(__DIR__.'/Fixtures/valid.jpg')->toArray();

    expect($array['passes'])->toBeTrue()
        ->and($array['reasons'])->toBe([])
        ->and($array['quality'])->toBe(['brightness' => 60.0, 'sharpness' => 70.0, 'contrast' => 50.0])
        ->and($array['labels'][0]['name'])->toBe('Trash Can')
        ->and($array['labels'][0]['parents'])->toBe(['Container'])
        ->and($array['labels'][0]['instances'])->toBe([['left' => 0, 'top' => 4, 'width' => 4, 'height' => 2]])
        ->and($array['image_width'])->toBe(8)
        ->and(json_encode($array))->toBeString();
});

it('fails the proof profile on a dark image', function (): void {
    mockDetectLabels([label('Trash Can', 94.0)], ['Brightness' => 5.0, 'Sharpness' => 70.0, 'Contrast' => 50.0]);

    $verdict = Rekognition::labels()->profile('proof')->analyze(__DIR__.'/Fixtures/valid.jpg');

    expect($verdict->passes())->toBeFalse()
        ->and($verdict->reasons())->toBe([Reason::ImageTooDark])
        ->and($verdict->toArray()['reasons'])->toBe(['image_too_dark']);
});

it('fails the proof profile on a blurry image', function (): void {
    mockDetectLabels([label('Trash Can', 94.0)], ['Brightness' => 60.0, 'Sharpness' => 5.0, 'Contrast' => 50.0]);

    expect(Rekognition::labels()->profile('proof')->analyze(__DIR__.'/Fixtures/valid.jpg')->reasons())->toBe([Reason::ImageTooBlurry]);
});

it('reports missing expected labels', function (): void {
    mockDetectLabels([label('Car', 90.0)]);

    $verdict = Rekognition::labels()->with(requiredAnyOf: ['Building', 'Street'])->analyze(__DIR__.'/Fixtures/valid.jpg');

    expect($verdict->passes())->toBeFalse()
        ->and($verdict->reasons())->toBe([Reason::ExpectedLabelsMissing]);
});

it('accepts an expected label matched through a parent', function (): void {
    mockDetectLabels([label('Sedan', 90.0, ['Car', 'Vehicle'])]);

    expect(Rekognition::labels()->with(requiredAnyOf: ['vehicle'])->analyze(__DIR__.'/Fixtures/valid.jpg')->passes())->toBeTrue();
});

it('reports a forbidden label', function (): void {
    mockDetectLabels([label('Weapon', 85.0)]);

    expect(Rekognition::labels()->with(forbidden: ['Weapon'])->analyze(__DIR__.'/Fixtures/valid.jpg')->reasons())->toBe([Reason::ForbiddenLabelPresent]);
});

it('reports every failing reason in order', function (): void {
    mockDetectLabels([label('Weapon', 85.0)], ['Brightness' => 1.0, 'Sharpness' => 1.0, 'Contrast' => 1.0]);

    expect(Rekognition::labels()->with(requiredAnyOf: ['Bin'], forbidden: ['Weapon'])->analyze(__DIR__.'/Fixtures/valid.jpg')->reasons())->toBe([
        Reason::ImageTooDark,
        Reason::ImageTooBlurry,
        Reason::ExpectedLabelsMissing,
        Reason::ForbiddenLabelPresent,
    ]);
});

it('reads quality as zero when image properties are absent', function (): void {
    $mock = Mockery::mock(SdkClient::class);
    $mock->shouldReceive('detectLabels')->once()->andReturn(new Result(['Labels' => [['Name' => 'Bin', 'Confidence' => 80.0]]]));
    app()->instance(SdkClient::class, $mock);

    $verdict = Rekognition::labels()->with(minImageBrightness: 0.0, minImageSharpness: 0.0)->analyze(__DIR__.'/Fixtures/valid.jpg');

    expect($verdict->quality->brightness)->toBe(0.0)
        ->and($verdict->labels[0]->parents)->toBe([])
        ->and($verdict->labels[0]->instances)->toBe([])
        ->and($verdict->passes())->toBeTrue();
});

it('sends both features and the rule limits to the SDK', function (): void {
    mockDetectLabels(
        [label('Bin', 80.0)],
        assertArgs: fn (array $args): bool => $args['Features'] === ['GENERAL_LABELS', 'IMAGE_PROPERTIES']
            && $args['MaxLabels'] === 7
            && $args['MinConfidence'] === 55.0,
    );

    Rekognition::labels()->with(maxLabels: 7, minLabelConfidence: 55.0)->analyze(__DIR__.'/Fixtures/valid.jpg');
});

it('wraps an SDK failure in TransportFailed', function (): void {
    $mock = Mockery::mock(SdkClient::class);
    $original = new AwsException('down', Mockery::mock(CommandInterface::class));
    $mock->shouldReceive('detectLabels')->once()->andThrow($original);
    app()->instance(SdkClient::class, $mock);

    try {
        Rekognition::labels()->analyze(__DIR__.'/Fixtures/valid.jpg');
        $this->fail('Expected TransportFailed.');
    } catch (TransportFailed $exception) {
        expect($exception->getPrevious())->toBe($original)
            ->and($exception->getMessage())->toContain('DetectLabels');
    }
});

it('propagates a pre-validation failure and never calls the SDK', function (): void {
    $mock = Mockery::mock(SdkClient::class);
    $mock->shouldNotReceive('detectLabels');
    app()->instance(SdkClient::class, $mock);

    Rekognition::labels()->analyze(__DIR__.'/Fixtures/not-image.txt');
})->throws(InvalidImage::class);
