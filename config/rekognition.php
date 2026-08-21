<?php

declare(strict_types=1);

return [
    'region' => env('AWS_REKOGNITION_REGION', env('AWS_DEFAULT_REGION', 'eu-west-1')),
    'key' => env('AWS_REKOGNITION_KEY', env('AWS_ACCESS_KEY_ID')),
    'secret' => env('AWS_REKOGNITION_SECRET', env('AWS_SECRET_ACCESS_KEY')),
];
