<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Thecyrilcril\Rekognition\RekognitionServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            RekognitionServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $config = $app['config'];

        $config->set('cache.default', 'array');
        $config->set('queue.default', 'sync');

        $config->set('rekognition.region', 'eu-west-1');
        $config->set('rekognition.key', 'fake-key');
        $config->set('rekognition.secret', 'fake-secret');
    }
}
