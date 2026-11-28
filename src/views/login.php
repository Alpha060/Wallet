<?php
// src/views/login.php - Modern 2D Layered Login Screen
require_once dirname(__DIR__) . '/helpers.php';
initSession();

// Redirect if already authenticated
$user = getAuthenticatedUser();
if ($user) {
    if ($user['isAdmin']) {
        header('Location: /admin');
    } else {
        header('Location: /dashboard');
    }
    exit;
}

$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <script>
        (function () {
            try {
                var stored = localStorage.getItem('theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var isDark = stored === 'dark' || (stored !== 'light' && prefersDark);
                document.documentElement.classList.toggle('dark', isDark);
                var meta = document.querySelector('meta[name="color-scheme"]');
                if (meta) meta.content = stored === 'light' || stored === 'dark' ? stored : 'light dark';
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="/app.css?v=8">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0a0a0c">
    <link rel="apple-touch-icon" href="/images/aeropay-logo.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>Login - AeroPay</title>
    <style>
        /* Modern 2D Architectural Canvas & Layered Surface System */
        .auth-2d-page {
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: 24px 16px;
            position: relative;
            background-color: var(--background);
            background-image: radial-gradient(color-mix(in srgb, var(--foreground) 10%, transparent) 1px, transparent 1px);
            background-size: 22px 22px;
        }

        .auth-theme-float {
            position: fixed;
            top: max(16px, env(safe-area-inset-top, 16px));
            right: max(16px, env(safe-area-inset-right, 16px));
            z-index: 20;
            width: 40px;
            height: 40px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05), 0 2px 0 var(--border);
            transition: transform 0.16s ease, border-color 0.2s ease, color 0.2s ease;
        }

        .auth-theme-float:hover {
            border-color: var(--primary);
            color: var(--foreground);
        }

        .auth-theme-float:active {
            transform: translateY(1px);
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        /* Layer 1: Outer 2D Frame */
        .auth-2d-shell {
            width: 100%;
            max-width: 420px;
            padding: 6px;
            border-radius: 26px;
            background: color-mix(in srgb, var(--secondary) 82%, transparent);
            border: 1px solid var(--border);
            box-shadow:
                0 1px 2px rgba(0, 0, 0, 0.04),
                0 12px 32px -14px rgba(0, 0, 0, 0.14);
        }

        .dark .auth-2d-shell {
            background: #101013;
            box-shadow:
                0 1px 2px rgba(0, 0, 0, 0.4),
                0 20px 44px -16px rgba(0, 0, 0, 0.65);
        }

        /* Layer 2: Primary 2D Card Surface */
        .auth-2d-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: clip;
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.7),
                0 2px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .dark .auth-2d-card {
            background: #16161a;
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.06),
                0 2px 8px -1px rgba(0, 0, 0, 0.35);
        }

        .auth-2d-body {
            padding: 28px 30px 26px 30px;
        }

        /* Centered Balanced Brand Header */
        .auth-2d-brand {
            text-align: center;
            margin-bottom: 16px;
        }

        .auth-2d-logo-tile {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            background: #0d0e12;
            border: 1px solid rgba(245, 158, 11, 0.35);
            overflow: clip;
            margin: 0 auto 10px auto;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 0 rgba(0, 0, 0, 0.16), 0 8px 18px -6px rgba(245, 158, 11, 0.35);
        }

        .auth-2d-logo-tile img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .auth-2d-brand-name {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--foreground);
            margin: 0;
            line-height: 1.15;
        }

        .auth-2d-brand-tag {
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--muted);
            margin-top: 3px;
        }

        .auth-2d-heading {
            text-align: center;
            font-size: 1.2rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: var(--foreground);
            margin: 0 0 18px 0;
        }

        /* Layer 3: Spacious 2D Inputs */
        .auth-field {
            margin-bottom: 20px;
        }

        .auth-field-label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--muted);
            margin-bottom: 8px;
            margin-left: 4px;
        }

        .auth-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .auth-input-icon {
            position: absolute;
            left: 16px;
            color: var(--muted);
            pointer-events: none;
            display: inline-flex;
            transition: color 0.2s ease;
        }

        .auth-2d-input {
            width: 100%;
            height: 52px;
            padding: 0 16px 0 44px;
            border-radius: 14px;
            border: 1.5px solid var(--border);
            background: var(--background);
            color: var(--foreground);
            font-size: 0.95rem;
            font-weight: 500;
            outline: none;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }

        .dark .auth-2d-input {
            background: #0d0e12;
        }

        .auth-2d-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-glow), 0 1px 2px rgba(0, 0, 0, 0.04);
        }

        .auth-input-wrap:focus-within .auth-input-icon {
            color: var(--primary);
        }

        .auth-2d-input--password {
            padding-right: 48px;
        }

        .auth-remember-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 4px 0 24px 0;
            font-size: 0.85rem;
        }

        .auth-remember-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            color: var(--muted);
            font-weight: 500;
        }

        .auth-forgot-link {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }

        .auth-forgot-link:hover {
            text-decoration: underline;
        }

        /* Tactile 2D Primary Button */
        .auth-2d-submit {
            width: 100%;
            height: 50px;
            border-radius: 14px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            background: var(--primary);
            color: var(--primary-text);
            font-size: 0.94rem;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.28),
                0 2px 0 var(--primary-hover),
                0 8px 18px -6px var(--primary-glow);
            transition: transform 0.12s ease, box-shadow 0.15s ease, background-color 0.2s ease;
        }

        .auth-2d-submit:hover {
            background: var(--primary-hover);
        }

        .auth-2d-submit:hover .auth-submit-arrow {
            transform: translateX(3px);
        }

        .auth-2d-submit:active:not(:disabled) {
            transform: translateY(2px);
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.2),
                0 0 0 var(--primary-hover),
                0 4px 10px -4px var(--primary-glow);
        }

        .auth-2d-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .auth-submit-arrow {
            transition: transform 0.2s ease;
        }

        /* Layer 4: Recessed Footer Strip */
        .auth-2d-footer {
            padding: 15px 26px;
            background: var(--secondary);
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 0.83rem;
            color: var(--muted);
        }

        .dark .auth-2d-footer {
            background: #121216;
        }

        .auth-2d-footer a {
            color: var(--primary);
            font-weight: 700;
            text-decoration: none;
        }

        .auth-2d-footer a:hover {
            text-decoration: underline;
        }

        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px var(--background) inset !important;
            -webkit-text-fill-color: var(--foreground) !important;
            transition: background-color 5000s ease-in-out 0s;
        }
    </style>
</head>
<body class="auth-2d-page">
    <button type="button" class="auth-theme-float" id="login-theme-toggle" aria-label="Toggle theme"></button>

    <main class="auth-2d-shell">
        <section class="auth-2d-card" aria-labelledby="login-heading">
            <div class="auth-2d-body">
                <div class="auth-2d-brand">
                    <div class="auth-2d-logo-tile">
                        <img src="/images/aeropay-logo.png" alt="AeroPay Logo">
                    </div>
                    <h2 class="auth-2d-brand-name">Aero<span style="color: var(--primary);">Pay</span></h2>
                    <div class="auth-2d-brand-tag">Your money, at the speed of air</div>
                </div>

                <h1 class="auth-2d-heading" id="login-heading">Welcome Back</h1>

                <form id="login-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken); ?>">

                    <div class="auth-field">
                        <label class="auth-field-label" for="email">Email Address</label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                            </span>
                            <input class="auth-2d-input" type="email" id="email" name="email" autocomplete="email" required placeholder="name@example.com">
                        </div>
                    </div>

                    <div class="auth-field">
                        <label class="auth-field-label" for="password">Password</label>
                        <div class="auth-input-wrap password-container">
                            <span class="auth-input-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <input class="auth-2d-input auth-2d-input--password" type="password" id="password" name="password" autocomplete="current-password" required placeholder="••••••••">
                            <button type="button" class="password-toggle" aria-label="Toggle password visibility">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="auth-remember-row">
                        <label class="auth-remember-label">
                            <input type="checkbox" name="remember" checked style="accent-color: var(--primary); width: 15px; height: 15px;">
                            Keep me logged in
                        </label>
                        <a href="/forgot-password" class="auth-forgot-link">Forgot Password?</a>
                    </div>

                    <button type="submit" class="auth-2d-submit" id="login-submit-btn">
                        <span>Sign In</span>
                        <svg class="auth-submit-arrow" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </button>
                </form>
            </div>

            <footer class="auth-2d-footer">
                <span>Don't have an account?</span>
                <a href="/register">Create account</a>
            </footer>
        </section>
    </main>

    <script src="/app.js?v=3"></script>
    <script>
        // Theme toggle synced with app preference
        (function () {
            const btn = document.getElementById('login-theme-toggle');
            const meta = document.querySelector('meta[name="color-scheme"]');
            const sysDark = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
            const moonSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>';
            const sunSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>';

            function sync() {
                const isDark = document.documentElement.classList.contains('dark');
                btn.innerHTML = isDark ? sunSvg : moonSvg;
            }

            btn.addEventListener('click', () => {
                const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
                const sys = sysDark ? sysDark.matches : false;
                if ((next === 'dark') === sys) {
                    localStorage.removeItem('theme');
                    if (meta) meta.content = 'light dark';
                } else {
                    localStorage.setItem('theme', next);
                    if (meta) meta.content = next;
                }
                document.documentElement.classList.toggle('dark', next === 'dark');
                sync();
            });

            sync();
        })();

        // AJAX Form Submission
        const form = document.getElementById('login-form');
        const submitBtn = document.getElementById('login-submit-btn');
        const defaultBtnHtml = submitBtn.innerHTML;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="animation: spin 1s linear infinite;" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg><span>Signing in...</span>';

            const formData = new FormData(form);
            const payload = Object.fromEntries(formData.entries());

            try {
                const data = await apiRequest('/api/auth/login', {
                    method: 'POST',
                    body: payload
                });

                Toast.show('Login successful! Redirecting...');
                try { sessionStorage.removeItem('kyc_reminder_dismissed'); } catch (e) {}
                setTimeout(() => {
                    if (data.user.isAdmin) {
                        window.location.href = '/admin-dashboard';
                    } else {
                        window.location.href = '/user-dashboard';
                    }
                }, 900);
            } catch (err) {
                Toast.show(err.message, 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = defaultBtnHtml;
            }
        });
    </script>
</body>
</html>
