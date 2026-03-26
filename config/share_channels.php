<?php

declare(strict_types=1);

$envFrontUrl = getenv('APP_FRONT_URL') ?: (getenv('APP_URL') ?: 'http://localhost:8098');
$envPublicUrl = getenv('APP_SHARE_PUBLIC_URL') ?: $envFrontUrl;

return [
    'default' => getenv('APP_SHARE_DEFAULT_CHANNEL') ?: 'current',
    'channels' => [
        'current' => [
            'label' => '跟随当前访问地址',
            'base_url' => '',
            'enabled' => true,
            'mode' => 'dynamic',
        ],
        'intranet' => [
            'label' => '内网地址',
            'base_url' => $envFrontUrl,
            'enabled' => true,
            'mode' => 'fixed',
        ],
        'public_domain' => [
            'label' => '公网域名',
            'base_url' => $envPublicUrl,
            'enabled' => $envPublicUrl !== '',
            'mode' => 'fixed',
        ],
    ],
];
