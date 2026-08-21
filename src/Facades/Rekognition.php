<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Facades;

use Illuminate\Support\Facades\Facade;
use Override;
use Thecyrilcril\Rekognition\Contracts\RekognitionClient;
use Thecyrilcril\Rekognition\Support\ProfileRepository;
use Thecyrilcril\Rekognition\Testing\RekognitionFake;

/**
 * @method static \Thecyrilcril\Rekognition\Contracts\AnalyzesFaces faces()
 * @method static \Thecyrilcril\Rekognition\Contracts\AnalyzesLabels labels()
 * @method static \Thecyrilcril\Rekognition\Contracts\AnalyzesText text()
 *
 * @see RekognitionClient
 */
final class Rekognition extends Facade
{
    public static function fake(): RekognitionFake
    {
        $fake = new RekognitionFake(app(ProfileRepository::class));

        self::swap($fake);

        return $fake;
    }

    #[Override]
    protected static function getFacadeAccessor(): string
    {
        return RekognitionClient::class;
    }
}
