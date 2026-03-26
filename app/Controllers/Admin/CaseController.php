<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\View;
use App\Repositories\CaseRepository;
use App\Repositories\ModelRepository;
use App\Services\CaseService;
use App\Services\FileStorageService;
use App\Services\ModelService;
use App\Services\TokenService;

final class CaseController
{
    public function index(array $config): string
    {
        $this->guard();

        $filters = [
            'patient_name' => trim((string) ($_GET['patient_name'] ?? '')),
            'created_from' => trim((string) ($_GET['created_from'] ?? '')),
            'created_to' => trim((string) ($_GET['created_to'] ?? '')),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = $this->service()->listCases($filters, $page, 20);

        return View::render('admin/case/list', [
            'appName' => $config['app']['name'],
            'cases' => $result['items'],
            'filters' => $filters,
            'pagination' => $result,
        ]);
    }

    public function createPage(array $config): string
    {
        $this->guard();

        return View::render('admin/case/create', [
            'appName' => $config['app']['name'],
            'case' => $this->emptyCase(),
            'action' => current_admin_url('admin/cases'),
            'pageTitle' => '新建病例',
        ]);
    }

    public function store(array $config): string
    {
        $this->guard();
        $user = $_SESSION['admin_auth'];
        $caseId = $this->service()->create($_POST, (int) $user['id']);

        if (!empty($_FILES['model_file'])) {
            try {
                $this->modelService()->uploadManyForCase($caseId, $_FILES['model_file'], $_POST);
                $_SESSION['admin_model_upload_notice'] = '病例创建成功，STL 已上传，正在进行模型预处理。';
                unset($_SESSION['admin_model_upload_error']);
            } catch (\Throwable $exception) {
                $_SESSION['admin_model_upload_error'] = '病例已创建，但 STL 上传失败：' . $exception->getMessage();
            }

            header('Location: ' . current_admin_url('admin/cases/edit') . '?id=' . $caseId . '#models');
            return '';
        }

        header('Location: ' . current_admin_url('admin/cases'));
        return '';
    }

    public function editPage(array $config): string
    {
        $this->guard();
        $id = (int) ($_GET['id'] ?? 0);
        $case = $this->service()->findCase($id);

        if ($case === null) {
            http_response_code(404);
            return 'Case not found';
        }

        return View::render('admin/case/edit', [
            'appName' => $config['app']['name'],
            'case' => $case,
            'models' => $this->modelService()->listByCaseId($id),
            'uploadError' => $_SESSION['admin_model_upload_error'] ?? '',
            'uploadNotice' => $_SESSION['admin_model_upload_notice'] ?? '',
            'action' => current_admin_url('admin/cases/update') . '?id=' . $id,
            'pageTitle' => '编辑病例',
        ]);
    }

    public function update(array $config): string
    {
        $this->guard();
        $id = (int) ($_GET['id'] ?? 0);
        $user = $_SESSION['admin_auth'];
        $this->service()->update($id, $_POST, (int) $user['id']);
        header('Location: ' . current_admin_url('admin/cases'));
        return '';
    }

    public function delete(array $config): string
    {
        $this->guard();
        $id = (int) ($_GET['id'] ?? 0);

        if ($id > 0) {
            $this->modelService()->deleteByCaseId($id);
            $this->service()->delete($id);
        }

        header('Location: ' . current_admin_url('admin/cases'));
        return '';
    }

    private function guard(): void
    {
        if (empty($_SESSION['admin_auth'])) {
            header('Location: ' . current_admin_url('admin/login'));
            exit;
        }
    }

    private function service(): CaseService
    {
        $databaseConfig = require config_path('database.php');
        $securityConfig = require config_path('security.php');

        return new CaseService(
            new CaseRepository(new Database($databaseConfig)),
            new TokenService($securityConfig)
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

    private function emptyCase(): array
    {
        return [
            'case_no' => '',
            'public_token' => '',
            'title' => '',
            'patient_name' => '',
            'patient_gender' => '',
            'patient_age' => '',
            'patient_birthdate' => '',
            'patient_identifier' => '',
            'verify_mode' => 'password',
            'status' => 'draft',
            'description' => '',
            'expires_at' => '',
            'verify_answer_payload' => '{}',
        ];
    }
}
