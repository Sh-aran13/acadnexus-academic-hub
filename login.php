<?php
// login.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth.php';

// Redirect if already logged in
redirectIfAuthenticated();

$errorMsg = '';
$successMsg = '';
$redirectUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $loginInput = trim($_POST['username_email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Verify CSRF Token
    if (!verifyCSRFToken()) {
        $errorMsg = 'Security validation failed: invalid CSRF token. Please refresh and try again.';
        setToast('error', $errorMsg);
    } elseif (empty($loginInput) || empty($password)) {
        $errorMsg = 'Please enter both your email/username and password.';
        setToast('error', $errorMsg);
    } else {
        // Rate limiting check
        $throttle = checkLoginThrottling($loginInput, $clientIp);
        if ($throttle['throttled']) {
            $errorMsg = $throttle['message'];
            setToast('error', $errorMsg);
        } else {
            try {
                $pdo = getDBConnection();
                $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?)");
                $stmt->execute([$loginInput, $loginInput]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    if ($user['status'] !== 'active') {
                        recordLoginAttempt($loginInput, $clientIp, false);
                        if ($user['role'] === 'faculty' && $user['status'] === 'pending') {
                            $errorMsg = 'Your faculty account is pending admin approval. You can log in once an administrator approves your account.';
                        } else {
                            // Generic error to prevent enumeration of account status
                            $errorMsg = 'Invalid email/username or password.';
                        }
                        setToast('error', $errorMsg);
                    } else {
                        // Successful login
                        recordLoginAttempt($loginInput, $clientIp, true);

                        // Secure session setup
                        session_regenerate_id(true);
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        // Get profile display name
                        $name = $user['username'];
                        if ($user['role'] === 'student') {
                            $pStmt = $pdo->prepare("SELECT first_name, last_name FROM student_profiles WHERE user_id = ?");
                            $pStmt->execute([$user['id']]);
                            $profile = $pStmt->fetch();
                            if ($profile) $name = $profile['first_name'] . ' ' . $profile['last_name'];
                        } elseif ($user['role'] === 'faculty') {
                            $pStmt = $pdo->prepare("SELECT first_name, last_name FROM faculty_profiles WHERE user_id = ?");
                            $pStmt->execute([$user['id']]);
                            $profile = $pStmt->fetch();
                            if ($profile) $name = 'Prof. ' . $profile['first_name'] . ' ' . $profile['last_name'];
                        } elseif ($user['role'] === 'admin') {
                            $name = 'Administrator';
                        }

                        $_SESSION['user_id'] = (int)$user['id'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['name'] = $name;
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['last_activity'] = time();

                        logActivity($user['id'], 'User login successful');

                        // Safe redirect restricted to internal role dashboard
                        $redirectUrl = getDashboardUrl($user['role']);
                        $successMsg = "Welcome back, " . htmlspecialchars($name) . "! Redirecting to your dashboard...";
                        setToast('success', $successMsg);
                    }
                } else {
                    recordLoginAttempt($loginInput, $clientIp, false);
                    $errorMsg = 'Invalid email/username or password.';
                    setToast('error', $errorMsg);
                }
            } catch (Exception $e) {
                error_log("Login error: " . $e->getMessage());
                $errorMsg = 'An unexpected authentication error occurred. Please try again.';
                setToast('error', $errorMsg);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | AcadNexus – University ERP Platform</title>
    <meta name="theme-color" content="#F8F5EF">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Kelly+Slab&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #252525;
            --primary-dark: #171717;
            --primary-light: #404040;

            --accent: #C65D21;
            --accent-hover: #A94713;
            --accent-light: #F28C38;
            --accent-soft: #FFF0E3;

            --bg: #F8F5EF;
            --bg-secondary: #F3EDE3;
            --surface: #FFFFFF;
            --surface-alt: #FAF7F2;

            --text-primary: #242424;
            --text-secondary: #626262;
            --text-muted: #777777;

            --border: #E4DED4;
            --input-border: #D9D2C7;

            --success: #21865A;
            --success-bg: #E8F5EE;

            --error: #C62828;
            --error-bg: #FDECEC;

            --radius-sm: 8px;
            --radius-md: 14px;
            --radius-lg: 24px;

            --shadow-sm: 0 2px 8px rgba(0,0,0,.05);
            --shadow-md: 0 8px 24px rgba(0,0,0,.08);
            --shadow-lg: 0 20px 50px rgba(0,0,0,.10);

            --font-brand: 'Kelly Slab', Georgia, serif;
            --font-heading: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --font-body: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --transition: 220ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            min-height: 100%;
            -webkit-text-size-adjust: 100%;
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            background: var(--bg);
            color: var(--text-primary);
            font-family: var(--font-body);
            font-size: 16px;
            line-height: 1.55;
        }

        input, button {
            font: inherit;
        }

        img, svg {
            max-width: 100%;
            display: block;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .login-layout {
            width: 100%;
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            grid-template-columns: 1fr;
        }

        /* Left Branding Panel (Hidden on Mobile, 48% on Desktop) */
        .brand-panel {
            display: none;
            position: relative;
            background: linear-gradient(155deg, var(--bg) 0%, var(--accent-soft) 55%, var(--bg-secondary) 100%);
            border-right: 1px solid var(--border);
            padding: 48px 52px;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        .brand-panel::before {
            content: '';
            position: absolute;
            top: -80px;
            right: -80px;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(198, 93, 33, 0.12) 0%, transparent 70%);
            pointer-events: none;
        }

        .brand-lockup {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--surface);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            display: grid;
            place-items: center;
            color: var(--accent);
            flex-shrink: 0;
        }

        .brand-name {
            font-family: var(--font-brand);
            font-size: 1.5rem;
            color: var(--primary);
            line-height: 1.05;
        }

        .brand-sub {
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--accent);
        }

        .brand-hero {
            position: relative;
            z-index: 1;
            max-width: 500px;
        }

        .brand-hero h1 {
            margin: 0 0 14px;
            font-family: var(--font-heading);
            font-size: clamp(1.9rem, 2.8vw, 2.55rem);
            font-weight: 800;
            line-height: 1.15;
            color: var(--primary);
            letter-spacing: -0.02em;
        }

        .brand-hero h1 span {
            color: var(--accent);
        }

        .brand-hero p {
            margin: 0 0 24px;
            color: var(--text-secondary);
            font-size: 1rem;
            line-height: 1.65;
        }

        .campus-illustration {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 16px;
            box-shadow: var(--shadow-md);
            margin-bottom: 24px;
        }

        .feature-pills {
            display: grid;
            gap: 12px;
        }

        .feature-pill {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--primary);
        }

        .feature-pill-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: var(--accent-soft);
            color: var(--accent);
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .brand-footer {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        /* Right Form Panel (Mobile-First) */
        .form-panel {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 20px 16px 28px;
            background: var(--bg);
        }

        .mobile-brand-bar {
            width: 100%;
            max-width: 480px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 44px;
            padding: 8px 12px;
            border-radius: var(--radius-sm);
            font-family: var(--font-heading);
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-secondary);
            transition: color var(--transition), background-color var(--transition);
        }

        .back-link:hover {
            color: var(--accent);
            background: var(--accent-soft);
        }

        .login-card {
            width: 100%;
            max-width: 480px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 24px 20px;
            box-shadow: var(--shadow-md);
            animation: cardFadeIn 260ms ease forwards;
        }

        @keyframes cardFadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card-top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .secure-badge-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: var(--accent-soft);
            color: var(--accent);
            display: grid;
            place-items: center;
        }

        .desktop-back-link {
            display: none;
        }

        .login-title {
            margin: 0 0 6px;
            font-family: var(--font-heading);
            font-size: clamp(1.75rem, 4vw, 2rem);
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.02em;
        }

        .login-subtitle {
            margin: 0 0 22px;
            font-size: 0.96rem;
            color: var(--text-secondary);
        }

        /* Toast Notifications */
        .toast {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: var(--radius-sm);
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 18px;
            animation: toastSlide 220ms ease forwards;
        }

        @keyframes toastSlide {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .toast svg {
            width: 19px;
            height: 19px;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .toast--error {
            background: var(--error-bg);
            color: var(--error);
            border: 1px solid rgba(198, 40, 40, 0.22);
        }

        .toast--success {
            background: var(--success-bg);
            color: var(--success);
            border: 1px solid rgba(33, 134, 90, 0.22);
        }

        /* Form Fields */
        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            margin-bottom: 7px;
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            color: var(--text-muted);
            pointer-events: none;
            display: flex;
            align-items: center;
        }

        .form-input {
            width: 100%;
            min-height: 54px;
            padding: 12px 16px 12px 44px;
            background: var(--surface-alt);
            border: 1.5px solid var(--input-border);
            border-radius: 12px;
            font-size: 16px;
            color: var(--text-primary);
            transition: border-color var(--transition), box-shadow var(--transition), background-color var(--transition);
        }

        .form-input--password {
            padding-right: 50px;
        }

        .form-input::placeholder {
            color: var(--text-muted);
        }

        .form-input:focus {
            outline: none;
            background: var(--surface);
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(198, 93, 33, 0.14);
        }

        .toggle-password {
            position: absolute;
            right: 6px;
            width: 44px;
            height: 44px;
            border: none;
            background: transparent;
            color: var(--text-secondary);
            border-radius: 10px;
            display: grid;
            place-items: center;
            cursor: pointer;
            transition: color var(--transition), background-color var(--transition);
        }

        .toggle-password:hover {
            color: var(--accent);
            background: var(--accent-soft);
        }

        .btn-submit {
            width: 100%;
            min-height: 56px;
            margin-top: 6px;
            padding: 14px 20px;
            border: none;
            border-radius: 12px;
            background: var(--accent);
            color: #FFFFFF;
            font-family: var(--font-heading);
            font-size: 1rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            cursor: pointer;
            box-shadow: 0 6px 18px rgba(198, 93, 33, 0.25);
            transition: background-color var(--transition), transform var(--transition), box-shadow var(--transition);
        }

        .btn-submit:hover {
            background: var(--accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(198, 93, 33, 0.32);
        }

        .btn-submit:active {
            transform: translateY(1px);
        }

        .btn-submit[aria-busy="true"] {
            opacity: 0.85;
            cursor: wait;
        }

        /* Registration Section */
        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 24px 0 16px;
            color: var(--text-muted);
            font-size: 0.86rem;
            font-weight: 500;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        .register-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .register-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 58px;
            padding: 12px 14px;
            border-radius: 14px;
            background: var(--surface);
            border: 1.5px solid var(--border);
            box-shadow: var(--shadow-sm);
            transition: border-color var(--transition), background-color var(--transition), transform var(--transition), box-shadow var(--transition);
        }

        .register-link:hover {
            border-color: var(--accent);
            background: var(--accent-soft);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .reg-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .reg-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: var(--accent-soft);
            color: var(--accent);
            display: grid;
            place-items: center;
            flex-shrink: 0;
            transition: background-color var(--transition), color var(--transition);
        }

        .register-link:hover .reg-icon {
            background: var(--accent);
            color: #FFFFFF;
        }

        .reg-text {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .reg-title {
            font-family: var(--font-heading);
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--primary);
            line-height: 1.2;
        }

        .reg-sub {
            font-size: 0.76rem;
            color: var(--text-secondary);
        }

        .reg-arrow {
            color: var(--accent);
            flex-shrink: 0;
            transition: transform var(--transition);
        }

        .register-link:hover .reg-arrow {
            transform: translateX(3px);
        }

        /* Demo Credentials Card */
        .demo-card {
            margin-top: 22px;
            padding: 16px;
            border-radius: 16px;
            background: var(--surface-alt);
            border: 1px solid var(--border);
        }

        .demo-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }

        .demo-card-title {
            font-family: var(--font-heading);
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--primary);
        }

        .demo-pass-badge {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--accent-hover);
            background: var(--accent-soft);
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid rgba(198, 93, 33, 0.22);
        }

        .demo-role-list {
            display: grid;
            gap: 8px;
        }

        .demo-role-btn {
            width: 100%;
            min-height: 48px;
            padding: 10px 12px;
            border-radius: 10px;
            background: var(--surface);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            cursor: pointer;
            text-align: left;
            transition: border-color var(--transition), background-color var(--transition), transform var(--transition);
        }

        .demo-role-btn:hover {
            border-color: var(--accent);
            background: var(--accent-soft);
            transform: translateY(-1px);
        }

        .demo-role-btn--admin:hover {
            border-color: #701C35;
            background: #FFF4E3;
        }

        .demo-role-info {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .demo-role-name {
            font-family: var(--font-heading);
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--primary);
        }

        .demo-role-email {
            font-size: 0.8rem;
            color: var(--text-secondary);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .demo-fill-tag {
            font-family: var(--font-heading);
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--accent);
            flex-shrink: 0;
        }

        .demo-role-btn--admin .demo-fill-tag {
            color: #701C35;
        }

        .mobile-footer {
            margin-top: 20px;
            font-size: 0.82rem;
            color: var(--text-muted);
            text-align: center;
        }

        /* Tablet & Larger Phones */
        @media (min-width: 480px) {
            .register-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (min-width: 768px) {
            .form-panel {
                padding: 36px 24px;
            }

            .login-card {
                border-radius: 24px;
                padding: 38px 36px;
            }
        }

        /* Desktop Split-Screen (48% / 52%) */
        @media (min-width: 1024px) {
            .login-layout {
                grid-template-columns: 48% 52%;
            }

            .brand-panel {
                display: flex;
            }

            .mobile-brand-bar,
            .mobile-footer {
                display: none;
            }

            .desktop-back-link {
                display: inline-flex;
            }

            .login-card {
                padding: 42px 40px;
                box-shadow: var(--shadow-lg);
            }
        }

        :focus-visible {
            outline: 3px solid var(--accent-light);
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
</head>
<body>
    <main class="login-layout">
        <!-- Left Panel (Desktop) -->
        <section class="brand-panel" aria-label="AcadNexus Platform Overview">
            <a href="index.php" class="brand-lockup" aria-label="AcadNexus Home">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </span>
                <span>
                    <span class="brand-name" style="display:block;">AcadNexus</span>
                    <span class="brand-sub">University ERP Platform</span>
                </span>
            </a>

            <div class="brand-hero">
                <h1>Your Academic Journey, <span>Connected.</span></h1>
                <p>Access your academic workspace, manage university activities, and stay connected through a unified platform.</p>

                <div class="campus-illustration">
                    <svg viewBox="0 0 460 210" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="AcadNexus University Campus Illustration">
                        <rect width="460" height="210" rx="12" fill="#FAF7F2"/>
                        <rect x="0" y="168" width="460" height="42" fill="#F1EDE5"/>
                        <line x1="0" y1="168" x2="460" y2="168" stroke="#C65D21" stroke-opacity="0.4" stroke-width="2"/>
                        <rect x="54" y="88" width="90" height="80" rx="6" fill="#FFFFFF" stroke="#E4DED4" stroke-width="1.5"/>
                        <rect x="316" y="88" width="90" height="80" rx="6" fill="#FFFFFF" stroke="#E4DED4" stroke-width="1.5"/>
                        <rect x="148" y="54" width="164" height="114" rx="8" fill="#252525"/>
                        <polygon points="140,54 230,22 320,54" fill="#C65D21"/>
                        <rect x="210" y="112" width="40" height="56" rx="4" fill="#FFF0E3"/>
                        <rect x="170" y="76" width="22" height="26" rx="3" fill="#404040"/>
                        <rect x="219" y="76" width="22" height="26" rx="3" fill="#F28C38"/>
                        <rect x="268" y="76" width="22" height="26" rx="3" fill="#404040"/>
                    </svg>
                </div>

                <div class="feature-pills">
                    <div class="feature-pill">
                        <span class="feature-pill-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                        </span>
                        Unified Academic Workspace
                    </div>
                    <div class="feature-pill">
                        <span class="feature-pill-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </span>
                        Role-Based Secure Access
                    </div>
                    <div class="feature-pill">
                        <span class="feature-pill-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                        Connected University Experience
                    </div>
                </div>
            </div>

            <div class="brand-footer">
                &copy; <?php echo date('Y'); ?> AcadNexus. University Enterprise Resource Planning System.
            </div>
        </section>

        <!-- Right Panel (Login Form) -->
        <section class="form-panel" aria-label="Sign In Form">
            <div class="mobile-brand-bar">
                <a href="index.php" class="brand-lockup" aria-label="AcadNexus Home">
                    <span class="brand-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                            <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                        </svg>
                    </span>
                    <span>
                        <span class="brand-name" style="font-size:1.25rem;display:block;">AcadNexus</span>
                        <span class="brand-sub" style="font-size:0.65rem;">University ERP</span>
                    </span>
                </a>
                <a href="index.php" class="back-link">&larr; Back to Home</a>
            </div>

            <div class="login-card">
                <div class="card-top-row">
                    <div class="secure-badge-icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </div>
                    <a href="index.php" class="back-link desktop-back-link">&larr; Back to Home</a>
                </div>

                <h2 class="login-title">Welcome Back</h2>
                <p class="login-subtitle">Sign in to access your AcadNexus account.</p>

                <div aria-live="polite">
                    <?php if (!empty($errorMsg)): ?>
                        <div class="toast toast--error" role="alert">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            <span><?php echo htmlspecialchars($errorMsg); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($successMsg)): ?>
                        <div class="toast toast--success" role="status">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                            <span><?php echo $successMsg; ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <form action="login.php" method="POST" id="loginForm">
                    <?php echo csrfField(); ?>

                    <div class="form-group">
                        <label class="form-label" for="username_email">Email Address or Username</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                            </span>
                            <input
                                type="text"
                                id="username_email"
                                name="username_email"
                                class="form-input"
                                placeholder="Enter your email or username"
                                autocomplete="username"
                                value="<?php echo htmlspecialchars($_POST['username_email'] ?? ''); ?>"
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                            </span>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-input form-input--password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                            <button
                                type="button"
                                class="toggle-password"
                                id="togglePasswordBtn"
                                aria-label="Show password"
                                aria-pressed="false"
                            >
                                <svg id="eyeOpenIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg id="eyeClosedIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none;">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="submitBtn">
                        <span>Sign In to AcadNexus</span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"/>
                            <polyline points="12 5 19 12 12 19"/>
                        </svg>
                    </button>
                </form>

                <div class="divider">New to AcadNexus?</div>

                <div class="register-grid">
                    <a href="student/register.php" class="register-link">
                        <span class="reg-left">
                            <span class="reg-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                                </svg>
                            </span>
                            <span class="reg-text">
                                <span class="reg-title">Student</span>
                                <span class="reg-sub">Create account</span>
                            </span>
                        </span>
                        <svg class="reg-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"/>
                            <polyline points="12 5 19 12 12 19"/>
                        </svg>
                    </a>
                    <a href="faculty/register.php" class="register-link">
                        <span class="reg-left">
                            <span class="reg-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="3" width="20" height="14" rx="2"/>
                                    <line x1="8" y1="21" x2="16" y2="21"/>
                                    <line x1="12" y1="17" x2="12" y2="21"/>
                                </svg>
                            </span>
                            <span class="reg-text">
                                <span class="reg-title">Faculty</span>
                                <span class="reg-sub">Create account</span>
                            </span>
                        </span>
                        <svg class="reg-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"/>
                            <polyline points="12 5 19 12 12 19"/>
                        </svg>
                    </a>
                </div>

                <div class="demo-card" aria-label="One-Click Demo Logins">
                    <div class="demo-card-head">
                        <span class="demo-card-title">One-Click Demo Logins</span>
                        <span class="demo-pass-badge">Pass: Password123</span>
                    </div>
                    <div class="demo-role-list">
                        <button type="button" class="demo-role-btn" onclick="autoFillDemo('student@acadnexus.test', 'Password123')">
                            <span class="demo-role-info">
                                <span class="demo-role-name">Student Account</span>
                                <span class="demo-role-email">student@acadnexus.test</span>
                            </span>
                            <span class="demo-fill-tag">Fill &rarr;</span>
                        </button>
                        <button type="button" class="demo-role-btn" onclick="autoFillDemo('faculty@acadnexus.test', 'Password123')">
                            <span class="demo-role-info">
                                <span class="demo-role-name">Faculty Account</span>
                                <span class="demo-role-email">faculty@acadnexus.test</span>
                            </span>
                            <span class="demo-fill-tag">Fill &rarr;</span>
                        </button>
                        <button type="button" class="demo-role-btn demo-role-btn--admin" onclick="autoFillDemo('admin@acadnexus.test', 'Password123')">
                            <span class="demo-role-info">
                                <span class="demo-role-name">Admin Account</span>
                                <span class="demo-role-email">admin@acadnexus.test</span>
                            </span>
                            <span class="demo-fill-tag">Fill &rarr;</span>
                        </button>
                    </div>
                </div>
            </div>

            <footer class="mobile-footer">
                &copy; <?php echo date('Y'); ?> AcadNexus. University ERP Platform.
            </footer>
        </section>
    </main>

    <script>
        function autoFillDemo(email, password) {
            const inputEmail = document.getElementById('username_email');
            const inputPwd = document.getElementById('password');
            if (inputEmail && inputPwd) {
                inputEmail.value = email;
                inputPwd.value = password;
                inputEmail.focus();
            }
        }

        (function () {
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const eyeOpen = document.getElementById('eyeOpenIcon');
            const eyeClosed = document.getElementById('eyeClosedIcon');
            const loginForm = document.getElementById('loginForm');
            const submitBtn = document.getElementById('submitBtn');

            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = passwordInput.type === 'password';
                    passwordInput.type = isHidden ? 'text' : 'password';
                    toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                    toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                    if (eyeOpen && eyeClosed) {
                        eyeOpen.style.display = isHidden ? 'none' : 'block';
                        eyeClosed.style.display = isHidden ? 'block' : 'none';
                    }
                });
            }

            if (loginForm && submitBtn) {
                loginForm.addEventListener('submit', function () {
                    submitBtn.setAttribute('aria-busy', 'true');
                    submitBtn.disabled = true;
                });
            }

            <?php if (!empty($redirectUrl)): ?>
            setTimeout(function () {
                window.location.href = "<?php echo $redirectUrl; ?>";
            }, 1200);
            <?php endif; ?>
        })();
    </script>
</body>
</html>
