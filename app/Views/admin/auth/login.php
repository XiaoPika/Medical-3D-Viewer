<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(format_page_title('后台登录'), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(asset_url('css/admin.css'), ENT_QUOTES, 'UTF-8'); ?>">
    <style>
        body.admin-login { display:flex; align-items:center; justify-content:center; padding:24px; }
        .login-card { width: 440px; background: rgba(255,255,255,.95); backdrop-filter: blur(10px); border-radius: 24px; box-shadow: 0 24px 80px rgba(15, 23, 42, .18); padding: 36px; border:1px solid rgba(255,255,255,.6); }
        .eyebrow { display:inline-flex; align-items:center; gap:8px; padding:6px 12px; border-radius:999px; background:#e0f2fe; color:#0369a1; font-size:12px; margin-bottom:16px; }
        h1 { margin:0 0 12px; font-size:28px; }
        .desc { margin:0 0 28px; color:var(--muted); font-size:14px; line-height:1.6; }
        .login-submit { width:100%; margin-top:8px; padding:14px; font-size:16px; }
    </style>
</head>
<body class="admin-body admin-login">
    <div class="login-card">
        <div class="eyebrow">医学 3D 模型展示系统</div>
        <h1>管理员后台登录</h1>
        <p class="desc">开源医学三维病例展示与分享系统</p>
        <?php if (!empty($error)) : ?>
            <div class="error-box" style="margin-bottom:16px;"><?php echo htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php unset($_SESSION['admin_auth_error']); ?>
        <?php endif; ?>
        <form method="post" action="<?php echo htmlspecialchars(current_admin_url('admin/login'), ENT_QUOTES, 'UTF-8'); ?>">
            <div class="field">
                <label for="username">用户名</label>
                <input id="username" name="username" type="text" autocomplete="username" required>
            </div>
            <div class="field">
                <label for="password">密码</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary login-submit" type="submit">登录</button>
        </form>
        <div class="admin-footer admin-footer--compact">
            <div><strong><?php echo htmlspecialchars(copyright_primary(), ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div><?php echo admin_copyright_secondary_html(); ?></div>
        </div>
    </div>
</body>
</html>
