<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Repositories\ModelRepository;
use App\Services\FileStorageService;
use App\Services\ModelService;

final class ModelController
{
    public function upload(array $config): string
    {
        $this->guard();

        error_log('[model-upload] request start uri=' . (string) ($_SERVER['REQUEST_URI'] ?? '') . ' method=' . (string) ($_SERVER['REQUEST_METHOD'] ?? ''));

        $caseId = (int) ($_GET['case_id'] ?? 0);
        if ($caseId <= 0 || empty($_FILES['model_file'])) {
            error_log('[model-upload] missing case_id or model_file case_id=' . $caseId . ' files=' . json_encode(array_keys($_FILES), JSON_UNESCAPED_UNICODE));
            $_SESSION['admin_model_upload_error'] = '缺少病例或文件。';
            header('Location: ' . current_admin_url('admin/cases/edit') . '?id=' . $caseId);
            return '';
        }

        error_log('[model-upload] upload payload case_id=' . $caseId . ' file=' . json_encode([
            'name' => $_FILES['model_file']['name'] ?? null,
            'type' => $_FILES['model_file']['type'] ?? null,
            'size' => $_FILES['model_file']['size'] ?? null,
            'tmp_name' => $_FILES['model_file']['tmp_name'] ?? null,
            'error' => $_FILES['model_file']['error'] ?? null,
        ], JSON_UNESCAPED_UNICODE));

        try {
            $this->service()->uploadManyForCase($caseId, $_FILES['model_file'], $_POST);
            unset($_SESSION['admin_model_upload_error']);
            $_SESSION['admin_model_upload_notice'] = '上传成功，正在进行模型预处理。全部模型处理完成前，前台 Viewer 将显示等待提示。';
            error_log('[model-upload] upload success case_id=' . $caseId);
        } catch (\Throwable $exception) {
            error_log('[model-upload] upload exception class=' . get_class($exception) . ' message=' . $exception->getMessage());
            $_SESSION['admin_model_upload_error'] = $exception->getMessage();
            unset($_SESSION['admin_model_upload_notice']);
        }

        header('Location: ' . current_admin_url('admin/cases/edit') . '?id=' . $caseId . '#models');
        return '';
    }

    public function update(array $config): string
    {
        $this->guard();

        $modelId = (int) ($_GET['id'] ?? 0);
        $caseId = (int) ($_GET['case_id'] ?? 0);

        if ($modelId > 0) {
            $this->service()->updateModel($modelId, $_POST);
        }

        header('Location: ' . current_admin_url('admin/cases/edit') . '?id=' . $caseId . '#models');
        return '';
    }

    public function delete(array $config): string
    {
        $this->guard();

        $modelId = (int) ($_GET['id'] ?? 0);
        $caseId = (int) ($_GET['case_id'] ?? 0);

        if ($modelId > 0) {
            $this->service()->deleteModel($modelId);
        }

        header('Location: ' . current_admin_url('admin/cases/edit') . '?id=' . $caseId . '#models');
        return '';
    }

    public function batchUpdate(array $config): string
    {
        $this->guard();

        $caseId = (int) ($_GET['case_id'] ?? 0);
        $models = $_POST['models'] ?? [];

        if (is_array($models)) {
            foreach ($models as $modelId => $payload) {
                $this->service()->updateModel((int) $modelId, is_array($payload) ? $payload : []);
            }
        }

        $_SESSION['admin_model_upload_notice'] = '模型信息已保存。';
        unset($_SESSION['admin_model_upload_error']);

        header('Location: ' . current_admin_url('admin/cases/edit') . '?id=' . $caseId . '#models');
        return '';
    }

    public function retryProcessing(array $config): string
    {
        $this->guard();

        $modelId = (int) ($_GET['id'] ?? 0);
        $caseId = (int) ($_GET['case_id'] ?? 0);

        try {
            if ($modelId > 0) {
                $this->service()->retryProcessing($modelId);
                $_SESSION['admin_model_upload_notice'] = '模型已重新加入预处理队列，请稍后查看处理状态。';
                unset($_SESSION['admin_model_upload_error']);
            }
        } catch (\Throwable $exception) {
            $_SESSION['admin_model_upload_error'] = $exception->getMessage();
        }

        header('Location: ' . current_admin_url('admin/cases/edit') . '?id=' . $caseId . '#models');
        return '';
    }

    private function guard(): void
    {
        if (empty($_SESSION['admin_auth'])) {
            error_log('[model-upload] guard failed: admin_auth session missing');
            header('Location: ' . current_admin_url('admin/login'));
            exit;
        }
    }

    private function service(): ModelService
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
}
