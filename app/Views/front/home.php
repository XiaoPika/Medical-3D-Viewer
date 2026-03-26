<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(format_page_title((string) $appName), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <style>
        :root {
            --bg: #050816;
            --fg: #e2e8f0;
            --muted: rgba(226, 232, 240, 0.78);
            --card: rgba(11, 18, 36, 0.58);
            --line: rgba(148, 163, 184, 0.16);
            --accent-a: #38bdf8;
            --accent-b: #8b5cf6;
            --accent-c: #22c55e;
        }

        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0;
            font-family: Inter, "PingFang SC", "Microsoft YaHei", Arial, sans-serif;
            color: var(--fg);
            background:
                radial-gradient(circle at 20% 20%, rgba(56,189,248,0.22), transparent 24%),
                radial-gradient(circle at 82% 18%, rgba(139,92,246,0.22), transparent 26%),
                radial-gradient(circle at 50% 82%, rgba(34,197,94,0.14), transparent 20%),
                linear-gradient(180deg, #040712 0%, #07101f 45%, #050816 100%);
            overflow: hidden;
        }

        .landing-shell {
            position: relative;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 28px;
        }

        .landing-grid {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(148,163,184,0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148,163,184,0.05) 1px, transparent 1px);
            background-size: 42px 42px;
            mask-image: radial-gradient(circle at center, rgba(0,0,0,0.9), transparent 78%);
            pointer-events: none;
        }

        .landing-card {
            position: relative;
            width: min(920px, 100%);
            min-height: min(72vh, 680px);
            border-radius: 32px;
            border: 1px solid var(--line);
            background: linear-gradient(135deg, rgba(10, 18, 38, 0.82), rgba(7, 13, 28, 0.62));
            box-shadow:
                0 40px 120px rgba(2, 6, 23, 0.55),
                inset 0 1px 0 rgba(255,255,255,0.06);
            backdrop-filter: blur(22px);
            overflow: hidden;
            display: grid;
            place-items: center;
            padding: 56px 44px;
        }

        .landing-card::before,
        .landing-card::after {
            content: "";
            position: absolute;
            border-radius: 999px;
            filter: blur(26px);
            opacity: 0.9;
            pointer-events: none;
        }

        .landing-card::before {
            width: 220px;
            height: 220px;
            top: -48px;
            right: -48px;
            background: radial-gradient(circle, rgba(56,189,248,0.35), transparent 65%);
        }

        .landing-card::after {
            width: 260px;
            height: 260px;
            left: -72px;
            bottom: -72px;
            background: radial-gradient(circle, rgba(139,92,246,0.32), transparent 68%);
        }

        .landing-content {
            position: relative;
            z-index: 1;
            text-align: center;
            display: grid;
            gap: 22px;
            justify-items: center;
        }

        .landing-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            border-radius: 999px;
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(148,163,184,0.18);
            font-size: 12px;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: rgba(226,232,240,0.76);
        }

        .landing-title {
            margin: 0;
            font-size: clamp(34px, 6vw, 68px);
            line-height: 1.06;
            font-weight: 800;
            letter-spacing: -0.04em;
            background: linear-gradient(135deg, #ffffff 0%, #dbeafe 40%, #c4b5fd 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-wrap: balance;
        }

        .landing-sub {
            font-size: clamp(15px, 2vw, 18px);
            color: var(--muted);
            line-height: 1.9;
        }

        .landing-sub a {
            color: #f8fafc;
            text-decoration: none;
            font-weight: 700;
            position: relative;
        }

        .landing-sub a::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: -4px;
            height: 1px;
            background: linear-gradient(90deg, var(--accent-a), var(--accent-b));
            opacity: 0.8;
        }

        .landing-line {
            width: min(200px, 46vw);
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(148,163,184,0.45), transparent);
        }

        @media (max-width: 640px) {
            .landing-shell { padding: 18px; }
            .landing-card { min-height: 72vh; padding: 40px 22px; border-radius: 26px; }
            .landing-badge { font-size: 11px; letter-spacing: 0.12em; }
            .landing-sub { font-size: 14px; line-height: 1.8; }
        }
    </style>
</head>
<body>
    <div class="landing-shell">
        <div class="landing-grid" aria-hidden="true"></div>
        <main class="landing-card">
            <div class="landing-content">
                <div class="landing-badge">Medical Imaging · 3D Experience</div>
                <div class="landing-line" aria-hidden="true"></div>
                <h2 class="landing-title"><?php echo htmlspecialchars((string) $appName, ENT_QUOTES, 'UTF-8'); ?></h2>
                <div class="landing-sub">安全访问 · 容器化部署 · 三维病例展示</div>
            </div>
        </main>
    </div>
</body>
</html>
