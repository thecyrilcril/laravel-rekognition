<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition;

use Illuminate\Support\ServiceProvider;

/**
 * Registers the Rekognition client, manager, and publishable config.
 */
final class RekognitionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/rekognition.php', 'rekognition');
    }
}
