<?php

declare(strict_types=1);

use Thecyrilcril\Rekognition\Exceptions\InvalidImage;
use Thecyrilcril\Rekognition\Exceptions\RekognitionException;
use Thecyrilcril\Rekognition\Support\ImageInfo;
use Thecyrilcril\Rekognition\Support\ImageProbe;
use Thecyrilcril\Rekognition\Support\ImageSource;

function fixturePath(string $name): string
{
    return __DIR__.'/Fixtures/'.$name;
}

// Covers AE10.
it('rejects a JPEG with extraneous bytes before a marker as undecodable, without leaking an ErrorException', function (): void {
    $probe = new ImageProbe;

    try {
        $probe->probe(ImageSource::fromPath(fixturePath('corrupt-marker.jpg')));
        $this->fail('Expected InvalidImage to be thrown.');
    } catch (InvalidImage $exception) {
        expect($exception->getMessage())->toContain('could not be decoded')
            ->and($exception)->toBeInstanceOf(RekognitionException::class)
            ->and($exception->getPrevious())->toBeNull();
    }
});

it('restores the previous error handler after a corrupt image', function (): void {
    $handler = fn (): bool => true;
    set_error_handler($handler);

    try {
        (new ImageProbe)->probe(ImageSource::fromPath(fixturePath('corrupt-marker.jpg')));
    } catch (InvalidImage) {
        // expected
    }

    $current = set_error_handler(null);
    restore_error_handler();
    restore_error_handler();

    expect($current)->toBe($handler);
});

it('restores the previous error handler after a valid image', function (): void {
    $handler = fn (): bool => true;
    set_error_handler($handler);

    (new ImageProbe)->probe(ImageSource::fromPath(fixturePath('valid.jpg')));

    $current = set_error_handler(null);
    restore_error_handler();
    restore_error_handler();

    expect($current)->toBe($handler);
});

it('reads a valid JPEG from a path', function (): void {
    $info = (new ImageProbe)->probe(ImageSource::fromPath(fixturePath('valid.jpg')));

    expect($info)->toBeInstanceOf(ImageInfo::class)
        ->and($info->width)->toBe(8)
        ->and($info->height)->toBe(8)
        ->and($info->mime)->toBe('image/jpeg')
        ->and($info->bytes)->toBe(filesize(fixturePath('valid.jpg')));
});

it('judges a PNG renamed .jpg by content and accepts it as PNG', function (): void {
    $path = sys_get_temp_dir().'/rekognition-'.uniqid().'.jpg';
    copy(fixturePath('valid.png'), $path);

    try {
        $info = (new ImageProbe)->probe(ImageSource::fromPath($path));
    } finally {
        unlink($path);
    }

    expect($info->mime)->toBe('image/png')
        ->and($info->width)->toBe(8);
});

it('rejects a text file as an unsupported type', function (): void {
    (new ImageProbe)->probe(ImageSource::fromPath(fixturePath('not-image.txt')));
})->throws(InvalidImage::class, 'Unsupported image type [text/plain]; only JPEG and PNG are accepted.');

it('rejects a missing path as unreadable', function (): void {
    (new ImageProbe)->probe(ImageSource::fromPath(fixturePath('missing.jpg')));
})->throws(InvalidImage::class, 'could not be read');

it('rejects a JPEG over 5 MB as too large', function (): void {
    $path = sys_get_temp_dir().'/rekognition-'.uniqid().'.jpg';
    $jpeg = (string) file_get_contents(fixturePath('valid.jpg'));
    file_put_contents($path, $jpeg.str_repeat("\0", 5 * 1024 * 1024));

    try {
        (new ImageProbe)->probe(ImageSource::fromPath($path));
    } finally {
        unlink($path);
    }
})->throws(InvalidImage::class, 'exceeds the 5 MB Rekognition limit');

it('rejects bytes that look like a JPEG but cannot be decoded', function (): void {
    (new ImageProbe)->probe(ImageSource::fromBytes("\xFF\xD8\xFF\xE0 truncated"));
})->throws(InvalidImage::class, 'could not be decoded');

it('probes raw bytes without a filesystem read', function (): void {
    $bytes = (string) file_get_contents(fixturePath('valid.png'));
    $source = ImageSource::fromBytes($bytes);

    $info = (new ImageProbe)->probe($source);

    expect($source->path)->toBeNull()
        ->and($source->bytes)->toBe($bytes)
        ->and($info->mime)->toBe('image/png')
        ->and($info->width)->toBe(8)
        ->and($info->height)->toBe(8)
        ->and($info->bytes)->toBe(strlen($bytes));
});

it('rejects empty bytes as unreadable', function (): void {
    (new ImageProbe)->probe(ImageSource::fromBytes(''));
})->throws(InvalidImage::class, 'could not be read');

it('rejects an empty file as unreadable', function (): void {
    $path = sys_get_temp_dir().'/rekognition-'.uniqid().'.jpg';
    touch($path);

    try {
        ImageSource::fromPath($path);
    } finally {
        unlink($path);
    }
})->throws(InvalidImage::class, 'could not be read');
