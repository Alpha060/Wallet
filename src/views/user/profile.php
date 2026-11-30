<?php
// src/views/user/profile.php - User Account Hub, Theme & Navigation Page
require_once dirname(dirname(dirname(__DIR__))) . '/src/helpers.php';
$user = requireUser();

$title = __("AeroPay - Account");
$description = __("Manage your profile, preferences, wallet tools, and security");
$activePage = "profile";

ob_start();
?>

<div class="profile-hub-wrapper">
    <!-- User Identity Header Card -->
    <section class="glass-panel profile-identity-card">
        <div class="profile-avatar-ring">
            <span><?= strtoupper(substr($user['name'] ?: 'U', 0, 1)); ?></span>
        </div>
        <div class="profile-identity-info">
            <h2 class="profile-identity-name"><?= htmlspecialchars($user['name'] ?: __('AeroPay Member')); ?></h2>
            <p class="profile-identity-email"><?= htmlspecialchars($user['email']); ?></p>
        </div>
        <a href="/settings" class="btn-secondary profile-edit-chip">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/></svg>
            <?= __('Edit') ?>
        </a>
    </section>

    <!-- Appearance & Preferences -->
    <section class="glass-panel profile-section-card">
        <h3 class="profile-section-heading"><?= __('Preferences') ?></h3>

        <div class="profile-pref-row">
            <div class="profile-pref-label">
                <span class="profile-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
                </span>
                <div>
                    <div class="profile-row-title"><?= __('Appearance') ?></div>
                    <div class="profile-row-sub"><?= __('Choose light, dark, or system theme') ?></div>
                </div>
            </div>
            <div class="theme-segmented" role="group" aria-label="<?= __('Theme Mode') ?>">
                <button type="button" class="theme-seg-btn" data-theme-choice="light">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
                    <?= __('Light') ?>
                </button>
                <button type="button" class="theme-seg-btn" data-theme-choice="dark">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                    <?= __('Dark') ?>
                </button>
                <button type="button" class="theme-seg-btn" data-theme-choice="system">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>
                    <?= __('Auto') ?>
                </button>
            </div>
        </div>

        <div class="profile-pref-row">
            <div class="profile-pref-label">
                <span class="profile-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                </span>
                <div>
                    <div class="profile-row-title"><?= __('Language') ?></div>
                    <div class="profile-row-sub"><?= __('Switch interface language') ?></div>
                </div>
            </div>
            <div class="theme-segmented" role="group" aria-label="<?= __('Language') ?>">
                <button type="button" class="theme-seg-btn" data-lang-choice="en">English</button>
                <button type="button" class="theme-seg-btn" data-lang-choice="hi">हिन्दी</button>
            </div>
        </div>
    </section>

    <!-- Finance & Pages Navigation -->
    <section class="glass-panel profile-section-card">
        <h3 class="profile-section-heading"><?= __('Wallet & Pages') ?></h3>

        <div class="profile-menu-list">
            <a href="/deposit" class="profile-menu-item">
                <span class="profile-icon-badge profile-icon-badge--accent">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                </span>
                <span class="profile-menu-text">
                    <span class="profile-row-title"><?= __('Deposit Funds') ?></span>
                    <span class="profile-row-sub"><?= __('Add money via UPI or QR code') ?></span>
                </span>
                <svg class="profile-chevron" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
            </a>

            <a href="/withdraw" class="profile-menu-item">
                <span class="profile-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>
                </span>
                <span class="profile-menu-text">
                    <span class="profile-row-title"><?= __('Withdraw') ?></span>
                    <span class="profile-row-sub"><?= __('Cash out to saved UPI or Bank') ?></span>
                </span>
                <svg class="profile-chevron" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
            </a>

            <a href="/history" class="profile-menu-item">
                <span class="profile-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
                <span class="profile-menu-text">
                    <span class="profile-row-title"><?= __('History') ?></span>
                    <span class="profile-row-sub"><?= __('Deposits, withdrawals & ad rewards') ?></span>
                </span>
                <svg class="profile-chevron" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
            </a>

            <a href="/referrals" class="profile-menu-item">
                <span class="profile-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </span>
                <span class="profile-menu-text">
                    <span class="profile-row-title"><?= __('Referrals') ?></span>
                    <span class="profile-row-sub"><?= __('Share code & claim 5% bonuses') ?></span>
                </span>
                <svg class="profile-chevron" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
            </a>

            <a href="/settings" class="profile-menu-item">
                <span class="profile-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
                </span>
                <span class="profile-menu-text">
                    <span class="profile-row-title"><?= __('Settings & KYC') ?></span>
                    <span class="profile-row-sub"><?= __('Profile info, PAN, Aadhar & Bank details') ?></span>
                </span>
                <svg class="profile-chevron" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
            </a>

            <button type="button" class="profile-menu-item" onclick="openChangePasswordModal()">
                <span class="profile-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </span>
                <span class="profile-menu-text">
                    <span class="profile-row-title"><?= __('Change Password') ?></span>
                    <span class="profile-row-sub"><?= __('Update your account password') ?></span>
                </span>
                <svg class="profile-chevron" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>
    </section>

    <!-- Logout Action -->
    <button type="button" class="btn-secondary profile-logout-btn dropdown-logout-btn">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        <?= __('Logout') ?>
    </button>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const themeButtons = document.querySelectorAll('[data-theme-choice]');
        const syncThemeButtons = () => {
            const stored = localStorage.getItem('theme') || 'system';
            themeButtons.forEach(btn => {
                const active = btn.dataset.themeChoice === stored;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        };

        themeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                if (typeof window.setAppTheme === 'function') {
                    window.setAppTheme(btn.dataset.themeChoice);
                }
                syncThemeButtons();
            });
        });

        window.addEventListener('aeropay-theme-change', syncThemeButtons);
        syncThemeButtons();

        // Language switch buttons
        const cookieMatch = (`; ${document.cookie}`).split('; lang=');
        const currentLang = cookieMatch.length === 2 ? cookieMatch.pop().split(';').shift() : 'en';
        document.querySelectorAll('[data-lang-choice]').forEach(btn => {
            const active = btn.dataset.langChoice === currentLang;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.addEventListener('click', () => {
                document.cookie = `lang=${btn.dataset.langChoice}; path=/; max-age=31536000; SameSite=Lax`;
                window.location.reload();
            });
        });
    });
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
