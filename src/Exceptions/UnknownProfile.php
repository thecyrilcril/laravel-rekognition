<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Exceptions;

final class UnknownProfile extends RekognitionException
{
    /**
     * @param  list<string>  $available
     */
    public static function named(string $capability, string $name, array $available): self
    {
        return new self(sprintf(
            'Unknown Rekognition %s profile [%s]. Available: %s.',
            $capability,
            $name,
            $available === [] ? 'none' : implode(', ', $available),
        ));
    }
}
