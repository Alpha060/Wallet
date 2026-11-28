<?php
// src/views/register.php - Modern 2D Layered User Registration View
require_once dirname(__DIR__) . '/helpers.php';
initSession();

// Redirect if already authenticated
$user = getAuthenticatedUser();
if ($user) {
    if ($user['isAdmin']) {
        header('Location: /admin-dashboard');
    } else {
        header('Location: /user-dashboard');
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
    <title>Register - AeroPay</title>
    <style>
        .ref-status {
            font-size: 0.76rem;
            margin-top: 5px;
            margin-left: 4px;
            font-weight: 600;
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
    <button type="button" class="auth-theme-float" id="auth-theme-toggle" aria-label="Toggle theme"></button>

    <main class="auth-2d-shell" style="max-width: 460px;">
        <section class="auth-2d-card" aria-labelledby="register-heading">
            <div class="auth-2d-body">
                <div class="auth-2d-brand">
                    <div class="auth-2d-logo-tile">
                        <img src="/images/aeropay-logo.png" alt="AeroPay Logo">
                    </div>
                    <h2 class="auth-2d-brand-name">Aero<span style="color: var(--primary);">Pay</span></h2>
                    <div class="auth-2d-brand-tag">Your money, at the speed of air</div>
                </div>

                <h1 class="auth-2d-heading" id="register-heading">Create Account</h1>

                <form id="register-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken); ?>">

                    <div class="auth-field">
                        <label class="auth-field-label" for="name">Full Name (Optional)</label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                            </span>
                            <input class="auth-2d-input" type="text" id="name" name="name" autocomplete="name" placeholder="John Doe">
                        </div>
                    </div>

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
                            <input class="auth-2d-input auth-2d-input--password" type="password" id="password" name="password" autocomplete="new-password" required placeholder="Minimum 8 characters">
                            <button type="button" class="password-toggle" aria-label="Toggle password visibility">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label class="auth-field-label" for="confirmPassword">Confirm Password</label>
                        <div class="auth-input-wrap password-container">
                            <span class="auth-input-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <input class="auth-2d-input auth-2d-input--password" type="password" id="confirmPassword" name="confirmPassword" autocomplete="new-password" required placeholder="••••••••">
                            <button type="button" class="password-toggle" aria-label="Toggle password visibility">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label class="auth-field-label" for="referralCode">Referral Code (Optional)</label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </span>
                            <input class="auth-2d-input" type="text" id="referralCode" name="referralCode" placeholder="6-digit code" maxlength="6" style="text-transform: uppercase;">
                        </div>
                        <div id="referral-status" class="ref-status"></div>
                    </div>

                    <button type="submit" class="auth-2d-submit" id="register-submit-btn" style="margin-top: 6px;">
                        <span>Create Account</span>
                        <svg class="auth-submit-arrow" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </button>
                </form>
            </div>

            <footer class="auth-2d-footer">
                <span>Already have an account?</span>
                <a href="/login">Login here</a>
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

        // Referral Code Validation + Auto-fill from ?ref= query parameter
        const referralInput = document.getElementById('referralCode');
        const referralStatus = document.getElementById('referral-status');

        async function verifyReferralCodeValue(code) {
            referralStatus.innerText = '';
            referralStatus.className = 'ref-status';
            if (code.length !== 6) return;
            try {
                const data = await apiRequest('/api/referrals/verify', {
                    method: 'POST',
                    body: { referralCode: code }
                });

                if (data.valid) {
                    referralStatus.innerText = `Referred by: ${data.referrerName}`;
                    referralStatus.style.color = 'var(--success)';
                } else {
                    referralStatus.innerText = 'Invalid referral code';
                    referralStatus.style.color = 'var(--destructive)';
                }
            } catch (err) {
                referralStatus.innerText = 'Error verifying referral code';
                referralStatus.style.color = 'var(--destructive)';
            }
        }

        let debounceTimeout;
        referralInput.addEventListener('input', (e) => {
            const code = e.target.value.toUpperCase();
            e.target.value = code;

            clearTimeout(debounceTimeout);
            referralStatus.innerText = '';
            referralStatus.className = 'ref-status';

            if (code.length === 6) {
                debounceTimeout = setTimeout(() => verifyReferralCodeValue(code), 400);
            }
        });

        // Auto-fill ?ref=CODE from invite link
        (function () {
            const params = new URLSearchParams(window.location.search);
            const rawRef = params.get('ref') || params.get('referralCode') || params.get('code') || '';
            const cleanRef = rawRef.trim().toUpperCase().slice(0, 6);
            if (cleanRef) {
                referralInput.value = cleanRef;
                verifyReferralCodeValue(cleanRef);
            }
        })();

        // Form Submit
        const form = document.getElementById('register-form');
        const submitBtn = document.getElementById('register-submit-btn');
        const defaultBtnHtml = submitBtn.innerHTML;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirmPassword').value;

            if (password !== confirm) {
                Toast.show('Passwords do not match', 'error');
                return;
            }

            if (password.length < 8) {
                Toast.show('Password must be at least 8 characters long', 'error');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="animation: spin 1s linear infinite;" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg><span>Creating account...</span>';

            const formData = new FormData(form);
            const payload = Object.fromEntries(formData.entries());

            try {
                await apiRequest('/api/auth/register', {
                    method: 'POST',
                    body: payload
                });

                Toast.show('Registration successful! Redirecting...');
                try { sessionStorage.removeItem('kyc_reminder_dismissed'); } catch (e) {}
                setTimeout(() => {
                    window.location.href = '/user-dashboard';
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
