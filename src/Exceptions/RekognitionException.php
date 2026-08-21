<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Exceptions;

use RuntimeException;

/**
 * Root of the package exception family; catch this to handle every failure
 * the package raises (pre-validation, rules, profiles, transport).
 */
abstract class RekognitionException extends RuntimeException {}
