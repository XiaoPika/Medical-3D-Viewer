<?php

declare(strict_types=1);

return [
    'token' => [
        'length' => 32,
    ],
    'access' => [
        'session_key' => 'front_case_access',
        'max_verify_attempts' => 5,
    ],
    'upload' => [
        'allowed_extensions' => ['stl'],
        'max_size' => 104857600,
    ],
];
