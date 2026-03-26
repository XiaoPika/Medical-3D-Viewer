<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(format_page_title('访问已过期'), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <style>
        body{margin:0;font-family:Arial,sans-serif;background:#f8fafc;color:#1e293b;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;}
        .card{max-width:560px;background:#fff;border-radius:18px;box-shadow:0 14px 36px rgba(15,23,42,.10);padding:28px 30px;text-align:center;}
        h1{margin:0 0 10px;}
        p{margin:0;color:#64748b;line-height:1.7;}
        .copyright{margin-top:18px;padding-top:14px;border-top:1px solid #e2e8f0;color:#94a3b8;font-size:12px;line-height:1.8;}
        .copyright strong{color:#475569;}
        .copyright a{color:#2563eb;text-decoration:none;}
        .copyright a:hover{text-decoration:underline;}
    </style>
</head>
<body>
    <div class="card">
        <h1>链接已过期</h1>
        <p>当前病例访问链接已超过有效期，请联系管理员重新获取。</p>
        <div class="copyright">
            <div><strong><?php echo htmlspecialchars(copyright_primary(), ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div><?php echo copyright_secondary_html(); ?></div>
        </div>
    </div>
</body>
</html>
