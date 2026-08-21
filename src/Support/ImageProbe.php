<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Support;

use finfo;
use Thecyrilcril\Rekognition\Exceptions\InvalidImage;

/**
 * Pre-validates an image before any AWS call, in this order: bytes present,
 * MIME by content, size under the Rekognition bytes limit, decodable
 * dimensions.
 *
 * The dimension check wraps getimagesizefromstring() in a scoped error
 * handler instead of the @ operator. A malformed-but-decodable JPEG (common
 * from phone cameras and messaging apps that re-encode) makes PHP emit
 * "Corrupt JPEG data: N extraneous bytes before marker"; Laravel promotes
 * that warning to an ErrorException, which callers catching InvalidImage
 * would not see. The handler converts it to InvalidImage::undecodable() and
 * is always restored.
 */
final class ImageProbe
{
    public const int MAX_BYTES = 5 * 1024 * 1024;

    /** @var list<string> */
    private const array ACCEPTED_MIMES = ['image/jpeg', 'image/png'];

    /**
     * @throws InvalidImage
     */
    public function probe(ImageSource $source): ImageInfo
    {
        if ($source->bytes === '') {
            throw InvalidImage::unreadable($source->path);
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($source->bytes);

        if ($mime === false || ! in_array($mime, self::ACCEPTED_MIMES, true)) {
            throw InvalidImage::unsupportedType($mime === false ? 'unknown' : $mime);
        }

        $bytes = strlen($source->bytes);

        if ($bytes > self::MAX_BYTES) {
            throw InvalidImage::tooLarge($bytes, self::MAX_BYTES);
        }

        [$width, $height] = $this->dimensions($source->bytes);

        return new ImageInfo($width, $height, $mime, $bytes);
    }

    /**
     * @return array{int, int}
     *
     * @throws InvalidImage
     */
    private function dimensions(string $bytes): array
    {
        set_error_handler(static function (int $severity, string $message): never {
            throw InvalidImage::undecodable($message);
        });

        try {
            $info = getimagesizefromstring($bytes);
        } finally {
            restore_error_handler();
        }

        if ($info === false) {
            throw InvalidImage::undecodable();
        }

        return [$info[0], $info[1]];
    }
}
