<?php
// src/views/forgot-password.php - Modern 2D Layered Forgot Password View
require_once dirname(__DIR__) . '/helpers.php';
initSession();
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
    <title>Reset Password - AeroPay</title>
    <style>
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
    <button type="button" class="auth-theme-float" id="auth-theme-toggle" aria-label="Toggle theme"></button>

    <main class="auth-2d-shell">
        <section class="auth-2d-card" aria-labelledby="forgot-heading">
            <div class="auth-2d-body">
                <div class="auth-2d-brand">
                    <div class="auth-2d-logo-tile">
                        <img src="/images/aeropay-logo.png" alt="AeroPay Logo">
                    </div>
                    <h2 class="auth-2d-brand-name">Aero<span style="color: var(--primary);">Pay</span></h2>
                    <div class="auth-2d-brand-tag">Account Recovery</div>
                </div>

                <h1 class="auth-2d-heading" id="forgot-heading">Reset Password</h1>

                <div class="auth-2d-notice">
                    Verify your saved KYC details to reset your password. If your PAN or date of birth is not saved, contact administration for manual verification.
                </div>

                <form id="reset-form">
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
                        <label class="auth-field-label" for="panNumber">PAN Number</label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                            </span>
                            <input class="auth-2d-input" type="text" id="panNumber" name="panNumber" required placeholder="ABCDE1234F" style="text-transform: uppercase;">
                        </div>
                    </div>

                    <div class="auth-field">
                        <label class="auth-field-label" for="dateOfBirth">Date of Birth</label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                            </span>
                            <input class="auth-2d-input" type="date" id="dateOfBirth" name="dateOfBirth" required>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label class="auth-field-label" for="newPassword">New Password</label>
                        <div class="auth-input-wrap password-container">
                            <span class="auth-input-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <input class="auth-2d-input auth-2d-input--password" type="password" id="newPassword" name="newPassword" required minlength="8" placeholder="Minimum 8 characters">
                            <button type="button" class="password-toggle" aria-label="Toggle password visibility">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label class="auth-field-label" for="confirmPassword">Confirm New Password</label>
                        <div class="auth-input-wrap password-container">
                            <span class="auth-input-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <input class="auth-2d-input auth-2d-input--password" type="password" id="confirmPassword" required minlength="8" placeholder="Repeat password">
                            <button type="button" class="password-toggle" aria-label="Toggle password visibility">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="auth-2d-submit" id="reset-submit" style="margin-top: 6px;">
                        <span>Reset Password</span>
                        <svg class="auth-submit-arrow" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </button>
                </form>
            </div>

            <footer class="auth-2d-footer">
                <a href="/login">Back to Login</a>
            </footer>
        </section>
    </main>

    <script src="/app.js?v=3"></script>
    <script>
        (function () {
            const btn = document.getElementById('auth-theme-toggle');
            const meta = document.querySelector('meta[name="color-scheme"]');
            const sysDark = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
            const moonSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>';
            const sunSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>';
            function sync() { btn.innerHTML = document.documentElement.classList.contains('dark') ? sunSvg : moonSvg; }
            btn.addEventListener('click', () => {
                const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
                const sys = sysDark ? sysDark.matches : false;
                if ((next === 'dark') === sys) { localStorage.removeItem('theme'); if (meta) meta.content = 'light dark'; }
                else { localStorage.setItem('theme', next); if (meta) meta.content = next; }
                document.documentElement.classList.toggle('dark', next === 'dark');
                sync();
            });
            sync();
        })();

        const form = document.getElementById('reset-form');
        const panInput = document.getElementById('panNumber');
        panInput.addEventListener('input', () => {
            panInput.value = panInput.value.toUpperCase();
        });

        const submitBtn = document.getElementById('reset-submit');
        const defaultBtnHtml = submitBtn.innerHTML;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            if (newPassword !== confirmPassword) {
                Toast.show('Passwords do not match', 'error');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="animation: spin 1s linear infinite;" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg><span>Resetting...</span>';

            const formData = new FormData(form);
            const payload = Object.fromEntries(formData.entries());

            try {
                await apiRequest('/api/auth/reset-password', {
                    method: 'POST',
                    body: payload
                });
                Toast.show('Password reset successfully. Redirecting...');
                setTimeout(() => {
                    window.location.href = '/login';
                }, 1200);
            } catch (err) {
                Toast.show(err.message, 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = defaultBtnHtml;
            }
        });
    </script>
</body>
</html>
