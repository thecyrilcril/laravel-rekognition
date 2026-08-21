<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Testing;

/**
 * One analyze()/validate() call the fake saw: which capability, the source
 * path (null for raw bytes), the byte length that was handed in (0 when the
 * path does not exist on disk), and the profile selected, if any.
 */
final readonly class RecordedCall
{
    /**
     * @param  'faces'|'labels'|'text'  $capability
     */
    public function __construct(
        public string $capability,
        public ?string $path,
        public int $bytes,
        public ?string $profile,
    ) {}

    /**
     * @return array{capability: string, path: string|null, bytes: int, profile: string|null}
     */
    public function toArray(): array
    {
        return [
            'capability' => $this->capability,
            'path' => $this->path,
            'bytes' => $this->bytes,
            'profile' => $this->profile,
        ];
    }
}
