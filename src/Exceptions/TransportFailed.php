<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Exceptions;

use Throwable;

/**
 * The AWS call itself failed (network, throttling, auth, region). The SDK
 * exception is kept as previous; rule failures never use this class.
 */
final class TransportFailed extends RekognitionException
{
    public static function during(string $operation, Throwable $previous): self
    {
        return new self(
            sprintf('Rekognition %s failed: %s', $operation, $previous->getMessage()),
            0,
            $previous,
        );
    }
}
