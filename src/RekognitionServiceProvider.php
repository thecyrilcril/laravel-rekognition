<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition;

use Aws\Rekognition\RekognitionClient as SdkClient;
use Illuminate\Support\ServiceProvider;
use Override;
use Thecyrilcril\Rekognition\Contracts\RekognitionClient;
use Thecyrilcril\Rekognition\Support\ProfileRepository;

/**
 * Registers the Rekognition SDK client, the manager behind the contract,
 * and the publishable config.
 */
final class RekognitionServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/rekognition.php', 'rekognition');

        $this->app->singleton(SdkClient::class, fn (): SdkClient => new SdkClient(self::sdkConfig()));

        $this->app->singleton(ProfileRepository::class, function (): ProfileRepository {
            /** @var array<string, array<string, array<string, mixed>>> $profiles */
            $profiles = config('rekognition.profiles', []);

            return new ProfileRepository($profiles);
        });

        $this->app->singleton(RekognitionClient::class, RekognitionManager::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/rekognition.php' => config_path('rekognition.php'),
            ], 'rekognition-config');
        }
    }

    /**
     * Explicit credentials only when both halves are present; otherwise the
     * SDK falls back to its default provider chain (instance role, env,
     * shared profile). A half-configured pair is treated as absent rather
     * than passed through, which would fail every call with an auth error.
     *
     * @return array<string, mixed>
     */
    public static function sdkConfig(): array
    {
        /** @var mixed $key */
        $key = config('rekognition.key');
        /** @var mixed $secret */
        $secret = config('rekognition.secret');

        /** @var mixed $region */
        $region = config('rekognition.region');

        $sdk = [
            'region' => is_string($region) ? $region : 'eu-west-1',
            'version' => 'latest',
        ];

        if (is_string($key) && $key !== '' && is_string($secret) && $secret !== '') {
            $sdk['credentials'] = ['key' => $key, 'secret' => $secret];
        }

        return $sdk;
    }
}
