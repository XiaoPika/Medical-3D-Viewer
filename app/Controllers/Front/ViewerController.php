<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Database;
use App\Core\View;
use App\Repositories\AccessLogRepository;
use App\Repositories\CaseRepository;
use App\Repositories\ModelRepository;
use App\Services\AccessService;
use App\Services\ModelService;
use App\Services\FileStorageService;

final class ViewerController
{
    public function verifyPage(array $config): string
    {
        $token = (string) ($_GET['token'] ?? '');
        $resolved = $this->accessService()->resolveCaseState($token);
        $case = $resolved['case'];

        if ($resolved['status'] !== 'ok' || $case === null) {
            http_response_code(404);
            return $this->renderCaseError((string) $resolved['status']);
        }

        if (($case['verify_mode'] ?? '') === 'none') {
            $this->accessService()->verify($token, []);
            header('Location: ' . current_front_url('viewer') . '?token=' . urlencode($token));
            return '';
        }

        return View::render('front/verify', [
            'appName' => $config['app']['name'],
            'case' => $case,
            'token' => $token,
            'error' => $_SESSION['front_verify_error'] ?? '',
        ]);
    }

    public function verify(array $config): string
    {
        $token = (string) ($_GET['token'] ?? '');
        $result = $this->accessService()->verify($token, $_POST);

        if ($result['success'] !== true) {
            $_SESSION['front_verify_error'] = $result['message'];
            header('Location: ' . current_front_url('v') . '?token=' . urlencode($token));
            return '';
        }

        unset($_SESSION['front_verify_error']);
        header('Location: ' . current_front_url('viewer') . '?token=' . urlencode($token));
        return '';
    }

    public function viewer(array $config): string
    {
        $token = (string) ($_GET['token'] ?? '');
        $service = $this->accessService();
        $resolved = $service->resolveCaseState($token);
        $case = $resolved['case'];

        if ($resolved['status'] !== 'ok' || $case === null) {
            http_response_code(404);
            return $this->renderCaseError((string) $resolved['status']);
        }

        if (!$service->check($token)) {
            header('Location: ' . current_front_url('v') . '?token=' . urlencode($token));
            return '';
        }


        return View::render('front/viewer', [
            'appName' => $config['app']['name'],
            'case' => $case,
            'token' => $token,
            'viewerConfig' => $this->viewerConfig(),
            'caseDescription' => (string) ($case['description'] ?? ''),
        ]);
    }

    public function models(array $config): string
    {
        $token = (string) ($_GET['token'] ?? '');
        $service = $this->accessService();
        $case = $service->findAccessibleCase($token);

        if ($case === null || !$service->check($token)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            return json_encode(['message' => 'Forbidden'], JSON_UNESCAPED_UNICODE) ?: '{"message":"Forbidden"}';
        }

        $viewerConfig = $this->viewerConfig();
        $state = $this->modelService()->getCaseRenderState((int) $case['id']);

        header('Content-Type: application/json; charset=utf-8');

        return json_encode([
            'status' => $state['status'],
            'message' => $state['status'] === 'processing'
                ? '目前暂无可展示的模型，原因：模型预处理中，请稍后刷新页面。'
                : ($state['status'] === 'failed'
                    ? '目前暂无可展示的模型，原因：模型预处理失败，请联系管理员核对。'
                    : $state['message']),
            'errors' => [],
            'progress' => $state['progress'],
            'poll_interval_ms' => (int) ($viewerConfig['processing']['poll_interval_ms'] ?? 5000),
            'case' => [
                'id' => (int) $case['id'],
                'title' => (string) $case['title'],
                'case_no' => (string) $case['case_no'],
            ],
            'models' => array_map(function (array $model) use ($token): array {
                $model['download_url'] = current_front_url('viewer/model-file') . '?token=' . urlencode($token) . '&model_id=' . (int) $model['id'];
                unset($model['file_path']);
                unset($model['display_file_path']);
                unset($model['process_error']);
                unset($model['source_checksum']);
                unset($model['process_attempts']);
                unset($model['processed_at']);

                return $model;
            }, $state['models']),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function modelFile(array $config): string
    {
        $token = (string) ($_GET['token'] ?? '');
        $modelId = (int) ($_GET['model_id'] ?? 0);
        $service = $this->accessService();
        $case = $service->findAccessibleCase($token);

        if ($case === null || !$service->check($token) || $modelId <= 0) {
            http_response_code(403);
            return 'Forbidden';
        }

        $model = $this->modelService()->findEnabledModelInCase($modelId, (int) $case['id']);
        if ($model === null) {
            http_response_code(404);
            return 'Model not found';
        }

        $displayPath = (string) ($model['display_file_path'] ?? '');
        $absolutePath = storage_path($displayPath);
        error_log('[viewer-model-file] request token=' . $token . ' model_id=' . $modelId . ' path=' . $absolutePath);

        if (!is_file($absolutePath)) {
            error_log('[viewer-model-file] file missing path=' . $absolutePath);
            http_response_code(404);
            return 'File not found';
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        clearstatcache(true, $absolutePath);
        $fileSize = filesize($absolutePath);
        error_log('[viewer-model-file] file stats size=' . (string) $fileSize . ' readable=' . (is_readable($absolutePath) ? '1' : '0'));

        $internalPath = '/_protected/' . ltrim((string) $model['file_path'], '/');
        if ($displayPath !== '') {
            $internalPath = '/_protected/' . ltrim($displayPath, '/');
        }
        error_log('[viewer-model-file] accel redirect path=' . $internalPath . ' model_id=' . $modelId);

        $processingConfig = require config_path('model_processing.php');
        $cacheMaxAge = (int) ($processingConfig['display']['cache_max_age'] ?? 86400);
        $displayFilename = pathinfo((string) $model['origin_filename'], PATHINFO_FILENAME) . '.glb';

        header('Content-Type: ' . (string) ($model['display_mime_type'] ?? 'model/gltf-binary'));
        header('Content-Disposition: inline; filename="' . rawurlencode($displayFilename) . '"');
        header('Cache-Control: private, max-age=' . $cacheMaxAge . ', no-transform');
        header('X-Med3d-Model-Id: ' . (string) $modelId);
        header('X-Accel-Redirect: ' . $internalPath);
        error_log('[viewer-model-file] accel redirect sent model_id=' . $modelId);
        exit;
    }

    private function accessService(): AccessService
    {
        $databaseConfig = require config_path('database.php');
        $securityConfig = require config_path('security.php');
        $database = new Database($databaseConfig);

        return new AccessService(
            new CaseRepository($database),
            new AccessLogRepository($database),
            $securityConfig
        );
    }

    private function modelService(): ModelService
    {
        $databaseConfig = require config_path('database.php');
        $securityConfig = require config_path('security.php');
        $processingConfig = require config_path('model_processing.php');

        return new ModelService(
            new ModelRepository(new Database($databaseConfig)),
            new FileStorageService($securityConfig),
            $processingConfig
        );
    }

    private function viewerConfig(): array
    {
        return require config_path('viewer.php');
    }

    private function renderCaseError(string $status): string
    {
        if ($status === 'expired') {
            return View::render('front/error_expired');
        }

        return View::render('front/error_invalid');
    }
}
