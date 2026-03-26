<?php
if (!empty($case['expires_at'])) {
    $defaultExpires = str_replace(' ', 'T', substr((string) $case['expires_at'], 0, 16));
} elseif (empty($case['id'])) {
    $defaultExpires = date('Y-m-d\TH:i', strtotime('+1 year'));
} else {
    $defaultExpires = '';
}

$verifyMode = (string) ($case['verify_mode'] ?? 'password');
$isCreateMode = empty($case['id']);
?>
<style>
.form-section { margin-bottom: 28px; }
.form-section-title { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #94a3b8; margin-bottom: 14px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0; }
.form-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px 18px; }
.form-grid .full { grid-column: 1 / -1; }
.form-grid .half { grid-column: span 1; }
.form-grid .two { grid-column: span 2; }
.form-field { display: flex; flex-direction: column; gap: 6px; }
.form-field label { font-size: 13px; font-weight: 600; color: #334155; }
.form-field label .opt { font-weight: 400; color: #94a3b8; font-size: 11px; margin-left: 4px; }
.form-field input, .form-field select, .form-field textarea {
    width: 100%; padding: 10px 13px; border-radius: 12px; border: 1px solid #cbd5e1;
    background: rgba(255,255,255,.95); color: #0f172a; font: inherit; font-size: 14px;
    transition: border-color .2s, box-shadow .2s;
}
.form-field input:focus, .form-field select:focus, .form-field textarea:focus {
    outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.1);
}
.form-field textarea { min-height: 80px; resize: vertical; }
.verify-mode-cards { display: flex; gap: 10px; flex-wrap: wrap; }
.verify-card { flex: 1; min-width: 100px; }
.verify-card input[type="radio"] { display: none; }
.verify-card label {
    display: flex; flex-direction: column; align-items: center; gap: 4px;
    padding: 12px 10px; border-radius: 14px; border: 2px solid #e2e8f0;
    cursor: pointer; transition: border-color .18s, background .18s;
    font-size: 13px; font-weight: 600; color: #475569; text-align: center;
}
.verify-card label .icon { font-size: 22px; }
.verify-card input[type="radio"]:checked + label { border-color: #2563eb; background: #eff6ff; color: #1d4ed8; }
.verify-card label:hover { border-color: #93c5fd; background: #f8faff; }

.status-pills { display: flex; gap: 8px; flex-wrap: wrap; }
.status-pill { flex: 1; min-width: 70px; }
.status-pill input[type="radio"] { display: none; }
.status-pill label {
    display: block; text-align: center; padding: 8px 6px; border-radius: 10px;
    border: 2px solid #e2e8f0; cursor: pointer; font-size: 13px; font-weight: 600;
    color: #475569; transition: border-color .15s, background .15s;
}
.status-pill input[type="radio"]:checked + label { border-color: #2563eb; background: #eff6ff; color: #1d4ed8; }
.gender-pills { display: flex; gap: 8px; }
.gender-pill input[type="radio"] { display: none; }
.gender-pill label { padding: 9px 18px; border-radius: 10px; border: 2px solid #e2e8f0; cursor: pointer; font-size: 13px; font-weight: 600; color: #475569; transition: border-color .15s, background .15s; }
.gender-pill input[type="radio"]:checked + label { border-color: #2563eb; background: #eff6ff; color: #1d4ed8; }
.form-actions { display: flex; gap: 10px; padding-top: 8px; }
.upload-file-label {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 11px 16px; border-radius: 14px; font-weight: 600; cursor: pointer;
    background: linear-gradient(135deg, #2563eb 0%, #8b5cf6 100%);
    color: #fff; box-shadow: 0 16px 30px rgba(79,70,229,.18);
    transition: transform .16s ease, box-shadow .16s ease;
    font-family: inherit; font-size: inherit;
}
.upload-file-label:hover { transform: translateY(-1px); }
.upload-file-label input[type="file"] { display:none; }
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
.date-field-wrap { display:grid; gap:8px; }
.date-field-hint { font-size:12px; color:#94a3b8; }
@media (max-width: 700px) { .form-grid { grid-template-columns: 1fr 1fr; } }
@media (max-width: 900px) { .pending-file-card { grid-template-columns: 1fr 1fr; } }
@media (max-width: 480px) { .form-grid { grid-template-columns: 1fr; } .form-grid .two, .form-grid .full { grid-column: 1; } }
</style>

<form method="post" action="<?php echo htmlspecialchars((string) $action, ENT_QUOTES, 'UTF-8'); ?>" enctype="multipart/form-data">

    <div class="form-section">
        <div class="form-section-title">基本信息</div>
        <div class="form-grid">
            <div class="form-field two">
                <label>展示标题</label>
                <input name="title" value="<?php echo htmlspecialchars((string) $case['title'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="病例展示页面的标题" required>
            </div>
            <div class="form-field">
                <label>患者姓名</label>
                <input name="patient_name" value="<?php echo htmlspecialchars((string) $case['patient_name'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="用于验证或显示" required>
            </div>
            <div class="form-field">
                <label>性别</label>
                <div class="gender-pills">
                    <div class="gender-pill">
                        <input type="radio" name="patient_gender" value="" id="g0" <?php echo ($case['patient_gender'] ?? '') === '' ? 'checked' : ''; ?>>
                        <label for="g0">不填</label>
                    </div>
                    <div class="gender-pill">
                        <input type="radio" name="patient_gender" value="男" id="g1" <?php echo ($case['patient_gender'] ?? '') === '男' ? 'checked' : ''; ?>>
                        <label for="g1">男</label>
                    </div>
                    <div class="gender-pill">
                        <input type="radio" name="patient_gender" value="女" id="g2" <?php echo ($case['patient_gender'] ?? '') === '女' ? 'checked' : ''; ?>>
                        <label for="g2">女</label>
                    </div>
                </div>
            </div>
            <div class="form-field half">
                <label>年龄<span class="opt">可选</span></label>
                <input class="input-no-spin" name="patient_age" type="number" min="0" max="150" placeholder="岁" value="<?php echo htmlspecialchars((string) ($case['patient_age'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-field half">
                <label>出生日期<span class="opt">可选</span></label>
                <div class="date-field-wrap">
                    <input class="js-admin-date" id="patient-birthdate" name="patient_birthdate" type="text" placeholder="请选择出生日期" data-max-date="<?php echo htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo htmlspecialchars((string) ($case['patient_birthdate'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="date-field-hint">支持点击日历直接选择日期，默认高亮今天，可手动清空。</div>
                </div>
            </div>
            <div class="form-field full">
                <label>说明<span class="opt">可选</span></label>
                <textarea name="description" placeholder="病例备注、诊断摘要等内部说明（不显示给患者）"><?php echo htmlspecialchars((string) ($case['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">访问设置</div>
        <div class="form-grid">
            <div class="form-field full">
                <label>验证方式</label>
                <div class="verify-mode-cards">
                    <div class="verify-card">
                        <input type="radio" name="verify_mode" value="none" id="vm_none" <?php echo $verifyMode === 'none' ? 'checked' : ''; ?> onchange="onVerifyChange()">
                        <label for="vm_none"><span class="icon">🔓</span>无需验证</label>
                    </div>
                    <div class="verify-card">
                        <input type="radio" name="verify_mode" value="password" id="vm_pwd" <?php echo $verifyMode === 'password' ? 'checked' : ''; ?> onchange="onVerifyChange()">
                        <label for="vm_pwd"><span class="icon">🔑</span>访问密码</label>
                    </div>
                    <div class="verify-card">
                        <input type="radio" name="verify_mode" value="patient_name" id="vm_name" <?php echo ($verifyMode === 'patient_name' || $verifyMode === 'patient_info' || $verifyMode === 'mixed') ? 'checked' : ''; ?> onchange="onVerifyChange()">
                        <label for="vm_name"><span class="icon">👤</span>患者姓名</label>
                    </div>
                </div>
            </div>
            <div class="form-field two" id="pwd-field" style="display:none;">
                <label>访问密码</label>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input name="verify_password" type="text" id="verify-pwd-input" maxlength="20"
                        value="<?php echo htmlspecialchars((string) ($case['verify_password_plain'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="点击右侧按钮自动生成"
                        style="font-size:16px;letter-spacing:.12em;flex:1;">
                    <button type="button" onclick="genPwd()" style="flex-shrink:0;padding:10px 14px;border-radius:12px;border:0;background:#f1f5f9;color:#334155;font-weight:600;font-size:13px;cursor:pointer;white-space:nowrap;">🎲 自动生成</button>
                </div>
                <div style="font-size:12px;color:#94a3b8;margin-top:4px;">可自动生成4位数字密码，也可手动修改为任意内容</div>
            </div>
            <div id="name-hint" style="display:none;grid-column:span 2;padding:10px 14px;background:#f0fdf4;border-radius:10px;font-size:13px;color:#166534;">
                患者访问时需输入与病例一致的姓名（当前：<strong><?php echo htmlspecialchars((string) ($case['patient_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>）
            </div>
            <div class="form-field">
                <label>状态</label>
                <div class="status-pills">
                    <div class="status-pill">
                        <input type="radio" name="status" value="draft" id="s_draft" <?php echo ($case['status'] ?? 'draft') === 'draft' ? 'checked' : ''; ?>>
                        <label for="s_draft">草稿</label>
                    </div>
                    <div class="status-pill">
                        <input type="radio" name="status" value="published" id="s_pub" <?php echo ($case['status'] ?? '') === 'published' ? 'checked' : ''; ?>>
                        <label for="s_pub">已发布</label>
                    </div>
                    <div class="status-pill">
                        <input type="radio" name="status" value="disabled" id="s_dis" <?php echo ($case['status'] ?? '') === 'disabled' ? 'checked' : ''; ?>>
                        <label for="s_dis">停用</label>
                    </div>
                </div>
            </div>
            <div class="form-field two">
                <label>有效期</label>
                <input name="expires_at" type="datetime-local" value="<?php echo htmlspecialchars($defaultExpires, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>
    </div>

    <?php if ($isCreateMode) : ?>
        <div class="form-section">
            <div class="form-section-title">初始 STL 模型 <span style="text-transform:none;color:#94a3b8;font-weight:400;letter-spacing:0;font-size:12px;">可选，创建病例时一并上传</span></div>
            <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
                <label class="upload-file-label">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    选择 STL 文件（可多选）
                    <input type="file" name="model_file[]" accept=".stl" multiple id="stl-file-input-create">
                </label>
            </div>
            <div id="pending-files-list"></div>
        </div>
    <?php endif; ?>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?php echo $isCreateMode ? '创建病例并保存' : '保存'; ?></button>
        <a class="btn btn-secondary" href="<?php echo htmlspecialchars(current_admin_url('admin/cases'), ENT_QUOTES, 'UTF-8'); ?>">取消</a>
    </div>
</form>

<script>
var _pwdGenerated = false;
function genPwd() {
    var pwd = String(Math.floor(1000 + Math.random() * 9000));
    document.getElementById('verify-pwd-input').value = pwd;
    document.getElementById('verify-pwd-input').type = 'text';
    _pwdGenerated = true;
}
function onVerifyChange() {
    var mode = document.querySelector('input[name="verify_mode"]:checked');
    var v = mode ? mode.value : 'none';
    var pwdField = document.getElementById('pwd-field');
    var nameHint = document.getElementById('name-hint');
    pwdField.style.display = v === 'password' ? 'flex' : 'none';
    nameHint.style.display = v === 'patient_name' ? 'block' : 'none';
    if (v === 'password' && !_pwdGenerated) {
        var inp = document.getElementById('verify-pwd-input');
        if (!inp.value) { genPwd(); }
    }
}
onVerifyChange();

(function () {
    var input = document.getElementById('stl-file-input-create');
    var listEl = document.getElementById('pending-files-list');
    var palette = ['#d9e2f2','#f2d9d9','#d9f2e0','#f2edd9','#e8d9f2','#d9f0f2','#f2d9ec','#e8f2d9'];
    var paletteIdx = 0;
    if (!input || !listEl) { return; }
    input.addEventListener('change', function () {
        listEl.innerHTML = ''; paletteIdx = 0;
        if (!this.files || this.files.length === 0) { return; }
        Array.prototype.forEach.call(this.files, function (file, idx) {
            var baseName = file.name.replace(/\.stl$/i, '');
            var color = palette[paletteIdx++ % palette.length];
            var card = document.createElement('div');
            card.className = 'pending-file-card';
            card.innerHTML =
                '<div><label>文件</label><div class="pending-file-name" title="' + escHtml(file.name) + '">' + escHtml(file.name) + '</div></div>' +
                '<div><label>显示名称</label><input type="text" name="display_names[' + idx + ']" value="' + escHtml(baseName) + '" placeholder="模型名称"></div>' +
                '<div><label>排序</label><input class="input-no-spin" type="number" name="sort_orders[' + idx + ']" value="' + idx + '" min="0"></div>' +
                '<div><label>颜色</label><input class="color-chip" type="color" name="color_hexes[' + idx + ']" value="' + color + '"></div>' +
                '<div><label>透明度</label><input class="input-no-spin" type="number" step="0.1" min="0.1" max="1" name="opacities[' + idx + ']" value="1"></div>' +
                '<div style="padding-top:18px;"><input type="checkbox" name="visibles[' + idx + ']" value="1" checked> <label style="font-size:11px;font-weight:normal;">显示</label></div>';
            listEl.appendChild(card);
        });
    });
    function escHtml(s) { return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
})();
</script>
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
            maxDate: input.getAttribute('data-max-date') || '',
            buttons: [
                {
                    content: '今天',
                    className: 'airdp-btn-today',
                    onClick: function (dp) {
                        var today = new Date();
                        dp.selectDate(today);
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
