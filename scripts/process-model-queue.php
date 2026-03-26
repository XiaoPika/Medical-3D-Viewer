<?php

declare(strict_types=1);

use App\Core\Database;
use App\Repositories\ModelRepository;
use App\Services\FileStorageService;
use App\Services\ModelService;

require dirname(__DIR__) . '/bootstrap/helpers.php';
require dirname(__DIR__) . '/bootstrap/autoload.php';
require dirname(__DIR__) . '/bootstrap/load_env.php';

loadEnv(dirname(__DIR__) . '/.env');

$databaseConfig = require config_path('database.php');
$securityConfig = require config_path('security.php');
$processingConfig = require config_path('model_processing.php');

$service = new ModelService(
    new ModelRepository(new Database($databaseConfig)),
    new FileStorageService($securityConfig),
    $processingConfig
);

$runOnce = in_array('--once', $argv, true);
$sleepSeconds = (int) ($processingConfig['worker']['sleep_seconds'] ?? 5);
if ($sleepSeconds <= 0) {
    $sleepSeconds = 5;
}

error_log('[model-process-worker] started run_once=' . ($runOnce ? '1' : '0') . ' sleep=' . $sleepSeconds);

do {
    try {
        $processed = $service->processNextPendingModel();
    } catch (Throwable $throwable) {
        error_log('[model-process-worker] loop exception class=' . get_class($throwable) . ' message=' . $throwable->getMessage());
        $processed = false;
    }

    if ($runOnce) {
        break;
    }

    if (!$processed) {
        sleep($sleepSeconds);
    }
} while (true);
