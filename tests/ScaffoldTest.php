<?php

declare(strict_types=1);

it('boots the package provider', function (): void {
    expect(config('rekognition.region'))->toBe('eu-west-1');
});
