<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(format_page_title('病例管理'), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(asset_url('css/admin.css'), ENT_QUOTES, 'UTF-8'); ?>">
    <style>
        .link-actions { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .link-channel-select {
            min-width: 156px; padding: 6px 10px; border-radius: 9px; border: 1px solid #cbd5e1;
            background: #fff; color: #334155; font-size: 12px; font-weight: 600;
        }
        .btn-copy, .btn-qr {
            display:inline-flex; align-items:center; gap:5px;
            padding:5px 11px; border-radius:9px; font-size:12px; font-weight:600;
            border:0; cursor:pointer; transition:transform .14s, background .14s; white-space:nowrap;
        }
        .btn-copy { background:#dbeafe; color:#1d4ed8; }
        .btn-copy:hover { background:#bfdbfe; transform:translateY(-1px); }
        .btn-qr { background:#ede9fe; color:#6d28d9; }
        .btn-qr:hover { background:#ddd6fe; transform:translateY(-1px); }
        .admin-filter-bar {
            display: grid;
            grid-template-columns: minmax(220px, 1.3fr) 180px 180px auto auto;
            gap: 10px;
            align-items: end;
            margin-bottom: 18px;
            padding: 16px 18px;
            border-radius: 18px;
            background: linear-gradient(135deg, rgba(239,246,255,.95), rgba(245,243,255,.92));
            border: 1px solid rgba(147,197,253,.35);
        }
        .admin-filter-field { display:flex; flex-direction:column; gap:6px; }
        .admin-filter-field label { font-size:12px; color:#64748b; font-weight:600; }
        .admin-filter-actions { display:flex; gap:8px; align-items:center; }
        .admin-pagination {
            display:flex; align-items:center; justify-content:space-between; gap:12px;
            margin-top:16px; flex-wrap:wrap;
        }
        .admin-pagination-meta { color:#64748b; font-size:13px; }
        .admin-pagination-links { display:flex; gap:8px; flex-wrap:wrap; }
        .admin-page-link {
            display:inline-flex; align-items:center; justify-content:center;
            min-width:38px; height:36px; padding:0 12px;
            border-radius:10px; text-decoration:none; font-weight:600; font-size:13px;
            background:#e2e8f0; color:#0f172a;
        }
        .admin-page-link.is-active { background:#2563eb; color:#fff; }
        .copy-toast {
            position:fixed; z-index:9999;
            background:rgba(15,23,42,.92); color:#fff;
            padding:10px 16px; border-radius:12px;
            font-size:13px; line-height:1.6;
            box-shadow:0 8px 24px rgba(0,0,0,.18);
            pointer-events:none;
            opacity:0; transition:opacity .18s ease;
            max-width:300px;
        }
        .copy-toast.show { opacity:1; }
        .copy-toast-title { font-weight:700; margin-bottom:3px; color:#86efac; }
        .copy-toast-sub { color:#cbd5e1; font-size:12px; }
        .qr-overlay {
            position:fixed; inset:0; z-index:8888;
            background:rgba(15,23,42,.45);
            display:flex; align-items:center; justify-content:center;
            padding:24px;
        }
        .qr-modal {
            position:relative;
            background:#fff; border-radius:22px;
            padding:30px 28px 22px; text-align:center;
            box-shadow:0 24px 60px rgba(15,23,42,.22);
            min-width:300px;
        }
        .qr-modal h4 { margin:0 0 14px; font-size:15px; color:#0f172a; }
        .qr-modal canvas { border-radius:10px; display:block; margin:0 auto; }
        .qr-modal .qr-name { margin-top:12px; font-size:14px; font-weight:700; color:#1e293b; }
        .qr-modal .qr-verify { margin-top:6px; font-size:12px; color:#64748b; line-height:1.6; }
        .qr-modal .qr-dl {
            display:inline-flex; align-items:center; gap:6px;
            margin-top:14px; padding:8px 18px; border-radius:10px;
            background:linear-gradient(135deg,#2563eb,#8b5cf6); color:#fff;
            font-weight:600; font-size:13px; border:0; cursor:pointer;
        }
        .qr-modal .qr-close {
            position:absolute; top:14px; right:14px;
            width:36px; height:36px; border-radius:999px;
            border:0; cursor:pointer; background:#e2e8f0; color:#334155;
            font-size:14px; font-weight:700;
            display:flex; align-items:center; justify-content:center;
        }
        .qr-modal .qr-close:hover { background:#cbd5e1; }
        .admin-table td { vertical-align:middle !important; padding:10px 12px !important; }
        .admin-table .admin-actions { flex-wrap:nowrap; }
        .admin-table .btn { padding:7px 13px; font-size:12px; }
        @media (max-width: 1120px) {
            .admin-filter-bar { grid-template-columns: 1fr 1fr; }
            .admin-filter-actions { grid-column: 1 / -1; }
        }
    </style>
</head>
<body class="admin-body">
    <?php $shareChannels = share_channel_options(); ?>
    <?php $defaultShareChannel = share_default_channel(); ?>
    <?php if (!isset($filters)) { $filters = ['patient_name' => '', 'created_from' => '', 'created_to' => '']; } ?>
    <?php if (!isset($pagination)) { $pagination = ['page' => 1, 'per_page' => 20, 'total' => count($cases), 'total_pages' => 1]; } ?>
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
            <div><h1>病例管理</h1></div>
            <a class="btn btn-primary" href="<?php echo htmlspecialchars(current_admin_url('admin/cases/create'), ENT_QUOTES, 'UTF-8'); ?>">新建病例</a>
        </div>

        <form class="admin-filter-bar" method="get" action="<?php echo htmlspecialchars(current_admin_url('admin/cases'), ENT_QUOTES, 'UTF-8'); ?>">
            <div class="admin-filter-field">
                <label for="filter-patient-name">患者姓名检索</label>
                <input id="filter-patient-name" type="text" name="patient_name" value="<?php echo htmlspecialchars((string) ($filters['patient_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="输入患者姓名进行检索">
            </div>
            <div class="admin-filter-field">
                <label for="filter-created-from">创建时间起</label>
                <input class="js-admin-date" id="filter-created-from" type="text" name="created_from" value="<?php echo htmlspecialchars((string) ($filters['created_from'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="选择开始日期">
            </div>
            <div class="admin-filter-field">
                <label for="filter-created-to">创建时间止</label>
                <input class="js-admin-date" id="filter-created-to" type="text" name="created_to" value="<?php echo htmlspecialchars((string) ($filters['created_to'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="选择结束日期">
            </div>
            <div class="admin-filter-actions">
                <button class="btn btn-primary" type="submit">筛选</button>
                <a class="btn btn-secondary" href="<?php echo htmlspecialchars(current_admin_url('admin/cases'), ENT_QUOTES, 'UTF-8'); ?>">重置</a>
            </div>
        </form>

        <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>ID</th><th>展示标题</th><th>患者姓名</th><th>验证方式</th><th>状态</th><th>访问链接</th><th>创建时间</th><th>查看次数</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($cases as $item) : ?>
                <?php
                    $verifyMode = (string) ($item['verify_mode'] ?? 'none');
                    $verifyModeLabel = match ($verifyMode) {
                        'password' => '访问密码',
                        'patient_name' => '患者姓名验证',
                        default => '无需验证',
                    };
                    $verifyHint = match ($verifyMode) {
                        'password' => '需验证访问密码：' . (((string) ($item['verify_password_plain'] ?? '')) !== '' ? (string) $item['verify_password_plain'] : '未设置'),
                        'patient_name' => '需验证患者姓名：' . (string) $item['patient_name'],
                        default => '无访问验证',
                    };
                    $verifyHintJs = json_encode($verifyHint);
                    $titleJs = json_encode((string) $item['title']);
                    $cnt = (int) ($item['access_count'] ?? 0);
                ?>
                <tr>
                    <td><?php echo (int) $item['id']; ?></td>
                    <td><?php echo htmlspecialchars((string) $item['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $item['patient_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><span class="admin-pill" style="background:#f0fdf4;color:#15803d;"><?php echo htmlspecialchars($verifyModeLabel, ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td><span class="admin-pill"><?php echo htmlspecialchars((string) $item['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td>
                        <div class="link-actions">
                            <select class="link-channel-select" data-link-channel>
                                <?php foreach ($shareChannels as $channel) : ?>
                                    <option value="<?php echo htmlspecialchars((string) $channel['key'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $channel['key'] === $defaultShareChannel ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars((string) $channel['label'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn-copy" type="button"
                                onclick="copyLink(this, <?php echo htmlspecialchars(json_encode((string) $item['public_token']), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars($titleJs, ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars($verifyHintJs, ENT_QUOTES, 'UTF-8'); ?>)">
                                📋 复制链接
                            </button>
                            <button class="btn-qr" type="button"
                                onclick="showQR(this, <?php echo htmlspecialchars(json_encode((string) $item['public_token']), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars($titleJs, ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars(json_encode((string) $item['patient_name']), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars($verifyHintJs, ENT_QUOTES, 'UTF-8'); ?>)">
                                🔲 二维码
                            </button>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars(substr((string) $item['created_at'], 0, 10), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td style="text-align:center;">
                        <span style="font-size:16px;font-weight:700;color:<?php echo $cnt > 0 ? '#2563eb' : '#94a3b8'; ?>"><?php echo $cnt; ?></span>
                    </td>
                    <td>
                        <div class="admin-actions">
                            <a class="btn btn-primary" href="<?php echo htmlspecialchars(current_admin_url('admin/cases/edit') . '?id=' . (int) $item['id'], ENT_QUOTES, 'UTF-8'); ?>">编辑</a>
                            <form method="post" action="<?php echo htmlspecialchars(current_admin_url('admin/cases/delete') . '?id=' . (int) $item['id'], ENT_QUOTES, 'UTF-8'); ?>" onsubmit="return confirm('确认删除该病例并清理对应 STL 文件吗？');">
                                <button class="btn btn-danger" type="submit">删除</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($cases)) : ?>
                <tr><td colspan="9" style="text-align:center;padding:32px;color:#94a3b8;">暂无符合条件的病例数据</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>

        <?php
            $page = (int) ($pagination['page'] ?? 1);
            $totalPages = (int) ($pagination['total_pages'] ?? 1);
            $total = (int) ($pagination['total'] ?? 0);
            $perPage = (int) ($pagination['per_page'] ?? 20);
            $queryBase = [
                'patient_name' => (string) ($filters['patient_name'] ?? ''),
                'created_from' => (string) ($filters['created_from'] ?? ''),
                'created_to' => (string) ($filters['created_to'] ?? ''),
            ];
            $pageUrl = static function (int $targetPage) use ($queryBase): string {
                $query = $queryBase;
                $query['page'] = $targetPage;
                return current_admin_url('admin/cases') . '?' . http_build_query($query);
            };
            $from = $total > 0 ? (($page - 1) * $perPage + 1) : 0;
            $to = min($total, $page * $perPage);
        ?>

        <div class="admin-pagination">
            <div class="admin-pagination-meta">共 <?php echo $total; ?> 条，当前显示 <?php echo $from; ?> - <?php echo $to; ?> 条</div>
            <div class="admin-pagination-links">
                <?php if ($page > 1) : ?>
                    <a class="admin-page-link" href="<?php echo htmlspecialchars($pageUrl($page - 1), ENT_QUOTES, 'UTF-8'); ?>">上一页</a>
                <?php endif; ?>
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++) : ?>
                    <a class="admin-page-link <?php echo $i === $page ? 'is-active' : ''; ?>" href="<?php echo htmlspecialchars($pageUrl($i), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                <?php if ($page < $totalPages) : ?>
                    <a class="admin-page-link" href="<?php echo htmlspecialchars($pageUrl($page + 1), ENT_QUOTES, 'UTF-8'); ?>">下一页</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="admin-footer">
        <div><strong><?php echo htmlspecialchars(copyright_primary(), ENT_QUOTES, 'UTF-8'); ?></strong></div>
        <div><?php echo admin_copyright_secondary_html(); ?></div>
    </div>
    </div>

    <div class="copy-toast" id="copy-toast"></div>

    <div id="qr-overlay" class="qr-overlay" style="display:none;" onclick="closeQR(event)">
        <div class="qr-modal" id="qr-modal" onclick="event.stopPropagation()">
            <button class="qr-close" type="button" onclick="closeQR()" aria-label="关闭二维码弹窗">✕</button>
            <h4 id="qr-title"></h4>
            <canvas id="qr-canvas"></canvas>
            <div class="qr-name" id="qr-name"></div>
            <div class="qr-verify" id="qr-verify"></div>
            <button class="qr-dl" onclick="downloadQR()">⬇ 保存二维码</button>
        </div>
    </div>

    <script>
    var SHARE_CHANNELS = <?php echo json_encode($shareChannels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    function buildShareUrl(trigger, token) {
        var wrap = trigger && trigger.closest ? trigger.closest('.link-actions') : null;
        var select = wrap ? wrap.querySelector('[data-link-channel]') : null;
        var channelKey = select ? select.value : <?php echo json_encode($defaultShareChannel); ?>;
        var channel = SHARE_CHANNELS[channelKey] || SHARE_CHANNELS[<?php echo json_encode($defaultShareChannel); ?>];
        if (!channel) { return '/v?token=' + encodeURIComponent(token); }
        var base = channel.mode === 'dynamic'
            ? window.location.protocol + '//' + window.location.hostname + ':<?php echo preg_match('/:(\d+)$/', front_base_url(), $m) ? (int) $m[1] : 80; ?>'
            : channel.base_url;
        return String(base).replace(/\/$/, '') + '/v?token=' + encodeURIComponent(token);
    }

    function copyLink(btn, token, title, verifyHint) {
        var url = buildShareUrl(btn, token);
        var fullText = url + (verifyHint && verifyHint !== '无访问验证' ? ' ' + verifyHint : '');
        var doShow = function() { showToast(btn, title, verifyHint); };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(fullText).then(doShow).catch(function() { fallbackCopy(fullText); doShow(); });
        } else { fallbackCopy(fullText); doShow(); }
    }
    function fallbackCopy(url) {
        var ta = document.createElement('textarea');
        ta.value = url; ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); } catch(e) {}
        document.body.removeChild(ta);
    }
    var toastTimer = null;
    function showToast(btn, title, verifyHint) {
        var toast = document.getElementById('copy-toast');
        var rect = btn.getBoundingClientRect();
        toast.innerHTML = '<div class="copy-toast-title">✓ 复制成功</div>' +
            '<div class="copy-toast-sub">' + escHtml(title) + '</div>' +
            '<div class="copy-toast-sub">' + escHtml(verifyHint) + '</div>';
        toast.style.top = (rect.bottom + window.scrollY + 8) + 'px';
        toast.style.left = (rect.left + window.scrollX) + 'px';
        toast.classList.add('show');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function() { toast.classList.remove('show'); }, 4000);
    }

    var currentQRUrl = '';
    function showQR(btn, token, title, patientName, verifyHint) {
        var url = buildShareUrl(btn, token);
        currentQRUrl = url;
        document.getElementById('qr-title').textContent = title;
        document.getElementById('qr-name').textContent = patientName || '未填写患者姓名';
        document.getElementById('qr-verify').textContent = verifyHint || '无访问验证';
        generateQRCard(url, patientName || '未填写患者姓名', verifyHint || '无访问验证', document.getElementById('qr-canvas'), 220);
        document.getElementById('qr-overlay').style.display = 'flex';
    }
    function closeQR(e) {
        if (!e || e.target === document.getElementById('qr-overlay') || !e.target) {
            document.getElementById('qr-overlay').style.display = 'none';
        }
    }
    function downloadQR() {
        var canvas = document.getElementById('qr-canvas');
        var link = document.createElement('a');
        link.download = 'qrcode.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    }
    function generateQRCard(text, patientName, verifyHint, canvas, size) {
        if (typeof qrcode === 'undefined') { canvas.getContext('2d').fillText('加载中...', 10, 80); return; }
        var qr = qrcode(0, 'M');
        qr.addData(text); qr.make();
        var moduleCount = qr.getModuleCount();
        var qrSize = size;
        var cardWidth = qrSize + 40;
        var cardHeight = qrSize + 122;
        var cellSize = Math.floor(qrSize / (moduleCount + 4));
        var actualQrSize = cellSize * moduleCount;
        var qrLeft = Math.floor((cardWidth - actualQrSize) / 2);
        var qrTop = 20;
        var ctx = canvas.getContext('2d');
        canvas.width = cardWidth; canvas.height = cardHeight;
        ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, cardWidth, cardHeight);
        ctx.strokeStyle = '#e2e8f0'; ctx.lineWidth = 1; ctx.strokeRect(0.5, 0.5, cardWidth - 1, cardHeight - 1);
        ctx.fillStyle = '#000000';
        for (var row = 0; row < moduleCount; row++) {
            for (var col = 0; col < moduleCount; col++) {
                if (qr.isDark(row, col)) { ctx.fillRect(qrLeft + col * cellSize, qrTop + row * cellSize, cellSize, cellSize); }
            }
        }
        ctx.fillStyle = '#1e293b';
        ctx.font = 'bold 18px Arial';
        ctx.textAlign = 'center';
        ctx.fillText(patientName, cardWidth / 2, qrTop + actualQrSize + 34);
        ctx.fillStyle = '#64748b';
        ctx.font = '13px Arial';
        ctx.fillText(verifyHint, cardWidth / 2, qrTop + actualQrSize + 58);
        ctx.font = '12px Arial';
        ctx.fillText('扫描二维码访问病例', cardWidth / 2, qrTop + actualQrSize + 84);
    }
    function escHtml(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeQR(); });
    </script>
    <script src="<?php echo htmlspecialchars(asset_url('js/qrcode.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(asset_url('css/air-datepicker.min.css'), ENT_QUOTES, 'UTF-8'); ?>">
    <script src="<?php echo htmlspecialchars(asset_url('js/air-datepicker.min.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script>
    (function () {
        if (typeof AirDatepicker === 'undefined') { return; }
        var zhLocale = {
            days: ['周日', '周一', '周二', '周三', '周四', '周五', '周六'],
            daysShort: ['日', '一', '二', '三', '四', '五', '六'],
            daysMin: ['日', '一', '二', '三', '四', '五', '六'],
            months: ['一月', '二月', '三月', '四月', '五月', '六月', '七月', '八月', '九月', '十月', '十一月', '十二月'],
            monthsShort: ['1月', '2月', '3月', '4月', '5月', '6月', '7月', '8月', '9月', '10月', '11月', '12月'],
            today: '今天',
            clear: '清除',
            dateFormat: 'yyyy-MM-dd',
            firstDay: 1
        };
        Array.prototype.forEach.call(document.querySelectorAll('.js-admin-date'), function (input) {
            new AirDatepicker(input, {
                autoClose: true,
                locale: zhLocale,
                selectedDates: input.value ? [input.value] : [],
                buttons: [
                    {
                        content: '今天',
                        className: 'airdp-btn-today',
                        onClick: function (dp) {
                            dp.selectDate(new Date());
                        }
                    },
                    {
                        content: '清除',
                        className: 'airdp-btn-clear',
                        onClick: function (dp) {
                            dp.clear();
                        }
                    }
                ],
                dateFormat: 'yyyy-MM-dd',
                altFieldDateFormat: 'yyyy/MM/dd',
                onShow: function (isFinished, dp) {
                    if (!isFinished && dp && dp.$datepicker) {
                        dp.$datepicker.classList.add('admin-airdp-theme');
                    }
                }
            });
        });
    })();
    </script>
</body>
</html>
