<?php

declare(strict_types=1);

$envMaxPixelRatio = (float) (getenv('VIEWER_MAX_PIXEL_RATIO') ?: 1.25);
$envPollInterval = (int) (getenv('VIEWER_PROCESSING_POLL_MS') ?: 5000);

return [
    'backgrounds' => ['#0f172a', '#f8fafc', '#dbe4ee'],
    'lights' => [
        'soft' => ['ambient' => 1.2, 'directional' => 0.8],
        'standard' => ['ambient' => 0.8, 'directional' => 1.2],
        'contrast' => ['ambient' => 0.4, 'directional' => 1.8],
    ],
    'material' => [
        'roughness' => 0.5,
        'metalness' => 0.1,
        'opacity' => 1,
    ],
    'renderer' => [
        'max_pixel_ratio' => $envMaxPixelRatio > 0 ? $envMaxPixelRatio : 1.25,
    ],
    'processing' => [
        'poll_interval_ms' => $envPollInterval > 0 ? $envPollInterval : 5000,
    ],
];
