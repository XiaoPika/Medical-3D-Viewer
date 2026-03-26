<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(format_page_title('后台首页'), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f8fafc; color: #1e293b; }
        .header { display: flex; justify-content: space-between; align-items: center; padding: 20px 28px; background: #0f172a; color: #fff; }
        .main { max-width: 1080px; margin: 32px auto; background: #fff; border-radius: 12px; padding: 28px; box-shadow: 0 10px 30px rgba(15, 23, 42, .08); }
        .logout { background: #ef4444; color: #fff; border: 0; padding: 10px 14px; border-radius: 8px; cursor: pointer; }
        .footer { max-width: 1080px; margin: 18px auto 32px; text-align: center; color: #64748b; font-size: 12px; line-height: 1.8; }
        .footer strong { color: #334155; }
        .footer a { color: #2563eb; text-decoration: none; }
        .footer a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="header">
        <div><?php echo htmlspecialchars((string) $appName, ENT_QUOTES, 'UTF-8'); ?></div>
        <form method="post" action="<?php echo htmlspecialchars(current_admin_url('admin/logout'), ENT_QUOTES, 'UTF-8'); ?>">
            <button class="logout" type="submit">退出登录</button>
        </form>
    </div>
    <div class="main">
        <h1>欢迎，<?php echo htmlspecialchars((string) $user['nickname'], ENT_QUOTES, 'UTF-8'); ?></h1>
        <p>后台登录鉴权模块已完成，当前可进入病例管理模块。</p>
        <p><a href="<?php echo htmlspecialchars(current_admin_url('admin/cases'), ENT_QUOTES, 'UTF-8'); ?>">进入病例管理</a></p>
    </div>
    <div class="footer">
        <div><strong><?php echo htmlspecialchars(copyright_primary(), ENT_QUOTES, 'UTF-8'); ?></strong></div>
        <div><?php echo admin_copyright_secondary_html(); ?></div>
    </div>
</body>
</html>
