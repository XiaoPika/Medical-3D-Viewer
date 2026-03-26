<?php if (!isset($models)) { $models = []; } ?>
<?php if (!isset($uploadError)) { $uploadError = ''; } ?>
<?php if (!isset($uploadNotice)) { $uploadNotice = ''; } ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(format_page_title((string) $pageTitle), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(asset_url('css/admin.css'), ENT_QUOTES, 'UTF-8'); ?>">
    <style>
        .upload-file-label {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 11px 16px; border-radius: 14px; font-weight: 600; cursor: pointer;
            background: linear-gradient(135deg, #2563eb 0%, #8b5cf6 100%);
            color: #fff; box-shadow: 0 16px 30px rgba(79,70,229,.18);
            transition: transform .16s ease, box-shadow .16s ease;
            font-family: inherit; font-size: inherit;
        }
        .upload-file-label:hover { transform: translateY(-1px); }
        .upload-file-label input[type="file"] { display: none; }
        #pending-files-list { margin-top: 16px; display: grid; gap: 12px; }
        .pending-file-card {
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px;
            padding: 14px 16px; display: grid;
            grid-template-columns: 1fr 1.2fr 70px 50px 90px 50px; gap: 10px; align-items: center;
        }
        .pending-file-name { font-size: 13px; font-weight: 600; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pending-file-card label { font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 3px; display: block; }
        .pending-file-card input[type="text"],
        .pending-file-card input[type="number"] { width: 100%; padding: 7px 10px; border-radius: 9px; border: 1px solid #cbd5e1; font: inherit; font-size: 13px; }
        .pending-file-card .color-chip { width: 36px; height: 36px; }
        @media (max-width: 900px) { .pending-file-card { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body class="admin-body">
    <?php $shareChannels = share_channel_options(); ?>
    <?php $defaultShareChannel = share_default_channel(); ?>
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

    <div class="admin-stack">
        <div class="admin-card">
            <div class="admin-title-row">
                <div><h1 style="margin:0;"><?php echo htmlspecialchars((string) $pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1></div>
                <a class="btn btn-secondary" href="<?php echo htmlspecialchars(current_admin_url('admin/cases'), ENT_QUOTES, 'UTF-8'); ?>">返回列表</a>
            </div>

            <div class="admin-link-box" style="margin-bottom:20px; display:grid; gap:10px;">
                <strong>访问链接</strong>
                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <select id="edit-share-channel" class="link-channel-select">
                        <?php foreach ($shareChannels as $channel) : ?>
                            <option value="<?php echo htmlspecialchars((string) $channel['key'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $channel['key'] === $defaultShareChannel ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars((string) $channel['label'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-secondary" type="button" onclick="copyEditShareLink()">复制链接</button>
                </div>
                <a id="edit-share-link" target="_blank" rel="noopener noreferrer" href="#"></a>
            </div>

            <?php require __DIR__ . '/_form.php'; ?>
        </div>

        <div class="admin-card" id="models">
            <div class="admin-title-row">
                <div><h2 style="margin:0;">STL 模型管理</h2></div>
            </div>

            <?php if ($uploadError !== '') : ?>
                <div class="error-box"><?php echo htmlspecialchars((string) $uploadError, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php unset($_SESSION['admin_model_upload_error']); ?>
            <?php endif; ?>

            <?php if ($uploadNotice !== '') : ?>
                <div class="success-box"><?php echo htmlspecialchars((string) $uploadNotice, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php unset($_SESSION['admin_model_upload_notice']); ?>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data"
                  action="<?php echo htmlspecialchars(current_admin_url('admin/models/upload') . '?case_id=' . (int) $case['id'], ENT_QUOTES, 'UTF-8'); ?>"
                  id="upload-form">
                <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
                    <label class="upload-file-label">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        选择 STL 文件（可多选）
                        <input type="file" name="model_file[]" accept=".stl" multiple id="stl-file-input">
                    </label>
                </div>
                <div id="pending-files-list"></div>
                <div id="upload-submit-row" style="display:none; margin-top:16px;">
                    <button class="btn btn-primary" type="submit">上传全部模型</button>
                </div>
            </form>

            <div class="admin-section-divider"></div>

            <form method="post" action="<?php echo htmlspecialchars(current_admin_url('admin/models/batch-update') . '?case_id=' . (int) $case['id'], ENT_QUOTES, 'UTF-8'); ?>" class="admin-batch-form">
                <div class="admin-actions between" style="margin-bottom:12px;">
                    <span class="muted">已上传模型（保留原始 STL，前台仅使用预处理后的 GLB 展示资产）</span>
                    <button class="btn btn-primary" type="submit">统一保存</button>
                </div>
                <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>原始文件</th><th>原始大小</th><th>展示资产</th><th>状态</th><th>名称</th><th>排序</th><th>颜色</th><th>透明度</th><th>默认显示</th><th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($models as $model) : ?>
                        <?php
                            $sizeBytes = (int) ($model['file_size'] ?? 0);
                            $sizeMb = $sizeBytes > 0 ? round($sizeBytes / 1048576, 2) . ' MB' : '-';
                            $displayBytes = (int) ($model['display_file_size'] ?? 0);
                            $displayMb = $displayBytes > 0 ? round($displayBytes / 1048576, 2) . ' MB' : '-';
                            $processStatus = (string) ($model['process_status'] ?? 'pending');
                            $statusLabel = $processStatus === 'ready' ? '已完成' : ($processStatus === 'failed' ? '失败' : ($processStatus === 'processing' ? '处理中' : '待处理'));
                            $statusClass = $processStatus === 'ready' ? 'status-ready' : ($processStatus === 'failed' ? 'status-failed' : 'status-pending');
                        ?>
                        <tr>
                            <td><?php echo (int) $model['id']; ?></td>
                            <td><span class="muted"><?php echo htmlspecialchars((string) $model['origin_filename'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td><span class="muted"><?php echo htmlspecialchars($sizeMb, ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td>
                                <div class="muted"><?php echo htmlspecialchars($displayMb, ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="muted" style="font-size:12px; margin-top:4px;">
                                    <?php echo !empty($model['display_file_path']) ? htmlspecialchars((string) ($model['display_format'] ?? 'GLB'), ENT_QUOTES, 'UTF-8') : '尚未生成'; ?>
                                </div>
                            </td>
                            <td>
                                <span class="admin-pill <?php echo htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php if (!empty($model['processed_at'])) : ?>
                                    <div class="muted" style="margin-top:6px;font-size:12px;">
                                        <?php echo htmlspecialchars((string) $model['processed_at'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($model['process_error'])) : ?>
                                    <div class="muted" style="margin-top:6px;color:#b91c1c;font-size:12px;white-space:normal;max-width:220px;">
                                        <?php echo htmlspecialchars((string) $model['process_error'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><input type="text" name="models[<?php echo (int) $model['id']; ?>][display_name]" value="<?php echo htmlspecialchars((string) $model['display_name'], ENT_QUOTES, 'UTF-8'); ?>" style="min-width:110px;"></td>
                            <td><input type="number" name="models[<?php echo (int) $model['id']; ?>][sort_order]" value="<?php echo (int) ($model['sort_order'] ?? 0); ?>" style="width:60px;"></td>
                            <td><input class="color-chip" type="color" name="models[<?php echo (int) $model['id']; ?>][color_hex]" value="<?php echo htmlspecialchars((string) ($model['color_hex'] ?? '#d9e2f2'), ENT_QUOTES, 'UTF-8'); ?>"></td>
                            <td><input class="input-no-spin" type="number" step="0.1" min="0.1" max="1" name="models[<?php echo (int) $model['id']; ?>][opacity]" value="<?php echo htmlspecialchars((string) ($model['opacity'] ?? '1'), ENT_QUOTES, 'UTF-8'); ?>" style="width:70px;"></td>
                            <td style="text-align:center;"><input type="checkbox" name="models[<?php echo (int) $model['id']; ?>][is_visible_default]" value="1" <?php echo !empty($model['is_visible_default']) ? 'checked' : ''; ?>></td>
                            <td>
                                <input type="hidden" name="models[<?php echo (int) $model['id']; ?>][id]" value="<?php echo (int) $model['id']; ?>">
                                <?php if ($processStatus === 'failed') : ?>
                                    <button class="btn btn-secondary" type="submit"
                                            formaction="<?php echo htmlspecialchars(current_admin_url('admin/models/retry-processing') . '?id=' . (int) $model['id'] . '&case_id=' . (int) $case['id'], ENT_QUOTES, 'UTF-8'); ?>"
                                            formmethod="post"
                                            formnovalidate
                                            style="margin-bottom:8px;">
                                        重试预处理
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-danger" type="submit"
                                        formaction="<?php echo htmlspecialchars(current_admin_url('admin/models/delete') . '?id=' . (int) $model['id'] . '&case_id=' . (int) $case['id'], ENT_QUOTES, 'UTF-8'); ?>"
                                        formmethod="post"
                                        formnovalidate
                                        onclick="return confirm('确定删除此模型吗？');">
                                    删除
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($models)) : ?>
                        <tr><td colspan="11" style="text-align:center;padding:24px;color:#94a3b8;">暂无模型，请上传 STL 文件</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </form>
        </div>
    </div>
    <div class="admin-footer">
        <div><strong><?php echo htmlspecialchars(copyright_primary(), ENT_QUOTES, 'UTF-8'); ?></strong></div>
        <div><?php echo admin_copyright_secondary_html(); ?></div>
    </div>
    </div>

    <script>
    (function () {
        var shareChannels = <?php echo json_encode($shareChannels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        var defaultChannel = <?php echo json_encode($defaultShareChannel); ?>;
        var token = <?php echo json_encode((string) $case['public_token']); ?>;
        var shareSelect = document.getElementById('edit-share-channel');
        var shareLink = document.getElementById('edit-share-link');
        var input = document.getElementById('stl-file-input');
        var listEl = document.getElementById('pending-files-list');
        var submitRow = document.getElementById('upload-submit-row');
        var palette = ['#d9e2f2','#f2d9d9','#d9f2e0','#f2edd9','#e8d9f2','#d9f0f2','#f2d9ec','#e8f2d9'];
        var paletteIdx = 0;
        function buildShareUrl(channelKey) {
            var channel = shareChannels[channelKey] || shareChannels[defaultChannel];
            if (!channel) {
                return '/v?token=' + encodeURIComponent(token);
            }
            var base = channel.mode === 'dynamic'
                ? window.location.protocol + '//' + window.location.hostname + ':<?php echo preg_match('/:(\d+)$/', front_base_url(), $m) ? (int) $m[1] : 80; ?>'
                : channel.base_url;
            return String(base).replace(/\/$/, '') + '/v?token=' + encodeURIComponent(token);
        }
        function syncShareLink() {
            if (!shareLink || !shareSelect) { return; }
            var url = buildShareUrl(shareSelect.value);
            shareLink.href = url;
            shareLink.textContent = url;
        }
        window.copyEditShareLink = function () {
            var url = buildShareUrl(shareSelect ? shareSelect.value : defaultChannel);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url);
            } else {
                var ta = document.createElement('textarea');
                ta.value = url; ta.style.position = 'fixed'; ta.style.opacity = '0';
                document.body.appendChild(ta); ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(ta);
            }
        };
        if (shareSelect) {
            shareSelect.addEventListener('change', syncShareLink);
            syncShareLink();
        }
        if (!input) return;
        input.addEventListener('change', function () {
            listEl.innerHTML = ''; paletteIdx = 0;
            if (!this.files || this.files.length === 0) { submitRow.style.display = 'none'; return; }
            submitRow.style.display = 'block';
            Array.prototype.forEach.call(this.files, function (file, idx) {
                var baseName = file.name.replace(/\.stl$/i, '');
                var color = palette[paletteIdx++ % palette.length];
                var card = document.createElement('div');
                card.className = 'pending-file-card';
                card.innerHTML =
                    '<div><label>文件</label><div class="pending-file-name" title="' + escHtml(file.name) + '">' + escHtml(file.name) + '</div></div>' +
                    '<div><label>显示名称</label><input type="text" name="display_names[' + idx + ']" value="' + escHtml(baseName) + '" placeholder="模型名称"></div>' +
                    '<div><label>排序</label><input type="number" name="sort_orders[' + idx + ']" value="' + idx + '" min="0"></div>' +
                    '<div><label>颜色</label><input class="color-chip" type="color" name="color_hexes[' + idx + ']" value="' + color + '"></div>' +
                    '<div><label>透明度</label><input class="input-no-spin" type="number" step="0.1" min="0.1" max="1" name="opacities[' + idx + ']" value="1"></div>' +
                    '<div style="padding-top:18px;"><input type="checkbox" name="visibles[' + idx + ']" value="1" checked> <label style="font-size:11px;font-weight:normal;">显示</label></div>';
                listEl.appendChild(card);
            });
        });
        function escHtml(s) { return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    })();
    </script>
</body>
</html>
