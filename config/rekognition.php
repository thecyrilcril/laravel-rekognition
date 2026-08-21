<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | AWS connection
    |--------------------------------------------------------------------------
    |
    | The region is always passed explicitly. Key and secret are passed only
    | when both are non-empty; otherwise the SDK's default provider chain
    | (instance role, env, shared profile) is used.
    |
    */

    'region' => env('AWS_REKOGNITION_REGION', env('AWS_DEFAULT_REGION', 'eu-west-1')),
    'key' => env('AWS_REKOGNITION_KEY', env('AWS_ACCESS_KEY_ID')),
    'secret' => env('AWS_REKOGNITION_SECRET', env('AWS_SECRET_ACCESS_KEY')),

    /*
    |--------------------------------------------------------------------------
    | Named profiles
    |--------------------------------------------------------------------------
    |
    | Keys are snake_case and map one-to-one onto the rule value objects in
    | src/Rules. Every numeric value is env-overridable with an explicit cast.
    |
    */

    'profiles' => [

        'faces' => [

            'passport' => [
                'min_sharpness' => (float) env('REKOGNITION_PASSPORT_MIN_SHARPNESS', 50),
                'min_brightness' => (float) env('REKOGNITION_PASSPORT_MIN_BRIGHTNESS', 20),
                'max_pose_deviation' => (float) env('REKOGNITION_PASSPORT_MAX_POSE_DEVIATION', 15),
                'face_ratio_min' => (float) env('REKOGNITION_PASSPORT_FACE_RATIO_MIN', 35),
                'face_ratio_max' => (float) env('REKOGNITION_PASSPORT_FACE_RATIO_MAX', 70),
                'smile_confidence' => (float) env('REKOGNITION_PASSPORT_SMILE_CONFIDENCE', 80),
                'allow_smile' => (bool) env('REKOGNITION_PASSPORT_ALLOW_SMILE', false),
                'allow_sunglasses' => (bool) env('REKOGNITION_PASSPORT_ALLOW_SUNGLASSES', false),
                'require_single_face' => (bool) env('REKOGNITION_PASSPORT_REQUIRE_SINGLE_FACE', true),
            ],

            'avatar' => [
                'min_sharpness' => (float) env('REKOGNITION_AVATAR_MIN_SHARPNESS', 50),
                'min_brightness' => (float) env('REKOGNITION_AVATAR_MIN_BRIGHTNESS', 20),
                'max_pose_deviation' => (float) env('REKOGNITION_AVATAR_MAX_POSE_DEVIATION', 25),
                'face_ratio_min' => (float) env('REKOGNITION_AVATAR_FACE_RATIO_MIN', 20),
                'face_ratio_max' => (float) env('REKOGNITION_AVATAR_FACE_RATIO_MAX', 80),
                'smile_confidence' => (float) env('REKOGNITION_AVATAR_SMILE_CONFIDENCE', 80),
                'allow_smile' => (bool) env('REKOGNITION_AVATAR_ALLOW_SMILE', true),
                'allow_sunglasses' => (bool) env('REKOGNITION_AVATAR_ALLOW_SUNGLASSES', false),
                'require_single_face' => (bool) env('REKOGNITION_AVATAR_REQUIRE_SINGLE_FACE', true),
            ],

        ],

        'labels' => [

            'proof' => [
                'min_label_confidence' => (float) env('REKOGNITION_PROOF_MIN_LABEL_CONFIDENCE', 70),
                'required_any_of' => [
                    'Trash Can', 'Waste Container', 'Garbage', 'Trash', 'Waste',
                    'Building', 'Street', 'Gate', 'Courtyard', 'Vehicle', 'Bin',
                ],
                'forbidden' => [],
                'max_labels' => (int) env('REKOGNITION_PROOF_MAX_LABELS', 25),
                'min_image_brightness' => (float) env('REKOGNITION_PROOF_MIN_IMAGE_BRIGHTNESS', 20),
                'min_image_sharpness' => (float) env('REKOGNITION_PROOF_MIN_IMAGE_SHARPNESS', 30),
            ],

        ],

        'text' => [

            'default' => [
                'min_confidence' => (float) env('REKOGNITION_TEXT_MIN_CONFIDENCE', 80),
                'expected' => null,
                'normalise_zero_o' => (bool) env('REKOGNITION_TEXT_NORMALISE_ZERO_O', true),
                'normalise_one_i' => (bool) env('REKOGNITION_TEXT_NORMALISE_ONE_I', true),
                'normalise_eight_b' => (bool) env('REKOGNITION_TEXT_NORMALISE_EIGHT_B', true),
                'normalise_case' => (bool) env('REKOGNITION_TEXT_NORMALISE_CASE', true),
                'normalise_whitespace' => (bool) env('REKOGNITION_TEXT_NORMALISE_WHITESPACE', true),
            ],

        ],

    ],

];
