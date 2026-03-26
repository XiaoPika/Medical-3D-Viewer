<?php

declare(strict_types=1);

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $basePath = dirname(__DIR__);

        return $path === '' ? $basePath : $basePath . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
    }
}

if (!function_exists('config_path')) {
    function config_path(string $path = ''): string
    {
        return base_path('config' . ($path ? DIRECTORY_SEPARATOR . $path : ''));
    }
}

if (!function_exists('storage_path')) {
    function storage_path(string $path = ''): string
    {
        return base_path('storage' . ($path ? DIRECTORY_SEPARATOR . $path : ''));
    }
}

if (!function_exists('public_path')) {
    function public_path(string $path = ''): string
    {
        return base_path('public' . ($path ? DIRECTORY_SEPARATOR . $path : ''));
    }
}

if (!function_exists('app_config')) {
    function app_config(): array
    {
        static $config;

        if ($config === null) {
            $config = require config_path('app.php');
        }

        return $config;
    }
}

if (!function_exists('front_base_url')) {
    function front_base_url(): string
    {
        $config = app_config();

        return rtrim((string) ($config['app']['front_url'] ?? $config['app']['url'] ?? ''), '/');
    }
}

if (!function_exists('admin_base_url')) {
    function admin_base_url(): string
    {
        $config = app_config();

        return rtrim((string) ($config['app']['admin_url'] ?? $config['app']['url'] ?? ''), '/');
    }
}

if (!function_exists('front_path')) {
    function front_path(string $path = ''): string
    {
        return '/' . ltrim($path, '/');
    }
}

if (!function_exists('admin_path')) {
    function admin_path(string $path = ''): string
    {
        return '/' . ltrim($path, '/');
    }
}

if (!function_exists('front_url')) {
    function front_url(string $path = ''): string
    {
        return front_base_url() . front_path($path);
    }
}

if (!function_exists('admin_url')) {
    function admin_url(string $path = ''): string
    {
        return admin_base_url() . admin_path($path);
    }
}

if (!function_exists('asset_url')) {
    function asset_url(string $path = ''): string
    {
        return '/assets/' . ltrim($path, '/');
    }
}

if (!function_exists('current_scheme_and_host')) {
    function current_scheme_and_host(): array
    {
        $scheme = 'http';
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $scheme = 'https';
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $scheme = strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']);
        }

        $httpHost = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost');
        $hostOnly = preg_replace('/:\d+$/', '', $httpHost);

        return [$scheme, $hostOnly];
    }
}

if (!function_exists('current_origin')) {
    function current_origin(): string
    {
        $scheme = 'http';
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $scheme = 'https';
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $scheme = strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']);
        }

        $host = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost');

        return $scheme . '://' . $host;
    }
}

if (!function_exists('current_admin_url')) {
    function current_admin_url(string $path = ''): string
    {
        [$scheme, $hostOnly] = current_scheme_and_host();

        $configAdminUrl = admin_base_url();
        $adminPort = '';
        if (preg_match('/:(\d+)$/', $configAdminUrl, $m)) {
            $adminPort = $m[1];
        }

        $origin = $scheme . '://' . $hostOnly . ($adminPort !== '' ? ':' . $adminPort : '');
        return $origin . admin_path($path);
    }
}

if (!function_exists('current_front_url')) {
    function current_front_url(string $path = ''): string
    {
        return current_origin() . front_path($path);
    }
}

if (!function_exists('share_channels')) {
    function share_channels(): array
    {
        static $config;

        if ($config === null) {
            $config = require config_path('share_channels.php');
        }

        return $config;
    }
}

if (!function_exists('share_channel_options')) {
    function share_channel_options(): array
    {
        $config = share_channels();
        $channels = (array) ($config['channels'] ?? []);
        $options = [];

        foreach ($channels as $key => $channel) {
            if (empty($channel['enabled'])) {
                continue;
            }

            $options[$key] = [
                'key' => (string) $key,
                'label' => (string) ($channel['label'] ?? $key),
                'base_url' => (string) ($channel['base_url'] ?? ''),
                'mode' => (string) ($channel['mode'] ?? 'fixed'),
            ];
        }

        return $options;
    }
}

if (!function_exists('share_default_channel')) {
    function share_default_channel(): string
    {
        $config = share_channels();
        $default = (string) ($config['default'] ?? 'current');
        $options = share_channel_options();

        return isset($options[$default]) ? $default : (array_key_first($options) ?: 'current');
    }
}

if (!function_exists('share_front_url')) {
    function share_front_url(string $channelKey, string $path = ''): string
    {
        $channels = share_channel_options();
        $channel = $channels[$channelKey] ?? null;

        if ($channel === null) {
            return current_front_url($path);
        }

        if (($channel['mode'] ?? 'fixed') === 'dynamic') {
            return current_front_url($path);
        }

        return rtrim((string) ($channel['base_url'] ?? ''), '/') . front_path($path);
    }
}

if (!function_exists('copyright_primary')) {
    function copyright_primary(): string
    {
        return '版权所有 © Medical 3D Case Viewer';
    }
}

if (!function_exists('copyright_secondary')) {
    function copyright_secondary(): string
    {
        return '开源医学三维病例展示系统';
    }
}

if (!function_exists('copyright_secondary_html')) {
    function copyright_secondary_html(): string
    {
        return '开源医学三维病例展示系统';
    }
}

if (!function_exists('admin_copyright_secondary_html')) {
    function admin_copyright_secondary_html(): string
    {
        return '开源医学三维病例展示系统';
    }
}

if (!function_exists('page_title_suffix')) {
    function page_title_suffix(): string
    {
        return 'Medical 3D Case Viewer';
    }
}

if (!function_exists('format_page_title')) {
    function format_page_title(string $title): string
    {
        return trim($title) . ' - ' . page_title_suffix();
    }
}
