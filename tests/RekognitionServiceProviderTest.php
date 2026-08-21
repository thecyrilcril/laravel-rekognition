<?php

declare(strict_types=1);

use Aws\Rekognition\RekognitionClient as SdkClient;
use Illuminate\Support\Facades\File;
use Thecyrilcril\Rekognition\Contracts\RekognitionClient;
use Thecyrilcril\Rekognition\RekognitionManager;
use Thecyrilcril\Rekognition\RekognitionServiceProvider;

it('merges the package configuration', function (): void {
    expect(config('rekognition.region'))->toBe('eu-west-1')
        ->and(config('rekognition.profiles.faces.passport.min_sharpness'))->toBe(50.0)
        ->and(config('rekognition.profiles.faces.avatar.allow_smile'))->toBeTrue()
        ->and(config('rekognition.profiles.labels.proof.max_labels'))->toBe(25)
        ->and(config('rekognition.profiles.text.default.min_confidence'))->toBe(80.0);
});

it('resolves the contract to one shared manager instance', function (): void {
    $first = app(RekognitionClient::class);
    $second = app(RekognitionClient::class);

    expect($first)->toBeInstanceOf(RekognitionManager::class)
        ->and($second)->toBe($first);
});

it('constructs the SDK client with explicit credentials when key and secret are set', function (): void {
    $client = app(SdkClient::class);

    expect($client)->toBeInstanceOf(SdkClient::class)
        ->and($client->getRegion())->toBe('eu-west-1')
        ->and($client->getCredentials()->wait()->getAccessKeyId())->toBe('fake-key')
        ->and($client->getCredentials()->wait()->getSecretKey())->toBe('fake-secret')
        ->and(app(SdkClient::class))->toBe($client);
});

it('omits the credentials key when the key or secret is empty', function (?string $key, ?string $secret): void {
    config()->set('rekognition.key', $key);
    config()->set('rekognition.secret', $secret);

    $sdk = RekognitionServiceProvider::sdkConfig();

    expect($sdk)->toBe(['region' => 'eu-west-1', 'version' => 'latest'])
        ->and(app(SdkClient::class)->getRegion())->toBe('eu-west-1');
})->with([
    'both empty' => [null, null],
    'key only' => ['only-key', ''],
    'secret only' => ['', 'only-secret'],
]);

it('includes explicit credentials in the SDK config when both halves are set', function (): void {
    expect(RekognitionServiceProvider::sdkConfig())->toBe([
        'region' => 'eu-west-1',
        'version' => 'latest',
        'credentials' => ['key' => 'fake-key', 'secret' => 'fake-secret'],
    ]);
});

it('publishes the config file under the rekognition-config tag', function (): void {
    $target = config_path('rekognition.php');
    File::delete($target);

    $this->artisan('vendor:publish', ['--tag' => 'rekognition-config'])->assertSuccessful();

    expect(File::exists($target))->toBeTrue();

    File::delete($target);
});

it('falls back to eu-west-1 when the region is not a string', function (): void {
    config()->set('rekognition.region', null);

    expect(RekognitionServiceProvider::sdkConfig()['region'])->toBe('eu-west-1');
});
