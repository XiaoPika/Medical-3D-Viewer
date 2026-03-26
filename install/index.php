<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__);
$lockFile = $rootPath . '/storage/installed.lock';

require_once $rootPath . '/bootstrap/load_env.php';
loadEnv($rootPath . '/.env');

$defaultFrontUrl = getenv('APP_FRONT_URL') ?: (getenv('APP_URL') ?: 'http://localhost:8098');
$defaultAdminUrl = getenv('APP_ADMIN_URL') ?: 'http://localhost:8099';
$defaultDbHost = getenv('DB_HOST') ?: '127.0.0.1';
$defaultDbPort = getenv('DB_PORT') ?: '3306';
$defaultDbName = getenv('DB_NAME') ?: 'medical3d';
$defaultDbUser = getenv('DB_USER') ?: 'medical3d';

if (is_file($lockFile) && filesize($lockFile) > 0) {
    header('Location: ' . rtrim($defaultAdminUrl, '/') . '/admin/login');
    exit;
}

$defaults = [
    'app_name' => 'Medical 3D Case Viewer',
    'app_url' => $defaultFrontUrl,
    'admin_url' => $defaultAdminUrl,
    'db_host' => $defaultDbHost,
    'db_port' => $defaultDbPort,
    'db_name' => $defaultDbName,
    'db_user' => $defaultDbUser,
    'admin_user' => 'admin',
    'admin_pass' => '',
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>系统安装向导 - Medical 3D Case Viewer</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <style>
        body { font-family: Arial, sans-serif; background: #f5f7fb; margin: 0; color: #1f2937; }
        .wrap { max-width: 880px; margin: 40px auto; background: #fff; border-radius: 12px; box-shadow: 0 10px 35px rgba(0,0,0,.08); overflow: hidden; }
        .header { background: #0f172a; color: #fff; padding: 24px 32px; }
        .body { padding: 32px; }
        h1,h2 { margin: 0 0 12px; }
        .desc { color: #cbd5e1; margin-top: 8px; }
        .section { margin-bottom: 28px; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
        .field { display: flex; flex-direction: column; gap: 8px; }
        .field.full { grid-column: 1 / -1; }
        label { font-weight: 700; }
        input { padding: 12px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; }
        .help { font-size: 12px; color: #64748b; }
        .warning { background: #fff7ed; border: 1px solid #fdba74; color: #9a3412; padding: 12px 14px; border-radius: 8px; margin-bottom: 20px; }
        .actions { display: flex; justify-content: flex-end; }
        button { background: #2563eb; color: #fff; border: 0; border-radius: 8px; padding: 12px 20px; font-size: 14px; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        @media (max-width: 720px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="header">
            <h1>Medical 3D Case Viewer 安装向导</h1>
            <div class="desc">首次部署时填写站点信息、数据库连接信息与默认管理员账号，系统将自动完成初始化。</div>
        </div>
        <div class="body">
            <div class="warning">安装完成后将自动写入 <code>.env</code>、执行 <code>database/migrations/*.sql</code> 建表，并生成 <code>storage/installed.lock</code> 锁文件。</div>

            <form method="post" action="/install/install.php">
                <div class="section">
                    <h2>一、站点配置</h2>
                    <div class="grid">
                        <div class="field">
                            <label for="app_name">站点名称</label>
                            <input id="app_name" name="app_name" value="<?= htmlspecialchars($defaults['app_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="field">
                            <label for="app_url">前台访问地址</label>
                            <input id="app_url" name="app_url" value="<?= htmlspecialchars($defaults['app_url'], ENT_QUOTES, 'UTF-8') ?>" required>
                            <div class="help">例如：<code>http://localhost:8098</code></div>
                        </div>
                        <div class="field">
                            <label for="admin_url">后台访问地址</label>
                            <input id="admin_url" name="admin_url" value="<?= htmlspecialchars($defaults['admin_url'], ENT_QUOTES, 'UTF-8') ?>" required>
                            <div class="help">例如：<code>http://localhost:8099</code></div>
                        </div>
                    </div>
                </div>

                <div class="section">
                    <h2>二、数据库配置</h2>
                    <div class="grid">
                        <div class="field">
                            <label for="db_host">数据库主机</label>
                            <input id="db_host" name="db_host" value="<?= htmlspecialchars($defaults['db_host'], ENT_QUOTES, 'UTF-8') ?>" required>
                            <div class="help">例如：<code>127.0.0.1</code>、容器服务名或内网数据库地址。</div>
                        </div>
                        <div class="field">
                            <label for="db_port">数据库端口</label>
                            <input id="db_port" name="db_port" value="<?= htmlspecialchars($defaults['db_port'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="field">
                            <label for="db_name">数据库名称</label>
                            <input id="db_name" name="db_name" value="<?= htmlspecialchars($defaults['db_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="field">
                            <label for="db_user">数据库用户名</label>
                            <input id="db_user" name="db_user" value="<?= htmlspecialchars($defaults['db_user'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="field full">
                            <label for="db_pass">数据库密码</label>
                            <input id="db_pass" type="password" name="db_pass" value="" placeholder="请输入具备建库建表权限的数据库密码">
                        </div>
                    </div>
                </div>

                <div class="section">
                    <h2>三、管理员账号</h2>
                    <div class="grid">
                        <div class="field">
                            <label for="admin_user">管理员用户名</label>
                            <input id="admin_user" name="admin_user" value="<?= htmlspecialchars($defaults['admin_user'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="field">
                            <label for="admin_pass">管理员密码</label>
                            <input id="admin_pass" type="password" name="admin_pass" value="<?= htmlspecialchars($defaults['admin_pass'], ENT_QUOTES, 'UTF-8') ?>" placeholder="请设置强密码" required>
                        </div>
                    </div>
                </div>

                <div class="actions">
                    <button type="submit">开始安装</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
