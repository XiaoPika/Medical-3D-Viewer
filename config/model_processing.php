<?php

declare(strict_types=1);

$envWorkerSleep = (int) (getenv('MODEL_PROCESSING_WORKER_SLEEP') ?: 5);
$envMaxAttempts = (int) (getenv('MODEL_PROCESSING_MAX_ATTEMPTS') ?: 3);
$envCacheMaxAge = (int) (getenv('MODEL_DISPLAY_CACHE_MAX_AGE') ?: 86400);
$envNodeBin = getenv('MODEL_NODE_BIN') ?: 'node';

return [
    'display' => [
        'format' => 'glb',
        'extension' => 'glb',
        'mime_type' => 'model/gltf-binary',
        'cache_max_age' => $envCacheMaxAge,
        'subdir' => 'display',
    ],
    'worker' => [
        'sleep_seconds' => $envWorkerSleep > 0 ? $envWorkerSleep : 5,
        'max_attempts' => $envMaxAttempts > 0 ? $envMaxAttempts : 3,
        'node_bin' => $envNodeBin,
        'converter_script' => base_path('scripts/stl-to-glb.mjs'),
    ],
];
