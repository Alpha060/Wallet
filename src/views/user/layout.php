<?php
// src/views/user/layout.php - Shared shell layout for all regular user views
initSession();
$user = requireAuth();
$activePage = $activePage ?? 'dashboard';
$isAccountSection = in_array($activePage, ['profile', 'settings', 'history', 'deposit', 'withdraw'], true);
$subPageBackTargets = [
    'settings' => '/profile',
    'history' => '/profile',
    'deposit' => '/profile',
    'withdraw' => '/profile',
];
$backUrl = $subPageBackTargets[$activePage] ?? null;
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
    <link rel="stylesheet" href="/app.css?v=11">
    <?php
    if (!function_exists('loadEnv')) {
        require_once dirname(dirname(__DIR__)) . '/db.php';
    }
    loadEnv();
    $pusherKey = getenv('PUSHER_KEY') ?: '';
    $pusherCluster = getenv('PUSHER_CLUSTER') ?: 'ap2';
    ?>
    <script>
        window.AEROPAY_PUSHER = <?= json_encode([
            'key' => $pusherKey,
            'cluster' => $pusherCluster,
            'userId' => (int) ($user['id'] ?? 0),
            'isAdmin' => !empty($user['isAdmin']),
        ]) ?>;
    </script>
    <?php if ($pusherKey !== ''): ?>
    <script src="https://js.pusher.com/8.4.0/pusher.min.js" defer></script>
    <?php endif; ?>
    <script src="/app.js?v=5"></script>
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0a0a0c">
    <link rel="apple-touch-icon" href="/images/aeropay-logo.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <style>
        .sidebar-icon {
            flex-shrink: 0;
            width: 16px;
            height: 16px;
            margin-right: 8px;
            color: var(--muted);
            transition: color 0.2s ease, transform 0.25s ease;
        }
        .nav-link.active .sidebar-icon,
        .nav-link:hover .sidebar-icon {
            color: var(--primary);
        }
        .nav-link {
            font-size: 0.8rem !important;
            padding: 8px 12px !important;
            gap: 8px !important;
        }
        .sidebar-category-header {
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            color: var(--muted-light);
            letter-spacing: 0.05em;
            padding: 14px 12px 6px 12px;
            user-select: none;
        }
        .dropdown-item:hover {
            background: rgba(255,255,255,0.03) !important;
            color: var(--primary) !important;
        }
        .dark .dropdown-item:hover {
            background: rgba(255,255,255,0.03) !important;
        }
    </style>
</head>
<body class="has-bottom-nav">
    <canvas id="confetti-canvas" style="position: fixed; inset: 0; pointer-events: none; z-index: 9999; display: none;"></canvas>

    <div class="dashboard-container">
        <!-- Desktop Sidebar -->
        <aside class="sidebar">
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px; padding: 4px;">
                <img src="/images/aeropay-logo.png" alt="AeroPay Logo" style="width: 32px; height: 32px; object-fit: contain;">
                <h2 style="font-weight: 800; font-size: 1.3rem; letter-spacing: -0.02em;">Aero<span style="color: var(--primary);">Pay</span></h2>
            </div>

            <a href="/profile" class="glass-card" style="padding: 14px 16px; margin-bottom: 10px; display: flex; align-items: center; gap: 12px; border-radius: var(--radius-sm); border: 1px solid var(--border); text-decoration: none;">
                <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--primary-glow); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;">
                    <?= strtoupper(substr($user['name'] ?: 'U', 0, 1)); ?>
                </div>
                <div style="overflow: hidden;">
                    <div style="font-size: 0.85rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--foreground);"><?= htmlspecialchars($user['name'] ?: 'User'); ?></div>
                    <div style="font-size: 0.75rem; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($user['email']); ?></div>
                </div>
            </a>

            <nav class="sidebar-nav" style="display: flex; flex-direction: column; gap: 4px; flex: 1; margin-top: 0 !important;" aria-label="<?= __('Primary Navigation') ?>">
                <div class="sidebar-category-header"><?= __('Overview') ?></div>
                <a href="/dashboard" class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" <?= $activePage === 'dashboard' ? 'aria-current="page"' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                    <?= __('Overview') ?>
                </a>
                <a href="/marketplace" class="nav-link <?= $activePage === 'marketplace' ? 'active' : '' ?>" <?= $activePage === 'marketplace' ? 'aria-current="page"' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    <?= __('Marketplace') ?>
                </a>

                <div class="sidebar-category-header"><?= __('Finance') ?></div>
                <a href="/deposit" class="nav-link <?= $activePage === 'deposit' ? 'active' : '' ?>" <?= $activePage === 'deposit' ? 'aria-current="page"' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                    <?= __('Deposit Funds') ?>
                </a>
                <a href="/withdraw" class="nav-link <?= $activePage === 'withdraw' ? 'active' : '' ?>" <?= $activePage === 'withdraw' ? 'aria-current="page"' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>
                    <?= __('Withdraw') ?>
                </a>
                <a href="/investments" class="nav-link <?= $activePage === 'investments' ? 'active' : '' ?>" <?= $activePage === 'investments' ? 'aria-current="page"' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon" aria-hidden="true"><polygon points="6 3 20 12 6 21 6 3"/></svg>
                    <?= __('My Investments') ?>
                </a>

                <div class="sidebar-category-header"><?= __('Utilities') ?></div>
                <a href="/referrals" class="nav-link <?= $activePage === 'referrals' ? 'active' : '' ?>" <?= $activePage === 'referrals' ? 'aria-current="page"' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <?= __('Referrals') ?>
                </a>
                <a href="/history" class="nav-link <?= $activePage === 'history' ? 'active' : '' ?>" <?= $activePage === 'history' ? 'aria-current="page"' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <?= __('History') ?>
                </a>
                <a href="/profile" class="nav-link <?= $activePage === 'profile' ? 'active' : '' ?>" <?= $activePage === 'profile' ? 'aria-current="page"' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                    <?= __('Account') ?>
                </a>
                <a href="/settings" class="nav-link <?= $activePage === 'settings' ? 'active' : '' ?>" <?= $activePage === 'settings' ? 'aria-current="page"' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    <?= __('Settings') ?>
                </a>
            </nav>

            <div style="margin-top: auto; display: flex; flex-direction: column;">
                <button class="btn-secondary" id="logout-btn" style="width: 100%; border-color: rgba(239, 68, 68, 0.2); color: var(--destructive); display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <?= __('Logout') ?>
                </button>
            </div>
        </aside>

        <!-- Clean Mobile Header (Back button on sub-pages, Brand on top-level tabs) -->
        <header class="mobile-header">
            <?php if ($backUrl): ?>
                <div style="display: flex; align-items: center; gap: 10px; min-inline-size: 0;">
                    <button type="button" class="back-nav-btn" onclick="navigateBack('<?= $backUrl ?>')" aria-label="<?= __('Back') ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                    <span style="font-weight: 800; font-size: 1.05rem; letter-spacing: -0.02em; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars(__($title ?? 'AeroPay')) ?></span>
                </div>
            <?php else: ?>
                <a href="/dashboard" style="display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--foreground); min-inline-size: 0;">
                    <img src="/images/aeropay-logo.png" alt="AeroPay" style="width: 28px; height: 28px; object-fit: contain; border-radius: 7px; flex-shrink: 0;">
                    <span style="font-weight: 800; font-size: 1.05rem; letter-spacing: -0.02em; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars(__($title ?? 'AeroPay')) ?></span>
                </a>
            <?php endif; ?>
            <div style="display: flex; align-items: center; gap: 8px;">
                <button type="button" class="theme-toggle-btn" id="theme-toggle-mobile" aria-label="<?= __('Toggle theme') ?>" style="background: var(--card); cursor: pointer; color: var(--muted); display: flex; align-items: center; justify-content: center; border-radius: 50%; width: 38px; height: 38px; border: 1px solid var(--border);"></button>
                <a href="/profile" aria-label="<?= __('Account') ?>" style="display: flex; align-items: center; text-decoration: none;">
                    <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--primary-glow); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.85rem; border: 1px solid var(--border);">
                        <?= strtoupper(substr($user['name'] ?: 'U', 0, 1)); ?>
                    </div>
                </a>
            </div>
        </header>

        <!-- Main Workspace Content -->
        <main class="main-content">
            <!-- Desktop Top Navigation Bar -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; border-bottom: 1px solid var(--border); padding-bottom: 16px;" class="desktop-top-bar">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <button id="desktop-menu-trigger" aria-label="<?= __('Toggle sidebar') ?>" style="background: none; cursor: pointer; padding: 4px; display: flex; align-items: center; justify-content: center; border-radius: 50%; width: 36px; height: 36px; border: 1px solid var(--border); color: var(--foreground);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
                    </button>
                    <?php if ($backUrl): ?>
                        <button type="button" class="back-nav-btn back-nav-btn--desktop" onclick="navigateBack('<?= $backUrl ?>')" aria-label="<?= __('Back') ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                            <span><?= __('Back') ?></span>
                        </button>
                    <?php endif; ?>
                    <div>
                        <h1 style="font-weight: 800; font-size: 1.8rem; margin: 0; color: var(--foreground);"><?= htmlspecialchars(__($title ?? 'AeroPay')) ?></h1>
                        <p style="color: var(--muted); font-size: 0.85rem; margin-top: 4px; margin-bottom: 0;"><?= htmlspecialchars(__($description ?? 'Your premium wallet overview')) ?></p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <button type="button" class="lang-toggle-btn" aria-label="<?= __('Switch language') ?>" style="background: var(--card); cursor: pointer; padding: 0 12px; color: var(--muted); display: flex; align-items: center; justify-content: center; gap: 6px; border-radius: 9999px; height: 40px; border: 1px solid var(--border);"></button>
                    <button type="button" class="theme-toggle-btn" id="theme-toggle" aria-label="<?= __('Toggle theme') ?>" style="background: var(--card); cursor: pointer; padding: 8px; color: var(--muted); display: flex; align-items: center; justify-content: center; border-radius: 50%; width: 40px; height: 40px; border: 1px solid var(--border);"></button>

                    <!-- Desktop Dropdown Anchor -->
                    <div style="position: relative;" class="profile-dropdown-container">
                        <button id="profile-dropdown-trigger" aria-label="<?= __('Account menu') ?>" style="background: none; border: none; cursor: pointer; display: flex; align-items: center; padding: 4px;">
                            <div style="width: 38px; height: 38px; border-radius: 50%; background: var(--primary-glow); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; border: 1px solid var(--border);">
                                <?= strtoupper(substr($user['name'] ?: 'U', 0, 1)); ?>
                            </div>
                        </button>
                        <div id="profile-dropdown-menu" style="display: none; position: absolute; top: 48px; right: 0; background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-sm); box-shadow: 0 10px 30px rgba(0,0,0,0.15); width: 200px; z-index: 100; padding: 8px 0;">
                            <a href="/profile" style="display: flex; align-items: center; gap: 10px; width: 100%; text-decoration: none; padding: 10px 16px; color: var(--foreground); font-size: 0.85rem; font-weight: 600;" class="dropdown-item">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                                <?= __('Account & Hub') ?>
                            </a>
                            <button onclick="openChangePasswordModal()" style="display: flex; align-items: center; gap: 10px; width: 100%; background: none; border: none; text-align: left; padding: 10px 16px; color: var(--foreground); cursor: pointer; font-size: 0.85rem; font-weight: 600;" class="dropdown-item">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <?= __('Change Password') ?>
                            </button>
                            <hr style="border: 0; border-top: 1px solid var(--border); margin: 6px 0;">
                            <button class="dropdown-logout-btn" style="display: flex; align-items: center; gap: 10px; width: 100%; background: none; border: none; text-align: left; padding: 10px 16px; color: var(--destructive); cursor: pointer; font-size: 0.85rem; font-weight: 600;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                <?= __('Logout') ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <!-- KYC & Password Recovery Top Notification Banner (non-blocking) -->
            <div id="kyc-top-notice" class="kyc-top-notice" role="status" style="display: none;">
                <div class="kyc-top-notice-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                </div>
                <div class="kyc-top-notice-text">
                    <strong><?= __('Complete KYC for Password Recovery') ?></strong>
                    <span><?= __('Add your PAN & Date of Birth in Settings so you can reset your password anytime if forgotten.') ?></span>
                </div>
                <div class="kyc-top-notice-actions">
                    <a href="/settings" id="kyc-go-settings-btn" class="btn-primary kyc-top-notice-cta"><?= __('Complete KYC') ?></a>
                    <button type="button" id="kyc-later-btn" class="kyc-top-notice-close" aria-label="<?= __('Dismiss') ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
            </div>
            <?= $content ?>
        </main>
    </div>

    <!-- Modern Mobile Bottom Navigation Bar -->
    <nav class="mobile-bottom-nav" aria-label="<?= __('Mobile Navigation') ?>">
        <a href="/dashboard" class="bottom-nav-item" <?= $activePage === 'dashboard' ? 'aria-current="page"' : '' ?>>
            <span class="bottom-nav-icon-wrap">
                <svg class="bottom-nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
            </span>
            <span class="bottom-nav-label"><?= __('Home') ?></span>
        </a>
        <a href="/marketplace" class="bottom-nav-item" <?= $activePage === 'marketplace' ? 'aria-current="page"' : '' ?>>
            <span class="bottom-nav-icon-wrap">
                <svg class="bottom-nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            </span>
            <span class="bottom-nav-label"><?= __('Market') ?></span>
        </a>
        <a href="/investments" class="bottom-nav-item" <?= $activePage === 'investments' ? 'aria-current="page"' : '' ?>>
            <span class="bottom-nav-icon-wrap">
                <svg class="bottom-nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
            </span>
            <span class="bottom-nav-label"><?= __('Assets') ?></span>
        </a>
        <a href="/referrals" class="bottom-nav-item" <?= $activePage === 'referrals' ? 'aria-current="page"' : '' ?>>
            <span class="bottom-nav-icon-wrap">
                <svg class="bottom-nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <span class="bottom-nav-label"><?= __('Refer') ?></span>
        </a>
        <a href="/profile" class="bottom-nav-item" <?= $isAccountSection ? 'aria-current="page"' : '' ?>>
            <span class="bottom-nav-icon-wrap">
                <svg class="bottom-nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
            </span>
            <span class="bottom-nav-label"><?= __('Account') ?></span>
        </a>
    </nav>

    <!-- Change Password Modal -->
    <div class="modal-overlay" id="change-password-modal">
        <div class="modal-content" style="max-width: 440px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 style="font-weight: 800; color: var(--foreground); margin: 0;"><?= __('Change Password') ?></h3>
                <button type="button" onclick="closeChangePasswordModal()" aria-label="<?= __('Close') ?>" style="background: none; border: none; color: var(--muted); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; padding: 6px; border-radius: 50%;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
            <form id="change-password-form">
                <div class="form-group">
                    <label class="form-label"><?= __('Current Password') ?></label>
                    <div class="password-container">
                        <input class="form-input" type="password" id="cp-current" required placeholder="<?= __('Enter current password') ?>">
                        <button type="button" class="password-toggle" aria-label="<?= __('Toggle password visibility') ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= __('New Password') ?></label>
                    <div class="password-container">
                        <input class="form-input" type="password" id="cp-new" required placeholder="<?= __('Enter new password') ?>" minlength="8">
                        <button type="button" class="password-toggle" aria-label="<?= __('Toggle password visibility') ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= __('Confirm New Password') ?></label>
                    <div class="password-container">
                        <input class="form-input" type="password" id="cp-confirm" required placeholder="<?= __('Re-enter new password') ?>">
                        <button type="button" class="password-toggle" aria-label="<?= __('Toggle password visibility') ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div style="display: flex; gap: 12px; margin-top: 28px;">
                    <button type="button" class="btn-secondary" onclick="closeChangePasswordModal()" style="flex: 1; padding: 12px 20px;"><?= __('Cancel') ?></button>
                    <button type="submit" class="btn-primary" id="cp-submit-btn" style="flex: 1; padding: 12px 20px; font-weight: 700;"><?= __('Update Password') ?></button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function navigateBack(fallbackUrl) {
            try {
                if (document.referrer && new URL(document.referrer).origin === window.location.origin && window.history.length > 1) {
                    window.history.back();
                    return;
                }
            } catch (e) {}
            window.location.href = fallbackUrl || '/dashboard';
        }

        // Desktop Sidebar collapse
        const sidebar = document.querySelector('.sidebar');
        const desktopMenuTrigger = document.getElementById('desktop-menu-trigger');

        if (desktopMenuTrigger && sidebar) {
            desktopMenuTrigger.addEventListener('click', (e) => {
                e.stopPropagation();
                const isCollapsed = sidebar.classList.toggle('collapsed');
                localStorage.setItem('sidebar-collapsed', isCollapsed ? 'true' : 'false');
                sidebar.style.display = isCollapsed ? 'none' : 'flex';
            });
            if (localStorage.getItem('sidebar-collapsed') === 'true') {
                sidebar.classList.add('collapsed');
                sidebar.style.display = 'none';
            }
        }

        // Unified Theme Management (supports 'light', 'dark', 'system')
        const toggleBtn = document.getElementById('theme-toggle');
        const toggleBtnMobile = document.getElementById('theme-toggle-mobile');
        const colorSchemeMeta = document.querySelector('meta[name="color-scheme"]');
        const systemDarkMedia = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

        function updateTogglerIcons(isDark) {
            const moonSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>`;
            const sunSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>`;
            const currentIcon = isDark ? sunSvg : moonSvg;
            if (toggleBtn) toggleBtn.innerHTML = currentIcon;
            if (toggleBtnMobile) toggleBtnMobile.innerHTML = currentIcon;
        }

        function applyThemeFromStorage() {
            const stored = localStorage.getItem('theme');
            const prefersDark = systemDarkMedia ? systemDarkMedia.matches : false;
            const isDark = stored === 'dark' || (stored !== 'light' && prefersDark);
            document.documentElement.classList.toggle('dark', isDark);
            if (colorSchemeMeta) {
                colorSchemeMeta.content = stored === 'light' || stored === 'dark' ? stored : 'light dark';
            }
            updateTogglerIcons(isDark);
            window.dispatchEvent(new CustomEvent('aeropay-theme-change'));
        }

        window.setAppTheme = function (mode) {
            try {
                if (mode === 'system') {
                    localStorage.removeItem('theme');
                } else if (mode === 'light' || mode === 'dark') {
                    localStorage.setItem('theme', mode);
                }
            } catch (e) {}
            applyThemeFromStorage();
        };

        const handleThemeToggle = () => {
            const currentlyDark = document.documentElement.classList.contains('dark');
            const target = currentlyDark ? 'light' : 'dark';
            const systemIsDark = systemDarkMedia ? systemDarkMedia.matches : false;
            const matchesSystem = (target === 'dark') === systemIsDark;
            window.setAppTheme(matchesSystem ? 'system' : target);
        };

        if (toggleBtn) toggleBtn.addEventListener('click', handleThemeToggle);
        if (toggleBtnMobile) toggleBtnMobile.addEventListener('click', handleThemeToggle);
        if (systemDarkMedia && systemDarkMedia.addEventListener) {
            systemDarkMedia.addEventListener('change', applyThemeFromStorage);
        }
        window.addEventListener('storage', (e) => {
            if (e.key === 'theme') applyThemeFromStorage();
        });
        applyThemeFromStorage();

        // Desktop Dropdown Menu
        const dpTrigger = document.getElementById('profile-dropdown-trigger');
        const dpMenu = document.getElementById('profile-dropdown-menu');
        if (dpTrigger && dpMenu) {
            dpTrigger.addEventListener('click', (e) => {
                e.stopPropagation();
                dpMenu.style.display = dpMenu.style.display === 'block' ? 'none' : 'block';
            });
            document.addEventListener('click', () => { dpMenu.style.display = 'none'; });
        }

        // Global Logout Script
        document.querySelectorAll('#logout-btn, .dropdown-logout-btn').forEach(btn => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                btn.innerText = '<?= __('Logging out...') ?>';
                try {
                    await Promise.race([
                        apiRequest('/api/auth/logout', { method: 'POST' }),
                        new Promise((_, rej) => setTimeout(() => rej(new Error('timeout')), 3000))
                    ]);
                } catch (e) {}
                window.location.href = '/login';
            });
        });

        // Change Password Modal
        function openChangePasswordModal() {
            document.getElementById('change-password-modal').classList.add('active');
            document.getElementById('change-password-form').reset();
            if (dpMenu) dpMenu.style.display = 'none';
        }

        function closeChangePasswordModal() {
            document.getElementById('change-password-modal').classList.remove('active');
        }

        document.getElementById('change-password-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const currentPassword = document.getElementById('cp-current').value;
            const newPassword = document.getElementById('cp-new').value;
            const confirmPassword = document.getElementById('cp-confirm').value;

            if (newPassword !== confirmPassword) {
                Toast.show('<?= __('New passwords do not match') ?>', 'error');
                return;
            }

            const btn = document.getElementById('cp-submit-btn');
            btn.disabled = true;
            btn.innerText = '<?= __('Updating...') ?>';

            try {
                await apiRequest('/api/auth/profile', {
                    method: 'PUT',
                    body: { currentPassword, newPassword }
                });
                Toast.show('<?= __('Password updated successfully!') ?>');
                closeChangePasswordModal();
            } catch (err) {
                Toast.show(err.message || '<?= __('Failed to update password') ?>', 'error');
            } finally {
                btn.disabled = false;
                btn.innerText = '<?= __('Update Password') ?>';
            }
        });
        // KYC & Password Recovery Top Notification (zero extra API calls; uses server-checked $user['hasKyc'])
        (function () {
            const needsKyc = <?= (!$user['isAdmin'] && $activePage !== 'settings' && empty($user['hasKyc'])) ? 'true' : 'false' ?>;
            if (!needsKyc) return;
            try {
                if (sessionStorage.getItem('kyc_reminder_dismissed') === '1') return;
            } catch (e) {}

            const notice = document.getElementById('kyc-top-notice');
            if (!notice) return;
            notice.style.display = 'flex';

            const dismissNotice = () => {
                notice.style.display = 'none';
                try { sessionStorage.setItem('kyc_reminder_dismissed', '1'); } catch (e) {}
            };

            document.getElementById('kyc-later-btn')?.addEventListener('click', dismissNotice);
            document.getElementById('kyc-go-settings-btn')?.addEventListener('click', () => {
                try { sessionStorage.setItem('kyc_reminder_dismissed', '1'); } catch (e) {}
            });
        })();
    </script>
</body>
</html>
