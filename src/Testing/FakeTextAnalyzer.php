<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Testing;

use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesText;

final class FakeTextAnalyzer implements AnalyzesText
{
    public ?string $profile = null;

    #[Override]
    public function profile(?string $name): static
    {
        $this->profile = $name;

        return $this;
    }
}
