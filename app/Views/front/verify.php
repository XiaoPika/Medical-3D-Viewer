<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(format_page_title('访问验证'), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <style>
        *{box-sizing:border-box;}
        body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",Arial,sans-serif;background:linear-gradient(135deg,#f0f4ff 0%,#faf5ff 100%);min-height:100vh;color:#1f2937;display:flex;align-items:center;justify-content:center;padding:16px;}
        .wrap{width:100%;max-width:400px;background:#fff;border-radius:20px;box-shadow:0 20px 60px rgba(15,23,42,.12);padding:32px 28px;}
        .wrap h1{margin:0 0 6px;font-size:20px;color:#0f172a;}
        .wrap .sub{color:#64748b;font-size:13px;margin-bottom:24px;}
        .field{margin-bottom:16px;}
        .field label{display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;}
        .field input{width:100%;padding:11px 14px;border:1px solid #cbd5e1;border-radius:12px;font:inherit;font-size:14px;color:#0f172a;transition:border-color .2s,box-shadow .2s;}
        .field input:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.12);}
        .error{margin-bottom:16px;padding:10px 14px;background:#fef2f2;color:#b91c1c;border-radius:10px;font-size:13px;}
        button[type="submit"]{width:100%;padding:13px;border:0;border-radius:14px;background:linear-gradient(135deg,#2563eb 0%,#8b5cf6 100%);color:#fff;font:inherit;font-size:15px;font-weight:600;cursor:pointer;box-shadow:0 8px 20px rgba(79,70,229,.22);transition:transform .15s,box-shadow .15s;}
        button[type="submit"]:hover{transform:translateY(-1px);box-shadow:0 12px 28px rgba(79,70,229,.28);}
        .hint{margin-top:20px;text-align:center;font-size:12px;color:#94a3b8;}
        .copyright{margin-top:18px;text-align:center;color:#94a3b8;font-size:11px;line-height:1.7;}
        .copyright strong{color:#64748b;font-weight:600;}
        .copyright a{color:#475569;text-decoration:none;}
        .copyright a:hover{text-decoration:underline;}
    </style>
</head>
<body>
    <div class="wrap">
        <h1><?php echo htmlspecialchars((string) $case['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
        <div class="sub">请验证身份后查看 3D 模型</div>

        <?php if (($case['verify_mode'] ?? '') === 'none') : ?>
            <script>window.location.href = <?php echo json_encode(current_front_url('viewer') . '?token=' . urlencode((string) $token)); ?>;</script>
        <?php endif; ?>

        <?php if (!empty($error)) : ?>
            <div class="error"><?php echo htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php unset($_SESSION['front_verify_error']); ?>
        <?php endif; ?>

        <form method="post" action="<?php echo htmlspecialchars(current_front_url('v/verify') . '?token=' . urlencode((string) $token), ENT_QUOTES, 'UTF-8'); ?>">
            <?php if (($case['verify_mode'] ?? '') === 'patient_name') : ?>
                <div class="field">
                    <label>患者姓名</label>
                    <input name="patient_name" type="text" placeholder="请输入患者姓名" autocomplete="off" required>
                </div>
            <?php endif; ?>
            <?php if (($case['verify_mode'] ?? '') === 'password') : ?>
                <div class="field">
                    <label>访问密码</label>
                    <input name="verify_password" type="password" maxlength="20" placeholder="请输入访问密码" required>
                </div>
            <?php endif; ?>
            <button type="submit">验证并进入</button>
        </form>

        <div class="copyright">
            <div><strong><?php echo htmlspecialchars(copyright_primary(), ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div><?php echo copyright_secondary_html(); ?></div>
        </div>

    </div>
</body>
</html>
