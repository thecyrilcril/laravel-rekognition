<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Results;

/**
 * How a text reading compared to the expected value.
 */
enum TextOutcome: string
{
    /** A candidate matched the expected value after normalisation. */
    case Matched = 'matched';

    /** Nothing cleared the confidence threshold. */
    case Unread = 'unread';

    /** Text was read but none of it matched the expected value. */
    case Mismatched = 'mismatched';

    /** Text was read and no expected value was set. */
    case NotCompared = 'not_compared';
}
