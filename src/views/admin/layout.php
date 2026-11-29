<?php
// src/views/admin/layout.php - Shared shell layout for all administrator views
initSession();
$user = requireAdmin();
$activePage = $activePage ?? 'dashboard';
if (!function_exists('loadEnv')) {
    require_once dirname(dirname(__DIR__)) . '/db.php';
}
loadEnv();
$pusherKey = getenv('PUSHER_KEY') ?: '';
$pusherCluster = getenv('PUSHER_CLUSTER') ?: 'ap2';
$pendingDepositsCount = 0;
$pendingWithdrawalsCount = 0;
try {
    if (isset($pdo)) {
        $pendingDepositsCount = (int) $pdo->query("SELECT COUNT(*) FROM deposit_requests WHERE status = 'pending'")->fetchColumn();
        $pendingWithdrawalsCount = (int) $pdo->query("SELECT COUNT(*) FROM withdrawal_requests WHERE status = 'pending'")->fetchColumn();
    }
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<script>document.documentElement.classList.toggle('dark', localStorage.getItem('theme') === 'dark');</script>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/app.css?v=12">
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
    <script src="/app.js?v=8"></script>
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0a0a0c">
    <link rel="apple-touch-icon" href="/images/aeropay-logo.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <style>
        /* Shared layout-specific styles */
        .sidebar-icon {
            flex-shrink: 0;
            width: 16px;
            height: 16px;
            margin-right: 8px;
            color: var(--muted);
            transition: color 0.2s ease;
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
        
        /* Dropdown item styling */
        .dropdown-item:hover {
            background: rgba(255,255,255,0.03) !important;
            color: var(--primary) !important;
        }
        .dark .dropdown-item:hover {
            background: rgba(255,255,255,0.03) !important;
        }

        /* Admin layout utilities */
        .split-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
            margin-top: 24px;
        }
        .pane-list-container {
            max-height: 60vh;
            overflow-y: auto;
        }
        @media (max-width: 1024px) {
            .split-layout {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .pane-list-container {
                max-height: 35vh;
            }
            .pane-details {
                margin-bottom: 32px;
            }
        }
        .pane-item {
            padding: 16px;
            border-bottom: 1px solid var(--border);
            cursor: pointer;
            transition: background 0.2s;
        }
        .pane-item:hover {
            background: rgba(0,0,0,0.02);
        }
        .dark .pane-item:hover {
            background: rgba(255,255,255,0.02);
        }
        .pane-item.active {
            background: var(--primary-glow);
            border-color: var(--primary);
        }
        .drawer-overlay {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.5);
            z-index: 150;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }
        .drawer-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }
        .side-drawer {
            position: fixed;
            top: 0;
            right: -450px;
            width: 90%;
            max-width: 450px;
            height: 100vh;
            background: var(--background);
            border-left: 1px solid var(--border);
            box-shadow: -12px 0 32px rgba(0,0,0,0.15);
            z-index: 160;
            padding: 36px;
            overflow-y: auto;
            transition: right 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .drawer-overlay.active .side-drawer {
            right: 0;
        }
        .ad-links-grid {
            display: grid;
            grid-template-columns: 80px 1fr;
            gap: 12px;
            align-items: center;
            max-height: 40vh;
            overflow-y: auto;
            margin-bottom: 20px;
            padding-right: 8px;
        }
        .ad-links-grid input {
            width: 100%;
        }
        .sidebar-notif-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--destructive, #ef4444);
            margin-left: auto;
            flex-shrink: 0;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.2);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Desktop Sidebar -->
        <aside class="sidebar">
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px; padding: 4px;">
                <img src="/images/aeropay-logo.png" alt="AeroPay Logo" style="width: 32px; height: 32px; object-fit: contain;">
                <h2 style="font-weight: 800; font-size: 1.3rem; letter-spacing: -0.02em;">Admin<span style="color: var(--primary);">Pay</span></h2>
            </div>

            <div class="glass-card" style="padding: 16px; margin-bottom: 10px; display: flex; align-items: center; gap: 12px; border-radius: var(--radius-sm); border: 1px solid var(--border);">
                <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--primary-glow); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700;">A</div>
                <div>
                    <div style="font-size: 0.85rem; font-weight: 700; color: var(--foreground);"><?= htmlspecialchars($user['name'] ?: 'Admin'); ?></div>
                    <div style="font-size: 0.75rem; color: var(--muted);">System Administrator</div>
                </div>
            </div>

             <nav class="sidebar-nav" style="display: flex; flex-direction: column; gap: 4px; flex: 1; margin-top: 0 !important;">
                <div class="sidebar-category-header"><?= __('Overview') ?></div>
                <a href="/admin" class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                    <?= __('Dashboard') ?>
                </a>

                <div class="sidebar-category-header"><?= __('Operations') ?></div>
                <a href="/admin/deposits" class="nav-link <?= $activePage === 'deposits' ? 'active' : '' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
                    <?= __('Manage Deposits') ?>
                    <span id="sidebar-dot-deposits" class="sidebar-notif-dot" style="display: <?= $pendingDepositsCount > 0 ? 'inline-block' : 'none' ?>;" aria-label="Pending deposits"></span>
                </a>
                <a href="/admin/withdrawals" class="nav-link <?= $activePage === 'withdrawals' ? 'active' : '' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/></svg>
                    <?= __('Manage Withdrawals') ?>
                    <span id="sidebar-dot-withdrawals" class="sidebar-notif-dot" style="display: <?= $pendingWithdrawalsCount > 0 ? 'inline-block' : 'none' ?>;" aria-label="Pending withdrawals"></span>
                </a>
                <a href="/admin/claims" class="nav-link <?= $activePage === 'claims' ? 'active' : '' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <?= __('Bonus Claims') ?>
                </a>

                <div class="sidebar-category-header"><?= __('Management') ?></div>
                <a href="/admin/users" class="nav-link <?= $activePage === 'users' ? 'active' : '' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M7 20.662V19a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v1.662"/></svg>
                    <?= __('Manage Users') ?>
                </a>
                <a href="/admin/products" class="nav-link <?= $activePage === 'products' ? 'active' : '' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><rect width="20" height="14" x="2" y="7" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                    <?= __('Products') ?>
                </a>
                <a href="/admin/settings" class="nav-link <?= $activePage === 'settings' ? 'active' : '' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sidebar-icon"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    <?= __('System Settings') ?>
                </a>
            </nav>

            <div style="margin-top: auto; display: flex; flex-direction: column;">
                <button class="btn-secondary" id="logout-btn" style="width: 100%; border-color: rgba(239, 68, 68, 0.2); color: var(--destructive); display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <?= __('Logout') ?>
                </button>
            </div>
        </aside>

        <!-- Sidebar Backdrop Overlay -->
        <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

        <!-- Mobile Header -->
        <header class="mobile-header">
            <div style="display: flex; align-items: center; gap: 12px;">
                <button id="mobile-menu-trigger" aria-label="<?= __('Open menu') ?>" style="background: none; border: none; color: var(--foreground); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; padding: 6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
                </button>
                <h3 style="font-weight: 700; margin: 0;"><?= htmlspecialchars($title ?? 'AdminPay') ?></h3>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <button class="lang-toggle-btn" style="background: none; border: none; cursor: pointer; padding: 6px; color: var(--muted); display: flex; align-items: center; justify-content: center; border-radius: 50%; width: 36px; height: 36px; border: 1px solid var(--border);"></button>
                <button class="theme-toggle-btn" id="theme-toggle-mobile" style="background: none; border: none; cursor: pointer; padding: 6px; color: var(--muted); display: flex; align-items: center; justify-content: center; border-radius: 50%; width: 36px; height: 36px; border: 1px solid var(--border);"></button>
                
                <!-- Mobile Dropdown Anchor -->
                <div style="position: relative;" class="profile-dropdown-container">
                    <button id="profile-dropdown-trigger-mobile" style="background: none; border: none; cursor: pointer; display: flex; align-items: center; padding: 4px;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--primary-glow); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.85rem; border: 1px solid var(--border);">A</div>
                    </button>
                    <!-- Mobile Menu Dropdown options -->
                    <div id="profile-dropdown-menu-mobile" style="display: none; position: absolute; top: 44px; right: 0; background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-sm); box-shadow: 0 10px 30px rgba(0,0,0,0.15); width: 180px; z-index: 100; padding: 8px 0;">
                        <button onclick="openChangePasswordModal()" style="display: flex; align-items: center; gap: 10px; width: 100%; background: none; border: none; text-align: left; padding: 10px 16px; color: var(--foreground); cursor: pointer; font-size: 0.85rem; font-weight: 600;" class="dropdown-item">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            <?= __('Change Password') ?>
                        </button>
                        <hr style="border: 0; border-top: 1px solid var(--border); margin: 6px 0;">
                        <button class="dropdown-logout-btn" style="display: flex; align-items: center; gap: 10px; width: 100%; background: none; border: none; text-align: left; padding: 10px 16px; color: var(--destructive); cursor: pointer; font-size: 0.85rem; font-weight: 600;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            <?= __('Logout') ?>
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Workspace Content -->
        <main class="main-content">
            <!-- Desktop Top Navigation Bar -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; border-bottom: 1px solid var(--border); padding-bottom: 16px;" class="desktop-top-bar">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <button id="desktop-menu-trigger" style="background: none; border: none; font-size: 1.3rem; color: var(--foreground); cursor: pointer; padding: 4px; display: flex; align-items: center; justify-content: center; border-radius: 50%; width: 36px; height: 36px; border: 1px solid var(--border);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
                    </button>
                    <div>
                        <h1 style="font-weight: 800; font-size: 1.8rem; margin: 0; color: var(--foreground);"><?= htmlspecialchars(__($title ?? 'Dashboard')) ?></h1>
                        <p style="color: var(--muted); font-size: 0.85rem; margin-top: 4px; margin-bottom: 0;"><?= htmlspecialchars(__($description ?? 'Lifetime statistics and workload metrics')) ?></p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <button class="lang-toggle-btn" style="background: none; border: none; cursor: pointer; padding: 8px; color: var(--muted); display: flex; align-items: center; justify-content: center; border-radius: 50%; width: 40px; height: 40px; border: 1px solid var(--border);"></button>
                    <button class="theme-toggle-btn" id="theme-toggle" style="background: none; border: none; cursor: pointer; padding: 8px; color: var(--muted); display: flex; align-items: center; justify-content: center; border-radius: 50%; width: 40px; height: 40px; border: 1px solid var(--border);"></button>
                    
                    <!-- Desktop Dropdown Anchor -->
                    <div style="position: relative;" class="profile-dropdown-container">
                        <button id="profile-dropdown-trigger" style="background: none; border: none; cursor: pointer; display: flex; align-items: center; padding: 4px;">
                            <div style="width: 38px; height: 38px; border-radius: 50%; background: var(--primary-glow); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; border: 1px solid var(--border);">A</div>
                        </button>
                        <!-- Dropdown options -->
                        <div id="profile-dropdown-menu" style="display: none; position: absolute; top: 48px; right: 0; background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-sm); box-shadow: 0 10px 30px rgba(0,0,0,0.15); width: 180px; z-index: 100; padding: 8px 0;">
                            <button onclick="openChangePasswordModal()" style="display: flex; align-items: center; gap: 10px; width: 100%; background: none; border: none; text-align: left; padding: 10px 16px; color: var(--foreground); cursor: pointer; font-size: 0.85rem; font-weight: 600;" class="dropdown-item">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <?= __('Change Password') ?>
                            </button>
                            <hr style="border: 0; border-top: 1px solid var(--border); margin: 6px 0;">
                            <button class="dropdown-logout-btn" style="display: flex; align-items: center; gap: 10px; width: 100%; background: none; border: none; text-align: left; padding: 10px 16px; color: var(--destructive); cursor: pointer; font-size: 0.85rem; font-weight: 600;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                <?= __('Logout') ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?= $content ?>
        </main>
    </div>

    <!-- Change Password Modal -->
    <div class="modal-overlay" id="change-password-modal">
        <div class="modal-content" style="max-width: 440px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 style="font-weight: 800; color: var(--foreground); margin: 0;">Change Password</h3>
                <button onclick="closeChangePasswordModal()" aria-label="<?= __('Close') ?>" style="background: none; border: none; color: var(--muted); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; padding: 6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
            <form id="change-password-form">
                <div class="form-group">
                    <label class="form-label">Current Password</label>
                    <div class="password-container">
                        <input class="form-input" type="password" id="cp-current" required placeholder="Enter current password">
                        <button type="button" class="password-toggle">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <div class="password-container">
                        <input class="form-input" type="password" id="cp-new" required placeholder="Enter new password" minlength="6">
                        <button type="button" class="password-toggle">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <div class="password-container">
                        <input class="form-input" type="password" id="cp-confirm" required placeholder="Re-enter new password">
                        <button type="button" class="password-toggle">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div style="display: flex; gap: 12px; margin-top: 28px;">
                    <button type="button" class="btn-secondary" onclick="closeChangePasswordModal()" style="flex: 1; padding: 12px 20px;">Cancel</button>
                    <button type="submit" class="btn-primary" id="cp-submit-btn" style="flex: 1; padding: 12px 20px; color: #000000; font-weight: 700;">Update Password</button>
                </div>
            </form>
        </div>
    </div>

    <!-- app.js loaded in head -->
    <script>
        // Sidebar & Backdrop
        const sidebar = document.querySelector('.sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const mobileMenuTrigger = document.getElementById('mobile-menu-trigger');
        const desktopMenuTrigger = document.getElementById('desktop-menu-trigger');

        function openMobileSidebar() {
            sidebar.style.display = 'flex';
            backdrop.style.display = 'block';
            void sidebar.offsetWidth;
            sidebar.classList.add('open');
            backdrop.classList.add('active');
        }

        function closeMobileSidebar() {
            sidebar.classList.remove('open');
            backdrop.classList.remove('active');
            setTimeout(() => {
                if (!sidebar.classList.contains('open')) {
                    sidebar.style.display = '';
                    backdrop.style.display = 'none';
                }
            }, 300);
        }

        if (mobileMenuTrigger) {
            mobileMenuTrigger.addEventListener('click', (e) => {
                e.stopPropagation();
                if (sidebar.classList.contains('open')) {
                    closeMobileSidebar();
                } else {
                    openMobileSidebar();
                }
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', closeMobileSidebar);
        }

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

        // Global Theme Toggle Handler with SVG Icons
        const toggleBtn = document.getElementById('theme-toggle');
        const toggleBtnMobile = document.getElementById('theme-toggle-mobile');

        function updateTogglerIcons(isDark) {
            const moonSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>`;
            const sunSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>`;
            
            const currentIcon = isDark ? sunSvg : moonSvg;
            if (toggleBtn) toggleBtn.innerHTML = currentIcon;
            if (toggleBtnMobile) toggleBtnMobile.innerHTML = currentIcon;
        }

        const handleThemeToggle = () => {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            updateTogglerIcons(isDark);
        };

        if (toggleBtn) toggleBtn.addEventListener('click', handleThemeToggle);
        if (toggleBtnMobile) toggleBtnMobile.addEventListener('click', handleThemeToggle);

        // Sync initial state icon
        updateTogglerIcons(document.documentElement.classList.contains('dark'));

        // Dropdown Menu triggers (Desktop & Mobile)
        const dpTrigger = document.getElementById('profile-dropdown-trigger');
        const dpMenu = document.getElementById('profile-dropdown-menu');
        const dpTriggerMobile = document.getElementById('profile-dropdown-trigger-mobile');
        const dpMenuMobile = document.getElementById('profile-dropdown-menu-mobile');

        if (dpTrigger && dpMenu) {
            dpTrigger.addEventListener('click', (e) => {
                e.stopPropagation();
                dpMenu.style.display = dpMenu.style.display === 'block' ? 'none' : 'block';
            });
        }
        if (dpTriggerMobile && dpMenuMobile) {
            dpTriggerMobile.addEventListener('click', (e) => {
                e.stopPropagation();
                dpMenuMobile.style.display = dpMenuMobile.style.display === 'block' ? 'none' : 'block';
            });
        }

        document.addEventListener('click', () => {
            if (dpMenu) dpMenu.style.display = 'none';
            if (dpMenuMobile) dpMenuMobile.style.display = 'none';
        });

        // Global Logout Script
        const logoutActions = [
            document.getElementById('logout-btn'),
            ...document.querySelectorAll('.dropdown-logout-btn')
        ];

        logoutActions.forEach(btn => {
            if (btn) {
                btn.addEventListener('click', async () => {
                    btn.disabled = true;
                    btn.innerText = 'Logging out...';
                    try {
                        await Promise.race([
                            apiRequest('/api/auth/logout', { method: 'POST' }),
                            new Promise((_, rej) => setTimeout(() => rej(new Error('timeout')), 3000))
                        ]);
                    } catch(e) {}
                    window.location.href = '/login';
                });
            }
        });

        // Change Password Modal
        function openChangePasswordModal() {
            document.getElementById('change-password-modal').classList.add('active');
            document.getElementById('change-password-form').reset();
            if (dpMenu) dpMenu.style.display = 'none';
            if (dpMenuMobile) dpMenuMobile.style.display = 'none';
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
                Toast.show('New passwords do not match', 'error');
                return;
            }

            const btn = document.getElementById('cp-submit-btn');
            btn.disabled = true;
            btn.innerText = 'Updating...';

            try {
                await apiRequest('/api/auth/profile', {
                    method: 'PUT',
                    body: { currentPassword, newPassword }
                });
                Toast.show('Password updated successfully!');
                closeChangePasswordModal();
            } catch (err) {
                Toast.show(err.message || 'Failed to update password', 'error');
            } finally {
                btn.disabled = false;
                btn.innerText = 'Update Password';
            }
        });

        window.refreshAdminSidebarDots = async function () {
            try {
                const data = await apiRequest('/api/admin/statistics');
                const depDot = document.getElementById('sidebar-dot-deposits');
                const witDot = document.getElementById('sidebar-dot-withdrawals');
                if (depDot) depDot.style.display = (data.pendingDepositsCount > 0) ? 'inline-block' : 'none';
                if (witDot) witDot.style.display = (data.pendingWithdrawalsCount > 0) ? 'inline-block' : 'none';
            } catch (e) {}
        };

        window.addEventListener('aeropay:realtime', (e) => {
            const ch = e.detail?.channel;
            if (ch === 'admin' || ch === 'visibility') {
                window.refreshAdminSidebarDots();
            }
        });
    </script>
</body>
</html>
