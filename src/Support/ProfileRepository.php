<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Support;

use Thecyrilcril\Rekognition\Exceptions\InvalidProfile;
use Thecyrilcril\Rekognition\Exceptions\UnknownProfile;
use Thecyrilcril\Rekognition\Rules\FaceRules;
use Thecyrilcril\Rekognition\Rules\LabelRules;
use Thecyrilcril\Rekognition\Rules\TextRules;

/**
 * Resolves named profiles from config lazily: a profile is validated the
 * first time it is read, so a broken one only breaks the calls that use it.
 * A null name means the built-in defaults.
 */
final readonly class ProfileRepository
{
    /**
     * @param  array<string, array<string, array<string, mixed>>>  $profiles  keyed capability => name => values
     */
    public function __construct(private array $profiles) {}

    /**
     * @throws UnknownProfile
     * @throws InvalidProfile
     */
    public function faces(?string $name): FaceRules
    {
        return $name === null ? new FaceRules : FaceRules::fromArray($this->values('faces', $name), $name);
    }

    /**
     * @throws UnknownProfile
     * @throws InvalidProfile
     */
    public function labels(?string $name): LabelRules
    {
        return $name === null ? new LabelRules : LabelRules::fromArray($this->values('labels', $name), $name);
    }

    /**
     * @throws UnknownProfile
     * @throws InvalidProfile
     */
    public function text(?string $name): TextRules
    {
        return $name === null ? new TextRules : TextRules::fromArray($this->values('text', $name), $name);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws UnknownProfile
     */
    private function values(string $capability, string $name): array
    {
        $available = $this->profiles[$capability] ?? [];

        if (! array_key_exists($name, $available)) {
            throw UnknownProfile::named($capability, $name, array_map(strval(...), array_keys($available)));
        }

        return $available[$name];
    }
}
