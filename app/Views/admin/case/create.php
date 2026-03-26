<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(format_page_title((string) $pageTitle), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(asset_url('css/admin.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body class="admin-body">
    <div class="admin-shell">
    <div class="admin-header">
        <div class="admin-brand">
            <strong><?php echo htmlspecialchars((string) $appName, ENT_QUOTES, 'UTF-8'); ?></strong>
            
        </div>
        <div class="admin-header-actions">
            <span>管理员后台</span>
            <form method="post" action="<?php echo htmlspecialchars(current_admin_url('admin/logout'), ENT_QUOTES, 'UTF-8'); ?>">
                <button class="btn btn-ghost" type="submit">退出登录</button>
            </form>
        </div>
    </div>
    <div class="admin-card">
        <div class="admin-title-row">
            <h1><?php echo htmlspecialchars((string) $pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
            <a class="btn btn-secondary" href="<?php echo htmlspecialchars(current_admin_url('admin/cases'), ENT_QUOTES, 'UTF-8'); ?>">返回列表</a>
        </div>
        <?php require __DIR__ . '/_form.php'; ?>
    </div>
    <div class="admin-footer">
        <div><strong><?php echo htmlspecialchars(copyright_primary(), ENT_QUOTES, 'UTF-8'); ?></strong></div>
        <div><?php echo admin_copyright_secondary_html(); ?></div>
    </div>
    </div>
</body>
</html>
