<?php
// 404.php
http_response_code(404);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = $_SESSION['role'] ?? null;
$requestedUri = $_SERVER['REQUEST_URI'] ?? '/';
$homeUrl = '/login.php';
$homeLabel = 'Back to Login';

if ($role === 'admin') {
    $homeUrl = '/admin/dashboard.php';
    $homeLabel = 'Go to Admin Dashboard';
} elseif ($role === 'faculty') {
    $homeUrl = '/faculty/dashboard.php';
    $homeLabel = 'Go to Faculty Dashboard';
} elseif ($role === 'student') {
    $homeUrl = '/student/dashboard.php';
    $homeLabel = 'Go to Student Dashboard';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Page Not Found | AcadNexus</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #070b19;
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow: hidden;
            position: relative;
        }

        /* Animated Background Orbs */
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.45;
            pointer-events: none;
            animation: orbFloat 14s ease-in-out infinite alternate;
        }
        .orb-1 {
            width: 420px;
            height: 420px;
            background: radial-gradient(circle, #6366f1, #4338ca);
            top: -120px;
            left: -100px;
        }
        .orb-2 {
            width: 380px;
            height: 380px;
            background: radial-gradient(circle, #10b981, #047857);
            bottom: -110px;
            right: -90px;
            animation-delay: -5s;
        }
        .orb-3 {
            width: 260px;
            height: 260px;
            background: radial-gradient(circle, #ec4899, #8b5cf6);
            top: 45%;
            left: 55%;
            opacity: 0.25;
            animation-delay: -9s;
        }

        @keyframes orbFloat {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(36px, -28px) scale(1.08); }
        }

        /* Subtle Grid Overlay */
        .grid-bg {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 48px 48px;
            mask-image: radial-gradient(circle at center, black 35%, transparent 80%);
            pointer-events: none;
        }

        /* Glassmorphic Card */
        .nf-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 560px;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 28px;
            padding: 48px 36px;
            text-align: center;
            box-shadow:
                0 30px 70px -15px rgba(0, 0, 0, 0.65),
                inset 0 1px 0 rgba(255, 255, 255, 0.15);
            transition: transform 0.2s ease-out;
        }

        .nf-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(99, 102, 241, 0.15);
            border: 1px solid rgba(129, 140, 248, 0.3);
            color: #a5b4fc;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 18px;
        }
        .nf-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #818cf8;
            box-shadow: 0 0 10px #818cf8;
            animation: pulse 1.8s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(0.8); }
        }

        .nf-code {
            font-size: clamp(84px, 16vw, 132px);
            font-weight: 900;
            line-height: 0.95;
            margin: 0 0 14px;
            letter-spacing: -0.05em;
            background: linear-gradient(135deg, #ffffff 15%, #a5b4fc 55%, #34d399 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            filter: drop-shadow(0 12px 28px rgba(99, 102, 241, 0.35));
            animation: floatCode 4s ease-in-out infinite;
        }
        @keyframes floatCode {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }

        .nf-title {
            margin: 0 0 12px;
            font-size: 24px;
            font-weight: 800;
            color: #f8fafc;
            letter-spacing: -0.02em;
        }
        .nf-desc {
            margin: 0 auto 22px;
            max-width: 420px;
            font-size: 14.5px;
            line-height: 1.65;
            color: #94a3b8;
        }
        .nf-path-box {
            display: inline-block;
            max-width: 100%;
            margin: 0 auto 28px;
            padding: 8px 14px;
            border-radius: 10px;
            background: rgba(2, 6, 23, 0.7);
            border: 1px solid rgba(248, 113, 113, 0.28);
            color: #fca5a5;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12.5px;
            word-break: break-all;
        }

        .nf-actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .nf-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 13px 22px;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: transform 0.16s ease, box-shadow 0.16s ease, background 0.16s ease;
        }
        .nf-btn-primary {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: #ffffff;
            box-shadow: 0 10px 24px rgba(79, 70, 229, 0.4);
        }
        .nf-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(79, 70, 229, 0.55);
        }
        .nf-btn-secondary {
            background: rgba(255, 255, 255, 0.06);
            color: #e2e8f0;
            border: 1px solid rgba(255, 255, 255, 0.14);
        }
        .nf-btn-secondary:hover {
            background: rgba(255, 255, 255, 0.12);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    <div class="grid-bg"></div>

    <main class="nf-card" id="nfCard">
        <div class="nf-pill">
            <span class="nf-dot"></span>
            AcadNexus Navigation
        </div>
        <h1 class="nf-code">404</h1>
        <h2 class="nf-title">Lost in the Academic Orbit</h2>
        <p class="nf-desc">
            The requested resource was not found on this server. It may have been moved, renamed, or removed.
        </p>
        <div class="nf-path-box">
            <?php echo htmlspecialchars($requestedUri, ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <div class="nf-actions">
            <a href="<?php echo htmlspecialchars($homeUrl); ?>" class="nf-btn nf-btn-primary">
                ← <?php echo htmlspecialchars($homeLabel); ?>
            </a>
            <button type="button" onclick="history.back()" class="nf-btn nf-btn-secondary">
                Go Back
            </button>
        </div>
    </main>

    <script>
        (function () {
            const card = document.getElementById('nfCard');
            document.addEventListener('mousemove', function (e) {
                const x = (window.innerWidth / 2 - e.clientX) / 45;
                const y = (window.innerHeight / 2 - e.clientY) / 45;
                card.style.transform = 'rotateY(' + (-x) + 'deg) rotateX(' + y + 'deg)';
            });
            document.addEventListener('mouseleave', function () {
                card.style.transform = 'rotateY(0deg) rotateX(0deg)';
            });
        })();
    </script>
</body>
</html>

