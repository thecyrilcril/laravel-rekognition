<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Results;

/**
 * Machine-readable reasons a verdict can fail. The backing value is the
 * snake_case token stored downstream (JSON columns, audit rows).
 */
enum Reason: string
{
    case NoFaceDetected = 'no_face_detected';
    case MultipleFacesDetected = 'multiple_faces_detected';
    case SunglassesDetected = 'sunglasses_detected';
    case NotFacingCamera = 'not_facing_camera';
    case EyesClosed = 'eyes_closed';
    case PoorLighting = 'poor_lighting';
    case TooBlurry = 'too_blurry';
    case ImproperFraming = 'improper_framing';
    case SmilingDetected = 'smiling_detected';

    case ImageTooDark = 'image_too_dark';
    case ImageTooBlurry = 'image_too_blurry';
    case ExpectedLabelsMissing = 'expected_labels_missing';
    case ForbiddenLabelPresent = 'forbidden_label_present';

    case TextUnread = 'text_unread';
    case TextMismatched = 'text_mismatched';
}
