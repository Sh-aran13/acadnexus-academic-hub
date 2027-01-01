<?php
// index.php - AcadNexus University ERP Landing Page
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcadNexus – University Enterprise Resource Planning System</title>
    <meta name="description" content="AcadNexus is a unified university ERP platform that connects students, faculty, and administrators through a seamless academic management experience.">
    <meta name="theme-color" content="#252525">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Kelly+Slab&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* 01. Design Tokens */
        :root {
            --primary: #252525;
            --primary-dark: #171717;
            --primary-light: #363636;

            --accent: #C65D21;
            --accent-hover: #A94713;
            --accent-light: #F28C38;
            --accent-soft: #FFF0E3;

            --bg: #F8F5EF;
            --surface: #FFFFFF;
            --surface-alt: #F1EDE5;

            --text-primary: #242424;
            --text-secondary: #626262;
            --text-muted: #858585;

            --border: #E4DED4;

            --admin-primary: #701C35;
            --admin-dark: #4D1224;
            --admin-cream: #FFF4E3;

            --success: #21865A;
            --error: #DC3545;

            --radius-sm: 8px;
            --radius-md: 14px;
            --radius-lg: 24px;

            --shadow-sm: 0 2px 8px rgba(0,0,0,0.05);
            --shadow-md: 0 8px 24px rgba(0,0,0,0.08);
            --shadow-lg: 0 16px 40px rgba(0,0,0,0.12);

            --font-brand: 'Kelly Slab', Georgia, serif;
            --font-heading: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --font-body: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;

            --transition-fast: 220ms cubic-bezier(0.22, 1, 0.36, 1);
            --transition-base: 300ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* 02. Reset and Base Styles */
        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            -webkit-text-size-adjust: 100%;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text-primary);
            font-family: var(--font-body);
            font-size: 16px;
            line-height: 1.65;
            overflow-x: hidden;
        }

        body.drawer-open {
            overflow: hidden;
        }

        img, svg {
            max-width: 100%;
            display: block;
        }

        img {
            height: auto;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        ul {
            margin: 0;
            padding: 0;
            list-style: none;
        }

        section[id] {
            scroll-margin-top: 90px;
        }

        .container {
            width: min(100% - 32px, 1440px);
            margin-inline: auto;
        }

        /* 03. Typography */
        h1, h2, h3, h4 {
            margin: 0;
            font-family: var(--font-heading);
            color: var(--text-primary);
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        p {
            margin: 0;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        .section-header {
            text-align: center;
            max-width: 680px;
            margin: 0 auto 40px;
        }

        .section-title {
            font-size: clamp(1.75rem, 3.2vw, 2.5rem);
            font-weight: 800;
            margin-bottom: 12px;
            color: var(--primary);
        }

        .section-subtitle {
            font-size: clamp(0.95rem, 1.5vw, 1.125rem);
            color: var(--text-secondary);
            line-height: 1.6;
        }

        /* 04. Shared Components */
        .section {
            padding: 64px 0;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 44px;
            padding: 12px 22px;
            border-radius: var(--radius-sm);
            font-family: var(--font-heading);
            font-size: 0.95rem;
            font-weight: 700;
            border: 1.5px solid transparent;
            cursor: pointer;
            transition: transform var(--transition-fast), background-color var(--transition-fast), border-color var(--transition-fast), box-shadow var(--transition-fast), color var(--transition-fast);
            text-align: center;
        }

        .btn svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            transition: transform var(--transition-fast);
        }

        .btn-primary {
            background: var(--accent);
            color: #FFFFFF;
            box-shadow: 0 6px 18px rgba(198, 93, 33, 0.28);
        }

        .btn-primary:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(198, 93, 33, 0.36);
        }

        .btn-primary:hover svg {
            transform: translateX(3px);
        }

        .btn-outline-light {
            background: transparent;
            color: #FFFFFF;
            border-color: rgba(255, 255, 255, 0.45);
        }

        .btn-outline-light:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: #FFFFFF;
            transform: translateY(-2px);
        }

        .btn-charcoal {
            background: var(--primary);
            color: #FFFFFF;
        }

        .btn-charcoal:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-charcoal:hover svg,
        .btn-admin:hover svg {
            transform: translateX(4px);
        }

        .btn-admin {
            background: var(--admin-primary);
            color: var(--admin-cream);
        }

        .btn-admin:hover {
            background: var(--admin-dark);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(112, 28, 53, 0.28);
        }

        /* 05. Navigation */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: var(--primary);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            transition: box-shadow var(--transition-base), background-color var(--transition-base);
        }

        .site-header.scrolled {
            background: rgba(23, 23, 23, 0.96);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.22);
        }

        .navbar {
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-height: 44px;
            flex-shrink: 0;
        }

        .brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(242, 140, 56, 0.35);
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.05;
        }

        .brand-name {
            font-family: var(--font-brand);
            font-size: 1.35rem;
            color: #FFFFFF;
            letter-spacing: 0.02em;
        }

        .brand-sub {
            font-family: var(--font-body);
            font-size: 0.68rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: var(--accent-light);
        }

        .nav-links {
            display: none;
            align-items: center;
            gap: 28px;
        }

        .nav-link {
            position: relative;
            font-family: var(--font-heading);
            font-size: 0.94rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.84);
            padding: 8px 2px;
            transition: color var(--transition-fast);
        }

        .nav-link::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 2px;
            width: 100%;
            height: 2px;
            background: var(--accent-light);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform var(--transition-fast);
        }

        .nav-link:hover,
        .nav-link.active {
            color: #FFFFFF;
        }

        .nav-link:hover::after,
        .nav-link.active::after {
            transform: scaleX(1);
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-login-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 8px 14px;
            border-radius: var(--radius-sm);
            font-family: var(--font-heading);
            font-size: 0.88rem;
            font-weight: 600;
            color: #FFFFFF;
            border: 1px solid rgba(255, 255, 255, 0.25);
            transition: background-color var(--transition-fast), border-color var(--transition-fast);
        }

        .nav-login-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.5);
        }

        .nav-cta-desktop {
            display: none;
        }

        /* 06. Mobile Navigation (Bottom Bar) */
        .mobile-bottom-nav {
            position: fixed;
            left: 12px;
            right: 12px;
            bottom: max(12px, env(safe-area-inset-bottom));
            z-index: 1050;
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            align-items: center;
            gap: 4px;
            padding: 6px 8px;
            background: rgba(23, 23, 23, 0.94);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 18px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.38);
        }

        .bottom-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            min-height: 48px;
            padding: 6px 4px;
            border-radius: 12px;
            color: rgba(255, 255, 255, 0.72);
            font-family: var(--font-heading);
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.01em;
            transition: color var(--transition-fast), background-color var(--transition-fast), transform var(--transition-fast);
        }

        .bottom-nav-item svg {
            width: 20px;
            height: 20px;
            transition: transform var(--transition-fast);
        }

        .bottom-nav-item:hover,
        .bottom-nav-item.active {
            color: #FFFFFF;
            background: rgba(198, 93, 33, 0.22);
        }

        .bottom-nav-item.active svg {
            color: var(--accent-light);
            transform: translateY(-1px);
        }

        .bottom-nav-item--cta {
            background: var(--accent);
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(198, 93, 33, 0.35);
        }

        .bottom-nav-item--cta:hover,
        .bottom-nav-item--cta.active {
            background: var(--accent-hover);
            color: #FFFFFF;
        }

        /* 07. Hero Section */
        .hero {
            position: relative;
            background: var(--primary);
            color: #FFFFFF;
            padding: 44px 0 56px;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: -120px;
            right: -120px;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(198, 93, 33, 0.28) 0%, rgba(198, 93, 33, 0) 70%);
            pointer-events: none;
        }

        .hero::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.06) 1px, transparent 1px);
            background-size: 28px 28px;
            opacity: 0.45;
            pointer-events: none;
        }

        .hero-grid {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: 1fr;
            gap: 32px;
            align-items: center;
        }

        .hero-content {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 14px;
            border-radius: 999px;
            background: rgba(198, 93, 33, 0.16);
            border: 1px solid rgba(242, 140, 56, 0.45);
            color: var(--accent-light);
            font-family: var(--font-heading);
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .hero-title {
            font-size: clamp(2rem, 5vw, 3.35rem);
            font-weight: 800;
            color: #FFFFFF;
            line-height: 1.12;
            margin-bottom: 16px;
        }

        .hero-title .highlight {
            color: var(--accent-light);
        }

        .hero-desc {
            font-size: clamp(0.96rem, 1.5vw, 1.125rem);
            color: rgba(255, 255, 255, 0.82);
            max-width: 560px;
            margin-bottom: 26px;
            line-height: 1.65;
        }

        .hero-actions {
            display: flex;
            flex-direction: column;
            width: 100%;
            gap: 12px;
        }

        .hero-actions .btn {
            width: 100%;
        }

        .hero-visual {
            width: 100%;
        }

        .hero-card-frame {
            position: relative;
            border-radius: var(--radius-lg);
            overflow: hidden;
            background: var(--primary-dark);
            border: 1.5px solid rgba(242, 140, 56, 0.35);
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.38);
        }

        .hero-card-frame::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(23, 23, 23, 0.05) 0%, rgba(23, 23, 23, 0.35) 100%);
            pointer-events: none;
        }

        .hero-campus-svg {
            width: 100%;
            height: auto;
            aspect-ratio: 16 / 11;
        }

        /* 08. Portal Cards */
        .portals-section {
            background: var(--bg);
        }

        .portals-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            align-items: stretch;
        }

        .portal-card {
            display: flex;
            flex-direction: column;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 28px 22px;
            box-shadow: var(--shadow-sm);
            transition: transform var(--transition-base), box-shadow var(--transition-base), border-color var(--transition-base);
        }

        .portal-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: rgba(198, 93, 33, 0.4);
        }

        .portal-icon-box {
            width: 58px;
            height: 58px;
            border-radius: var(--radius-md);
            background: var(--accent-soft);
            color: var(--accent);
            display: grid;
            place-items: center;
            margin-bottom: 20px;
        }

        .portal-icon-box svg {
            width: 28px;
            height: 28px;
        }

        .portal-title {
            font-size: 1.35rem;
            font-weight: 800;
            margin-bottom: 10px;
            color: var(--primary);
        }

        .portal-desc {
            font-size: 0.95rem;
            color: var(--text-secondary);
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .portal-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 26px;
            flex-grow: 1;
        }

        .portal-list li {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.92rem;
            font-weight: 500;
            color: var(--text-primary);
        }

        .portal-list li svg {
            width: 17px;
            height: 17px;
            color: var(--accent);
            flex-shrink: 0;
        }

        .portal-card .btn {
            width: 100%;
            margin-top: auto;
        }

        /* Admin Portal Burgundy + Cream Theme */
        .portal-card--admin {
            background: var(--admin-cream);
            border-color: rgba(112, 28, 53, 0.22);
        }

        .portal-card--admin:hover {
            border-color: var(--admin-primary);
            box-shadow: 0 18px 40px rgba(112, 28, 53, 0.16);
        }

        .portal-card--admin .portal-icon-box {
            background: rgba(112, 28, 53, 0.12);
            color: var(--admin-primary);
        }

        .portal-card--admin .portal-title {
            color: var(--admin-dark);
        }

        .portal-card--admin .portal-list li svg {
            color: var(--admin-primary);
        }

        /* 09. Features Section */
        .features-section {
            background: var(--surface-alt);
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }

        .features-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .feature-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 22px 20px;
            box-shadow: var(--shadow-sm);
            transition: transform var(--transition-fast), box-shadow var(--transition-fast), border-color var(--transition-fast);
        }

        .feature-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
            border-color: rgba(198, 93, 33, 0.35);
        }

        .feature-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: var(--accent-soft);
            color: var(--accent);
            display: grid;
            place-items: center;
            margin-bottom: 14px;
        }

        .feature-icon svg {
            width: 22px;
            height: 22px;
        }

        .feature-title {
            font-size: 1.05rem;
            font-weight: 700;
            margin-bottom: 6px;
            color: var(--primary);
        }

        .feature-desc {
            font-size: 0.9rem;
            color: var(--text-secondary);
            line-height: 1.55;
        }

        /* 10. About Section */
        .about-section {
            background: var(--bg);
        }

        .about-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 32px;
            align-items: center;
        }

        .about-visual {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 20px;
            box-shadow: var(--shadow-md);
        }

        .about-content .section-title {
            text-align: left;
            margin-bottom: 14px;
        }

        .about-text {
            font-size: 1rem;
            color: var(--text-secondary);
            margin-bottom: 22px;
            line-height: 1.7;
        }

        .about-highlights {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .about-highlights li {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
            font-size: 0.96rem;
            color: var(--primary);
        }

        .about-highlights li span.dot {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: var(--accent-soft);
            color: var(--accent);
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .about-highlights li svg {
            width: 15px;
            height: 15px;
        }

        /* 11. CTA Section */
        .cta-section {
            padding: 32px 0 64px;
        }

        .cta-box {
            position: relative;
            background: var(--primary);
            color: #FFFFFF;
            border-radius: var(--radius-lg);
            padding: 40px 24px;
            text-align: center;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
        }

        .cta-box::before {
            content: '';
            position: absolute;
            top: -90px;
            left: -90px;
            width: 280px;
            height: 280px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(198, 93, 33, 0.3) 0%, transparent 70%);
            pointer-events: none;
        }

        .cta-box::after {
            content: '';
            position: absolute;
            bottom: -100px;
            right: -60px;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(242, 140, 56, 0.22) 0%, transparent 70%);
            pointer-events: none;
        }

        .cta-inner {
            position: relative;
            z-index: 1;
            max-width: 640px;
            margin: 0 auto;
        }

        .cta-title {
            font-size: clamp(1.65rem, 3.2vw, 2.35rem);
            font-weight: 800;
            color: #FFFFFF;
            margin-bottom: 12px;
        }

        .cta-desc {
            font-size: clamp(0.95rem, 1.5vw, 1.08rem);
            color: rgba(255, 255, 255, 0.82);
            margin-bottom: 26px;
        }

        .cta-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
            width: 100%;
        }

        .cta-actions .btn {
            width: 100%;
        }

        /* 12. Footer */
        .site-footer {
            background: var(--primary-dark);
            color: rgba(255, 255, 255, 0.8);
            padding: 52px 0 calc(96px + env(safe-area-inset-bottom));
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 32px;
            margin-bottom: 36px;
        }

        .footer-brand {
            text-align: center;
        }

        .footer-brand .brand {
            justify-content: center;
            margin-bottom: 12px;
        }

        .footer-desc {
            font-size: 0.92rem;
            color: rgba(255, 255, 255, 0.68);
            max-width: 340px;
            margin: 0 auto;
            line-height: 1.6;
        }

        .footer-col h4 {
            font-size: 0.95rem;
            font-weight: 700;
            color: #FFFFFF;
            margin-bottom: 14px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .footer-links {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .footer-links a {
            display: inline-flex;
            align-items: center;
            min-height: 36px;
            font-size: 0.92rem;
            color: rgba(255, 255, 255, 0.72);
            transition: color var(--transition-fast);
        }

        .footer-links a:hover {
            color: var(--accent-light);
        }

        .footer-info {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
            line-height: 1.65;
        }

        .footer-bottom {
            padding-top: 22px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            text-align: center;
            font-size: 0.86rem;
            color: rgba(255, 255, 255, 0.6);
        }

        /* 13. Animations */
        .reveal {
            opacity: 1;
            transform: translateY(0);
            transition: opacity 320ms ease, transform 320ms ease;
        }

        .js-ready .reveal.is-pending {
            opacity: 0;
            transform: translateY(16px);
        }

        .js-ready .reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* 14. Responsive Breakpoints */
        @media (min-width: 480px) {
            .features-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .hero-actions,
            .cta-actions {
                flex-direction: row;
                width: auto;
                justify-content: flex-start;
            }

            .cta-actions {
                justify-content: center;
            }

            .hero-actions .btn,
            .cta-actions .btn {
                width: auto;
            }
        }

        @media (min-width: 768px) {
            .section {
                padding: 80px 0;
            }

            .portals-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 24px;
            }

            .about-grid {
                grid-template-columns: 1fr 1fr;
                gap: 48px;
            }

            .footer-grid {
                grid-template-columns: 1.4fr 1fr 1fr 1.2fr;
                text-align: left;
            }

            .footer-brand {
                text-align: left;
            }

            .footer-brand .brand {
                justify-content: flex-start;
            }

            .footer-desc {
                margin: 0;
            }

            .footer-bottom {
                flex-direction: row;
                justify-content: space-between;
                text-align: left;
            }
        }

        @media (min-width: 1024px) {
            .navbar {
                height: 76px;
            }

            .nav-links {
                display: flex;
            }

            .nav-cta-desktop {
                display: inline-flex;
            }

            .mobile-bottom-nav {
                display: none;
            }

            .site-footer {
                padding-bottom: 28px;
            }

            .hero {
                padding: 72px 0 84px;
            }

            .hero-grid {
                grid-template-columns: 55% 45%;
                gap: 40px;
            }

            .portals-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .features-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 20px;
            }

            .cta-box {
                padding: 56px 40px;
            }
        }

        @media (min-width: 1440px) {
            .hero {
                padding: 88px 0 96px;
            }
        }

        /* 15. Accessibility */
        .skip-link {
            position: absolute;
            top: -100px;
            left: 16px;
            background: var(--accent);
            color: #FFFFFF;
            padding: 10px 16px;
            border-radius: var(--radius-sm);
            font-weight: 700;
            z-index: 2000;
            transition: top var(--transition-fast);
        }

        .skip-link:focus {
            top: 16px;
        }

        :focus-visible {
            outline: 3px solid var(--accent-light);
            outline-offset: 3px;
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
</head>
<body>
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <!-- 1. Premium Navigation Bar -->
    <header class="site-header" id="siteHeader">
        <div class="container navbar">
            <a href="#home" class="brand" aria-label="AcadNexus University ERP Home">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#F28C38" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <span class="brand-name">AcadNexus</span>
                    <span class="brand-sub">University ERP</span>
                </span>
            </a>

            <nav aria-label="Primary Navigation">
                <ul class="nav-links" id="desktopNav">
                    <li><a href="#home" class="nav-link active">Home</a></li>
                    <li><a href="#about" class="nav-link">About</a></li>
                    <li><a href="#features" class="nav-link">Features</a></li>
                    <li><a href="#portals" class="nav-link">Portals</a></li>
                </ul>
            </nav>

            <div class="nav-actions">
                <a href="login.php" class="nav-login-btn">Login</a>
                <a href="login.php" class="btn btn-primary nav-cta-desktop">Get Started</a>
            </div>
        </div>
    </header>

    <main id="main-content">
        <!-- 2. Hero Section -->
        <section class="hero" id="home">
            <div class="container hero-grid">
                <div class="hero-content">
                    <span class="hero-badge">UNIVERSITY MANAGEMENT PLATFORM</span>
                    <h1 class="hero-title">
                        One Campus.<br>
                        One <span class="highlight">Connected Platform.</span>
                    </h1>
                    <p class="hero-desc">
                        AcadNexus is a unified university ERP platform that connects students, faculty, and administrators through a seamless academic management experience.
                    </p>
                    <div class="hero-actions">
                        <a href="login.php" class="btn btn-primary">
                            Get Started
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/>
                                <polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </a>
                        <a href="#portals" class="btn btn-outline-light">Explore Portals</a>
                    </div>
                </div>

                <div class="hero-visual">
                    <div class="hero-card-frame">
                        <svg class="hero-campus-svg" viewBox="0 0 640 440" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="AcadNexus University Campus Architecture Illustration">
                            <defs>
                                <linearGradient id="skyGrad" x1="0" y1="0" x2="640" y2="440" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#1E1E1E"/>
                                    <stop offset="100%" stop-color="#121212"/>
                                </linearGradient>
                                <linearGradient id="accentGlow" x1="320" y1="40" x2="320" y2="340" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#F28C38" stop-opacity="0.32"/>
                                    <stop offset="100%" stop-color="#C65D21" stop-opacity="0"/>
                                </linearGradient>
                            </defs>
                            <rect width="640" height="440" fill="url(#skyGrad)"/>
                            <circle cx="480" cy="110" r="140" fill="url(#accentGlow)"/>
                            <!-- Campus Ground -->
                            <rect x="0" y="340" width="640" height="100" fill="#171717"/>
                            <line x1="0" y1="340" x2="640" y2="340" stroke="#C65D21" stroke-opacity="0.5" stroke-width="2"/>
                            <!-- Left Wing -->
                            <rect x="70" y="190" width="130" height="150" rx="6" fill="#2A2A2A" stroke="#3E3E3E" stroke-width="2"/>
                            <rect x="92" y="214" width="24" height="32" rx="3" fill="#3B3B3B"/>
                            <rect x="130" y="214" width="24" height="32" rx="3" fill="#3B3B3B"/>
                            <rect x="92" y="262" width="24" height="32" rx="3" fill="#C65D21" fill-opacity="0.65"/>
                            <rect x="130" y="262" width="24" height="32" rx="3" fill="#3B3B3B"/>
                            <!-- Right Wing -->
                            <rect x="440" y="190" width="130" height="150" rx="6" fill="#2A2A2A" stroke="#3E3E3E" stroke-width="2"/>
                            <rect x="464" y="214" width="24" height="32" rx="3" fill="#3B3B3B"/>
                            <rect x="502" y="214" width="24" height="32" rx="3" fill="#C65D21" fill-opacity="0.65"/>
                            <rect x="464" y="262" width="24" height="32" rx="3" fill="#3B3B3B"/>
                            <rect x="502" y="262" width="24" height="32" rx="3" fill="#3B3B3B"/>
                            <!-- Central Academic Hall -->
                            <rect x="190" y="120" width="260" height="220" rx="8" fill="#323232" stroke="#F28C38" stroke-opacity="0.45" stroke-width="2"/>
                            <polygon points="178,120 320,62 462,120" fill="#252525" stroke="#F28C38" stroke-width="2"/>
                            <circle cx="320" cy="96" r="10" fill="#F28C38"/>
                            <!-- Pillars -->
                            <rect x="220" y="156" width="18" height="184" rx="3" fill="#424242"/>
                            <rect x="268" y="156" width="18" height="184" rx="3" fill="#424242"/>
                            <rect x="354" y="156" width="18" height="184" rx="3" fill="#424242"/>
                            <rect x="402" y="156" width="18" height="184" rx="3" fill="#424242"/>
                            <!-- Main Entrance -->
                            <rect x="296" y="246" width="48" height="94" rx="4" fill="#171717" stroke="#C65D21" stroke-width="2"/>
                            <rect x="296" y="166" width="48" height="52" rx="4" fill="#F28C38" fill-opacity="0.22" stroke="#F28C38" stroke-width="1.5"/>
                            <!-- Connected Nodes -->
                            <circle cx="135" cy="140" r="6" fill="#F28C38"/>
                            <circle cx="505" cy="140" r="6" fill="#F28C38"/>
                            <path d="M135 140 Q220 90 320 96 Q420 90 505 140" stroke="#F28C38" stroke-opacity="0.4" stroke-dasharray="6 6" stroke-width="2"/>
                        </svg>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. Portal Selection Section -->
        <section class="section portals-section" id="portals">
            <div class="container">
                <div class="section-header reveal">
                    <h2 class="section-title">Choose Your Portal</h2>
                    <p class="section-subtitle">Access your dedicated AcadNexus workspace based on your university role.</p>
                </div>

                <div class="portals-grid">
                    <!-- Student Portal -->
                    <article class="portal-card reveal">
                        <div class="portal-icon-box" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                                <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                            </svg>
                        </div>
                        <h3 class="portal-title">Student Portal</h3>
                        <p class="portal-desc">Access courses, assignments, attendance, results, projects and academic resources from one workspace.</p>
                        <ul class="portal-list">
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Academic Dashboard
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Courses &amp; Materials
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Attendance &amp; Results
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Assignments
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Project Management
                            </li>
                        </ul>
                        <a href="login.php" class="btn btn-charcoal">
                            Access Student Portal
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/>
                                <polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </a>
                    </article>

                    <!-- Faculty Portal -->
                    <article class="portal-card reveal">
                        <div class="portal-icon-box" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="3" width="20" height="14" rx="2"/>
                                <line x1="8" y1="21" x2="16" y2="21"/>
                                <line x1="12" y1="17" x2="12" y2="21"/>
                            </svg>
                        </div>
                        <h3 class="portal-title">Faculty Portal</h3>
                        <p class="portal-desc">Manage courses, students, assignments, academic evaluations and project supervision.</p>
                        <ul class="portal-list">
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Faculty Dashboard
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Course Management
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Attendance Management
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Assignment Management
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Student Evaluation
                            </li>
                        </ul>
                        <a href="login.php" class="btn btn-charcoal">
                            Access Faculty Portal
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/>
                                <polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </a>
                    </article>

                    <!-- Admin Portal (Burgundy + Cream) -->
                    <article class="portal-card portal-card--admin reveal">
                        <div class="portal-icon-box" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                <circle cx="12" cy="11" r="2.5"/>
                            </svg>
                        </div>
                        <h3 class="portal-title">Admin Portal</h3>
                        <p class="portal-desc">Manage university operations, academic records, users and institutional activities.</p>
                        <ul class="portal-list">
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Admin Dashboard
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                User Management
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Academic Management
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Reports &amp; Analytics
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                System Administration
                            </li>
                        </ul>
                        <a href="login.php" class="btn btn-admin">
                            Access Admin Portal
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/>
                                <polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </a>
                    </article>
                </div>
            </div>
        </section>

        <!-- 4. Platform Features Section -->
        <section class="section features-section" id="features">
            <div class="container">
                <div class="section-header reveal">
                    <h2 class="section-title">Everything Your University Needs</h2>
                    <p class="section-subtitle">A centralized platform designed to simplify academic and administrative workflows.</p>
                </div>

                <div class="features-grid">
                    <article class="feature-card reveal">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                        </div>
                        <h3 class="feature-title">Course Management</h3>
                        <p class="feature-desc">Organize courses, syllabi, and academic materials across departments.</p>
                    </article>

                    <article class="feature-card reveal">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="M9 16l2 2 4-4"/></svg>
                        </div>
                        <h3 class="feature-title">Attendance Tracking</h3>
                        <p class="feature-desc">Record and monitor student attendance accurately per course session.</p>
                    </article>

                    <article class="feature-card reveal">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        </div>
                        <h3 class="feature-title">Assignment Management</h3>
                        <p class="feature-desc">Publish assignments, collect student submissions, and manage deadlines.</p>
                    </article>

                    <article class="feature-card reveal">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                        </div>
                        <h3 class="feature-title">Project Supervision</h3>
                        <p class="feature-desc">Coordinate academic projects, milestones, and faculty mentorship.</p>
                    </article>

                    <article class="feature-card reveal">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>
                        </div>
                        <h3 class="feature-title">Academic Results</h3>
                        <p class="feature-desc">Evaluate student performance and publish verified semester results.</p>
                    </article>

                    <article class="feature-card reveal">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        </div>
                        <h3 class="feature-title">Notifications</h3>
                        <p class="feature-desc">Deliver timely academic updates, circulars, and deadline alerts.</p>
                    </article>

                    <article class="feature-card reveal">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <h3 class="feature-title">Faculty Coordination</h3>
                        <p class="feature-desc">Align teaching schedules, course allocations, and student advising.</p>
                    </article>

                    <article class="feature-card reveal">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        </div>
                        <h3 class="feature-title">Reports &amp; Analytics</h3>
                        <p class="feature-desc">Generate structured institutional reports for academic oversight.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- 5. About AcadNexus Section -->
        <section class="section about-section" id="about">
            <div class="container about-grid">
                <div class="about-visual reveal">
                    <svg viewBox="0 0 520 360" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Connected University Systems Diagram">
                        <rect width="520" height="360" rx="16" fill="#F8F5EF"/>
                        <circle cx="260" cy="180" r="54" fill="#252525" stroke="#C65D21" stroke-width="3"/>
                        <text x="260" y="176" text-anchor="middle" fill="#FFFFFF" font-family="Plus Jakarta Sans, sans-serif" font-size="14" font-weight="700">AcadNexus</text>
                        <text x="260" y="195" text-anchor="middle" fill="#F28C38" font-family="Inter, sans-serif" font-size="10" font-weight="600">CORE ERP</text>

                        <!-- Connecting Lines -->
                        <line x1="210" y1="150" x2="110" y2="90" stroke="#C65D21" stroke-width="2" stroke-dasharray="5 5"/>
                        <line x1="310" y1="150" x2="410" y2="90" stroke="#C65D21" stroke-width="2" stroke-dasharray="5 5"/>
                        <line x1="210" y1="210" x2="110" y2="270" stroke="#701C35" stroke-width="2" stroke-dasharray="5 5"/>
                        <line x1="310" y1="210" x2="410" y2="270" stroke="#C65D21" stroke-width="2" stroke-dasharray="5 5"/>

                        <!-- Node 1: Students -->
                        <rect x="34" y="54" width="144" height="58" rx="12" fill="#FFFFFF" stroke="#E4DED4" stroke-width="1.5"/>
                        <text x="106" y="88" text-anchor="middle" fill="#242424" font-family="Plus Jakarta Sans, sans-serif" font-size="13" font-weight="700">Student Portal</text>

                        <!-- Node 2: Faculty -->
                        <rect x="342" y="54" width="144" height="58" rx="12" fill="#FFFFFF" stroke="#E4DED4" stroke-width="1.5"/>
                        <text x="414" y="88" text-anchor="middle" fill="#242424" font-family="Plus Jakarta Sans, sans-serif" font-size="13" font-weight="700">Faculty Portal</text>

                        <!-- Node 3: Admin -->
                        <rect x="34" y="248" width="144" height="58" rx="12" fill="#FFF4E3" stroke="#701C35" stroke-opacity="0.35" stroke-width="1.5"/>
                        <text x="106" y="282" text-anchor="middle" fill="#4D1224" font-family="Plus Jakarta Sans, sans-serif" font-size="13" font-weight="700">Admin Portal</text>

                        <!-- Node 4: Records -->
                        <rect x="342" y="248" width="144" height="58" rx="12" fill="#FFFFFF" stroke="#E4DED4" stroke-width="1.5"/>
                        <text x="414" y="282" text-anchor="middle" fill="#242424" font-family="Plus Jakarta Sans, sans-serif" font-size="13" font-weight="700">Academic Records</text>
                    </svg>
                </div>

                <div class="about-content reveal">
                    <h2 class="section-title">About AcadNexus</h2>
                    <p class="about-text">
                        AcadNexus is a centralized university ERP system designed to connect students, faculty and administrators within a secure and organized digital environment.
                    </p>
                    <ul class="about-highlights">
                        <li>
                            <span class="dot" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            Centralized academic management
                        </li>
                        <li>
                            <span class="dot" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            Role-based access
                        </li>
                        <li>
                            <span class="dot" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            Organized academic information
                        </li>
                        <li>
                            <span class="dot" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            Streamlined communication
                        </li>
                        <li>
                            <span class="dot" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            Secure university workflows
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- 6. Call-to-Action Section -->
        <section class="cta-section">
            <div class="container">
                <div class="cta-box reveal">
                    <div class="cta-inner">
                        <h2 class="cta-title">Ready to Access AcadNexus?</h2>
                        <p class="cta-desc">Choose your university portal and experience a connected academic ecosystem.</p>
                        <div class="cta-actions">
                            <a href="login.php" class="btn btn-primary">
                                Get Started
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="5" y1="12" x2="19" y2="12"/>
                                    <polyline points="12 5 19 12 12 19"/>
                                </svg>
                            </a>
                            <a href="#portals" class="btn btn-outline-light">Explore Portals</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- 7. Professional Footer -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="#home" class="brand" aria-label="AcadNexus Home">
                        <span class="brand-icon" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#F28C38" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                                <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                            </svg>
                        </span>
                        <span class="brand-text">
                            <span class="brand-name">AcadNexus</span>
                            <span class="brand-sub">University ERP</span>
                        </span>
                    </a>
                    <p class="footer-desc">
                        Unified University Enterprise Resource Planning System connecting students, faculty, and administration.
                    </p>
                </div>

                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="#home">Home</a></li>
                        <li><a href="#about">About</a></li>
                        <li><a href="#features">Features</a></li>
                        <li><a href="#portals">Portals</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Portals</h4>
                    <ul class="footer-links">
                        <li><a href="login.php">Student Portal</a></li>
                        <li><a href="login.php">Faculty Portal</a></li>
                        <li><a href="login.php">Admin Portal</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Platform</h4>
                    <p class="footer-info">
                        Role-based academic governance, coursework management, and institutional administration in one unified system.
                    </p>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; <?php echo date('Y'); ?> AcadNexus. All rights reserved.</span>
                <span>University Enterprise Resource Planning System</span>
            </div>
        </div>
    </footer>

    <!-- Mobile Bottom Navigation -->
    <nav class="mobile-bottom-nav" aria-label="Mobile Bottom Navigation">
        <a href="#home" class="bottom-nav-item active" data-section="home">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            <span>Home</span>
        </a>
        <a href="#portals" class="bottom-nav-item" data-section="portals">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="14" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/>
            </svg>
            <span>Portals</span>
        </a>
        <a href="#features" class="bottom-nav-item" data-section="features">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="12 2 2 7 12 12 22 7 12 2"/>
                <polyline points="2 17 12 22 22 17"/>
                <polyline points="2 12 12 17 22 12"/>
            </svg>
            <span>Features</span>
        </a>
        <a href="#about" class="bottom-nav-item" data-section="about">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="16" x2="12" y2="12"/>
                <line x1="12" y1="8" x2="12.01" y2="8"/>
            </svg>
            <span>About</span>
        </a>
        <a href="login.php" class="bottom-nav-item bottom-nav-item--cta">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                <polyline points="10 17 15 12 10 7"/>
                <line x1="15" y1="12" x2="3" y2="12"/>
            </svg>
            <span>Login</span>
        </a>
    </nav>

    <script>
        (function () {
            document.documentElement.classList.add('js-ready');

            const header = document.getElementById('siteHeader');
            const desktopLinks = document.querySelectorAll('.nav-link');
            const bottomNavLinks = document.querySelectorAll('.bottom-nav-item[data-section]');
            const sections = document.querySelectorAll('section[id]');

            function updateActiveNav() {
                const scrollPos = window.scrollY + 120;
                if (header) {
                    header.classList.toggle('scrolled', window.scrollY > 12);
                }

                sections.forEach((section) => {
                    const top = section.offsetTop;
                    const height = section.offsetHeight;
                    const id = section.getAttribute('id');
                    if (scrollPos >= top && scrollPos < top + height) {
                        desktopLinks.forEach((link) => {
                            link.classList.toggle('active', link.getAttribute('href') === '#' + id);
                        });
                        bottomNavLinks.forEach((link) => {
                            link.classList.toggle('active', link.getAttribute('data-section') === id);
                        });
                    }
                });
            }

            window.addEventListener('scroll', updateActiveNav, { passive: true });
            updateActiveNav();

            const revealItems = document.querySelectorAll('.reveal');
            if ('IntersectionObserver' in window) {
                revealItems.forEach((el) => el.classList.add('is-pending'));
                const observer = new IntersectionObserver((entries, obs) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.remove('is-pending');
                            entry.target.classList.add('is-visible');
                            obs.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.05 });

                revealItems.forEach((el) => observer.observe(el));
            }
        })();
    </script>
</body>
</html>
