<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ModelRepository;

final class ModelService
{
    private $modelRepository;

    private $fileStorageService;

    private $processingConfig;

    public function __construct(ModelRepository $modelRepository, FileStorageService $fileStorageService, array $processingConfig = [])
    {
        $this->modelRepository = $modelRepository;
        $this->fileStorageService = $fileStorageService;
        $this->processingConfig = $processingConfig;
    }

    public function listByCaseId(int $caseId): array
    {
        return $this->modelRepository->findByCaseId($caseId);
    }

    public function listEnabledByCaseId(int $caseId): array
    {
        return $this->modelRepository->findEnabledByCaseId($caseId);
    }

    public function listReadyByCaseId(int $caseId): array
    {
        return $this->modelRepository->findReadyByCaseId($caseId);
    }

    public function findEnabledModelInCase(int $modelId, int $caseId): ?array
    {
        return $this->modelRepository->findEnabledByIdAndCaseId($modelId, $caseId);
    }

    public function updateModel(int $modelId, array $input): void
    {
        $this->modelRepository->updateById($modelId, [
            'display_name' => trim((string) ($input['display_name'] ?? '')) ?: '未命名模型',
            'sort_order' => (int) ($input['sort_order'] ?? 0),
            'color_hex' => (string) ($input['color_hex'] ?? '#d9e2f2'),
            'opacity' => (float) ($input['opacity'] ?? 1),
            'is_visible_default' => !empty($input['is_visible_default']) ? 1 : 0,
        ]);
    }

    public function deleteModel(int $modelId): void
    {
        $this->deleteModelWithFile($modelId);
    }

    public function uploadForCase(int $caseId, array $file, array $input = []): int
    {
        error_log('[model-service] uploadForCase start case_id=' . $caseId);
        $stored = $this->fileStorageService->storeCaseModel($file, $caseId);

        error_log('[model-service] file stored payload=' . json_encode($stored, JSON_UNESCAPED_UNICODE));

        $modelId = $this->modelRepository->create([
            'case_id' => $caseId,
            'origin_filename' => $stored['origin_filename'],
            'display_name' => trim((string) ($input['display_name'] ?? '')) ?: pathinfo($stored['origin_filename'], PATHINFO_FILENAME),
            'file_path' => $stored['file_path'],
            'display_file_path' => null,
            'display_file_size' => 0,
            'display_mime_type' => 'application/octet-stream',
            'display_format' => (string) ($this->processingConfig['display']['format'] ?? 'glb'),
            'source_checksum' => hash_file('sha1', storage_path($stored['file_path'])) ?: null,
            'file_size' => $stored['file_size'],
            'mime_type' => $stored['mime_type'],
            'sort_order' => (int) ($input['sort_order'] ?? 0),
            'color_hex' => (string) ($input['color_hex'] ?? '#d9e2f2'),
            'opacity' => (float) ($input['opacity'] ?? 1),
            'is_visible_default' => !empty($input['is_visible_default']) ? 1 : 0,
            'is_enabled' => 1,
            'process_status' => 'pending',
            'process_error' => null,
            'process_attempts' => 0,
            'processed_at' => null,
        ]);

        error_log('[model-service] model repository create success model_id=' . $modelId . ' case_id=' . $caseId);

        return $modelId;
    }

    public function uploadManyForCase(int $caseId, array $files, array $input = []): void
    {
        $normalizedFiles = $this->normalizeFiles($files);

        $sortOrders   = is_array($input['sort_orders'] ?? null)   ? $input['sort_orders']   : [];
        $colorHexes   = is_array($input['color_hexes'] ?? null)   ? $input['color_hexes']   : [];
        $opacities    = is_array($input['opacities'] ?? null)     ? $input['opacities']     : [];
        $visibles     = is_array($input['visibles'] ?? null)      ? $input['visibles']      : [];

        $baseSortOrder = (int) ($input['sort_order'] ?? 0);

        foreach ($normalizedFiles as $index => $file) {
            $payload = $input;
                ? trim((string) $displayNames[$index])
                : trim((string) ($input['display_name'] ?? ''));
            $payload['sort_order'] = isset($sortOrders[$index])
                ? (int) $sortOrders[$index]
                : $baseSortOrder + $index;
            $payload['color_hex'] = isset($colorHexes[$index]) && $colorHexes[$index] !== ''
                ? (string) $colorHexes[$index]
                : $this->resolveDefaultColor($index, (string) ($input['color_hex'] ?? ''));
            $payload['opacity'] = isset($opacities[$index])
                ? (float) $opacities[$index]
                : (float) ($input['opacity'] ?? 1);
            $payload['is_visible_default'] = isset($visibles[$index]) ? 1 : 0;
            $this->uploadForCase($caseId, $file, $payload);
        }
    }

    public function deleteModelWithFile(int $modelId): void
    {
        $model = $this->findById($modelId);

        if ($model !== null && !empty($model['file_path'])) {
            $this->fileStorageService->delete((string) $model['file_path']);
        }

        if ($model !== null && !empty($model['display_file_path'])) {
            $this->fileStorageService->delete((string) $model['display_file_path']);
        }

        $this->modelRepository->deleteById($modelId);
    }

    public function deleteByCaseId(int $caseId): void
    {
        foreach ($this->modelRepository->findByCaseId($caseId) as $model) {
            if (!empty($model['file_path'])) {
                $this->fileStorageService->delete((string) $model['file_path']);
            }
            if (!empty($model['display_file_path'])) {
                $this->fileStorageService->delete((string) $model['display_file_path']);
            }
            $this->modelRepository->deleteById((int) $model['id']);
        }
    }

    public function findById(int $modelId): ?array
    {
        return $this->modelRepository->findById($modelId);
    }

    public function retryProcessing(int $modelId): void
    {
        $model = $this->findById($modelId);

        if ($model === null) {
            throw new \RuntimeException('模型不存在。');
        }

        if (!empty($model['display_file_path'])) {
            $this->fileStorageService->delete((string) $model['display_file_path']);
        }

        $this->modelRepository->resetToPending($modelId);
    }

    public function getCaseRenderState(int $caseId): array
    {
        $models = $this->modelRepository->findEnabledByCaseId($caseId);

        if ($models === []) {
            return [
                'status' => 'empty',
                'message' => '当前病例暂无可展示模型。',
                'errors' => [],
                'progress' => ['ready' => 0, 'total' => 0],
                'models' => [],
            ];
        }

        $total = count($models);
        $ready = [];
        $failed = [];
        $processing = 0;

        foreach ($models as $model) {
            $status = (string) ($model['process_status'] ?? 'pending');

            if ($status === 'ready' && !empty($model['display_file_path'])) {
                $ready[] = $model;
                continue;
            }

            if ($status === 'failed') {
                $failed[] = [
                    'id' => (int) $model['id'],
                    'display_name' => (string) ($model['display_name'] ?? $model['origin_filename'] ?? ('模型 ' . (int) $model['id'])),
                    'error' => trim((string) ($model['process_error'] ?? '预处理失败，未返回详细错误。')),
                ];
                continue;
            }

            $processing++;
        }

        if ($failed !== []) {
            return [
                'status' => 'failed',
                'message' => '模型预处理失败，请联系管理员处理后重试。',
                'errors' => $failed,
                'progress' => ['ready' => count($ready), 'total' => $total],
                'models' => [],
            ];
        }

        if ($processing > 0 || count($ready) !== $total) {
            return [
                'status' => 'processing',
                'message' => '模型预处理中，请等待。',
                'errors' => [],
                'progress' => ['ready' => count($ready), 'total' => $total],
                'models' => [],
            ];
        }

        return [
            'status' => 'ready',
            'message' => '',
            'errors' => [],
            'progress' => ['ready' => count($ready), 'total' => $total],
            'models' => $ready,
        ];
    }

    public function processNextPendingModel(): bool
    {
        $maxAttempts = (int) ($this->processingConfig['worker']['max_attempts'] ?? 3);
        if ($maxAttempts <= 0) {
            $maxAttempts = 3;
        }

        $model = $this->modelRepository->findNextPending($maxAttempts);

        if ($model === null) {
            return false;
        }

        $modelId = (int) $model['id'];
        $this->modelRepository->markProcessing($modelId);
        error_log('[model-process-worker] claimed model_id=' . $modelId . ' case_id=' . (int) $model['case_id']);

        try {
            $payload = $this->convertToDisplayAsset($model);
            $this->modelRepository->markReady($modelId, $payload);
            error_log('[model-process-worker] ready model_id=' . $modelId . ' display=' . $payload['display_file_path']);
        } catch (\Throwable $throwable) {
            $message = trim($throwable->getMessage());
            if ($message === '') {
                $message = '预处理失败，未返回详细错误。';
            }
            $this->modelRepository->markFailed($modelId, $message);
            error_log('[model-process-worker] failed model_id=' . $modelId . ' message=' . $message);
        }

        return true;
    }

    private function normalizeFiles(array $files): array
    {
        if (!is_array($files['name'] ?? null)) {
            return [$files];
        }

        $normalized = [];
        foreach ($files['name'] as $index => $name) {
            $normalized[] = [
                'name' => $name,
                'type' => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$index] ?? 0,
            ];
        }

        return $normalized;
    }

    private function resolveDefaultColor(int $index, string $preferred): string
    {
        if ($preferred !== '') {
            return $preferred;
        }

        $palette = ['#60a5fa', '#34d399', '#f59e0b', '#f472b6', '#a78bfa', '#f87171'];

        return $palette[$index % count($palette)];
    }

    private function convertToDisplayAsset(array $model): array
    {
        $sourceRelativePath = (string) ($model['file_path'] ?? '');

        if ($sourceRelativePath === '') {
            throw new \RuntimeException('源 STL 路径缺失。');
        }

        $sourceAbsolutePath = storage_path($sourceRelativePath);
        if (!is_file($sourceAbsolutePath)) {
            throw new \RuntimeException('源 STL 文件不存在：' . $sourceRelativePath);
        }

        $displayConfig = (array) ($this->processingConfig['display'] ?? []);
        $workerConfig = (array) ($this->processingConfig['worker'] ?? []);
        $extension = (string) ($displayConfig['extension'] ?? 'glb');
        $mimeType = (string) ($displayConfig['mime_type'] ?? 'model/gltf-binary');
        $format = (string) ($displayConfig['format'] ?? 'glb');
        $displaySubdir = trim((string) ($displayConfig['subdir'] ?? 'display'), '/');
        $displayDirectory = 'uploads/cases/' . (int) $model['case_id'] . '/' . $displaySubdir;
        $this->fileStorageService->ensureDirectory($displayDirectory);

        $checksum = (string) ($model['source_checksum'] ?? '');
        if ($checksum === '') {
            $checksum = hash_file('sha1', $sourceAbsolutePath) ?: sha1($sourceRelativePath);
        }

        $displayRelativePath = $displayDirectory . '/model-' . (int) $model['id'] . '-' . substr($checksum, 0, 16) . '.' . $extension;
        $displayAbsolutePath = storage_path($displayRelativePath);

        $nodeBin = (string) ($workerConfig['node_bin'] ?? 'node');
        $converterScript = (string) ($workerConfig['converter_script'] ?? base_path('scripts/stl-to-glb.mjs'));

        $command = escapeshellcmd($nodeBin)
            . ' ' . escapeshellarg($converterScript)
            . ' --input ' . escapeshellarg($sourceAbsolutePath)
            . ' --output ' . escapeshellarg($displayAbsolutePath)
            . ' --name ' . escapeshellarg((string) ($model['display_name'] ?? $model['origin_filename'] ?? ('Model ' . (int) $model['id'])))
            . ' --color ' . escapeshellarg((string) ($model['color_hex'] ?? '#d9e2f2'))
            . ' 2>&1';

        error_log('[model-process-worker] exec model_id=' . (int) $model['id'] . ' command=' . $command);

        $outputLines = [];
        $exitCode = 0;
        exec($command, $outputLines, $exitCode);
        $output = trim(implode("\n", $outputLines));

        if ($exitCode !== 0) {
            throw new \RuntimeException('Node 预处理失败：' . ($output !== '' ? $output : ('exit code ' . $exitCode)));
        }

        if (!is_file($displayAbsolutePath)) {
            throw new \RuntimeException('展示资产生成失败，未找到输出文件。');
        }

        return [
            'display_file_path' => $displayRelativePath,
            'display_file_size' => (int) filesize($displayAbsolutePath),
            'display_mime_type' => $mimeType,
            'display_format' => $format,
        ];
    }
}
