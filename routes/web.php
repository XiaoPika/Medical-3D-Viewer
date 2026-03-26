<?php

declare(strict_types=1);

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\CaseController;
use App\Controllers\Admin\ModelController;
use App\Controllers\Front\HomeController;
use App\Controllers\Front\ViewerController;

$authController = new AuthController();
$caseController = new CaseController();
$modelController = new ModelController();
$homeController = new HomeController();
$viewerController = new ViewerController();

return [
    'GET' => [
        '/' => function (array $config) use ($homeController): string {
            return $homeController->index($config);
        },
        '/admin' => function (array $config) use ($authController): string {
            return $authController->dashboard($config);
        },
        '/admin/login' => function (array $config) use ($authController): string {
            return $authController->loginPage($config);
        },
        '/admin/cases' => function (array $config) use ($caseController): string {
            return $caseController->index($config);
        },
        '/admin/cases/create' => function (array $config) use ($caseController): string {
            return $caseController->createPage($config);
        },
        '/admin/cases/edit' => function (array $config) use ($caseController): string {
            return $caseController->editPage($config);
        },
        '/v' => function (array $config) use ($viewerController): string {
            return $viewerController->verifyPage($config);
        },
        '/viewer' => function (array $config) use ($viewerController): string {
            return $viewerController->viewer($config);
        },
        '/viewer/models' => function (array $config) use ($viewerController): string {
            return $viewerController->models($config);
        },
        '/viewer/model-file' => function (array $config) use ($viewerController): string {
            return $viewerController->modelFile($config);
        },
    ],
    'POST' => [
        '/admin/login' => function (array $config) use ($authController): string {
            return $authController->login($config);
        },
        '/admin/logout' => function (array $config) use ($authController): string {
            return $authController->logout($config);
        },
        '/admin/cases' => function (array $config) use ($caseController): string {
            return $caseController->store($config);
        },
        '/admin/cases/update' => function (array $config) use ($caseController): string {
            return $caseController->update($config);
        },
        '/admin/cases/delete' => function (array $config) use ($caseController): string {
            return $caseController->delete($config);
        },
        '/admin/models/upload' => function (array $config) use ($modelController): string {
            return $modelController->upload($config);
        },
        '/admin/models/update' => function (array $config) use ($modelController): string {
            return $modelController->update($config);
        },
        '/admin/models/delete' => function (array $config) use ($modelController): string {
            return $modelController->delete($config);
        },
        '/admin/models/retry-processing' => function (array $config) use ($modelController): string {
            return $modelController->retryProcessing($config);
        },
        '/admin/models/batch-update' => function (array $config) use ($modelController): string {
            return $modelController->batchUpdate($config);
        },
        '/v/verify' => function (array $config) use ($viewerController): string {
            return $viewerController->verify($config);
        },
    ],
];
