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

$database = new Database($databaseConfig);
$pdo = $database->connection();

$caseId = null;
foreach ($argv as $index => $arg) {
    if ($arg === '--case-id' && isset($argv[$index + 1])) {
        $caseId = (int) $argv[$index + 1];
    }
}

$sql = 'SELECT id FROM case_models';
$params = [];
if ($caseId !== null && $caseId > 0) {
    $sql .= ' WHERE case_id = :case_id';
    $params['case_id'] = $caseId;
}
$sql .= ' ORDER BY id ASC';

$statement = $pdo->prepare($sql);
$statement->execute($params);
$ids = $statement->fetchAll(PDO::FETCH_COLUMN);

foreach ($ids as $id) {
    $service->retryProcessing((int) $id);
    echo 'requeued model_id=' . (int) $id . PHP_EOL;
}

echo 'done count=' . count($ids) . PHP_EOL;
