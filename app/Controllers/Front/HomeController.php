<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\View;

final class HomeController
{
    public function index(array $config): string
    {
        return View::render('front/home', [
            'appName' => $config['app']['name'],
            'environment' => $config['app']['env'],
        ]);
    }
}
