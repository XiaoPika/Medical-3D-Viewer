<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo htmlspecialchars(format_page_title((string) $case['title']), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(asset_url('css/viewer.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body class="viewer-page">
    <div class="viewer-layout">
        <header class="viewer-header">
            <div class="viewer-header-title">
                <strong><?php echo htmlspecialchars((string) $case['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <div class="viewer-header-sub">病例编号：<?php echo htmlspecialchars((string) $case['case_no'], ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
            <div class="viewer-header-copyright">
                <div><?php echo htmlspecialchars(copyright_primary(), ENT_QUOTES, 'UTF-8'); ?></div>
                <div><?php echo copyright_secondary_html(); ?></div>
            </div>
            <div class="viewer-header-copyright-mobile" aria-label="项目标识">
                <strong><?php echo htmlspecialchars((string) $appName, ENT_QUOTES, 'UTF-8'); ?></strong>
                <span>3D Viewer</span>
            </div>
        </header>

        <main class="viewer-stage">
            <div id="viewer-loading" class="viewer-loading">正在初始化 3D 查看器...</div>
            <div class="viewer-rotation-hint" aria-hidden="true"></div>
            <div id="viewer-canvas" class="viewer-canvas"></div>

            <aside id="viewer-sidebar" class="viewer-sidebar viewer-sidebar--hidden">
                <h3 class="viewer-sidebar-title">模型列表</h3>
                <ul id="viewer-model-list" class="viewer-model-list"></ul>
            </aside>

            <div id="viewer-note-modal" class="viewer-note-modal viewer-note-modal--hidden" aria-hidden="true" inert>
                <div class="viewer-note-card" role="dialog" aria-modal="true" aria-labelledby="viewer-note-title" tabindex="-1">
                    <div class="viewer-note-header">
                        <strong id="viewer-note-title">病例备注</strong>
                        <button class="viewer-note-close" type="button" data-action="close-note-modal">关闭</button>
                    </div>
                    <div id="viewer-note-content" class="viewer-note-content"></div>
                </div>
            </div>
        </main>

        <footer class="viewer-console">
            <button class="viewer-btn viewer-btn--model-list" type="button" data-action="toggle-model-list">模型列表</button>
            <button class="viewer-btn viewer-btn--secondary" type="button" data-action="toggle-note-modal">显示备注</button>
            <button class="viewer-btn viewer-btn--secondary" type="button" data-action="reset-view">重置</button>
            <button class="viewer-btn viewer-btn--secondary" type="button" data-action="toggle-background">背景</button>
            <button class="viewer-btn viewer-btn--secondary" type="button" data-action="toggle-light">光照</button>
        </footer>
    </div>

    <script>
        window.__MED3D_CASE__ = {
            token: <?php echo json_encode($token); ?>,
            caseId: <?php echo json_encode((int) $case['id']); ?>,
            title: <?php echo json_encode((string) $case['title']); ?>,
            description: <?php echo json_encode((string) $caseDescription); ?>,
            modelsEndpoint: <?php echo json_encode(current_front_url('viewer/models')); ?>,
            processingPollMs: <?php echo json_encode((int) (($viewerConfig['processing']['poll_interval_ms'] ?? 5000))); ?>,
            maxPixelRatio: <?php echo json_encode((float) (($viewerConfig['renderer']['max_pixel_ratio'] ?? 1.25))); ?>
        };
    </script>
    <script src="<?php echo htmlspecialchars(asset_url('js/model-panel.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script src="<?php echo htmlspecialchars(asset_url('js/controls.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script src="<?php echo htmlspecialchars(asset_url('js/viewer.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script>
        var viewer = window.Med3DViewer.bootstrap(window.__MED3D_CASE__);
        window.Med3DControls.bindConsole(viewer);
        viewer.init();
    </script>
</body>
</html>
