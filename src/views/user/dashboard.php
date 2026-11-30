<?php
// src/views/user/dashboard.php - User Home / Overview Page
require_once dirname(dirname(dirname(__DIR__))) . '/src/helpers.php';
$user = requireUser();

$title = __("AeroPay - Overview");
$description = __("Your AeroPay balance and transaction highlights");
$activePage = "dashboard";

ob_start();
?>

<!-- Real Theme-Independent Obsidian & Gold FinTech Card -->
<section class="wallet-card" id="wallet-card" aria-label="<?= __('Wallet Balance') ?>">
    <div class="wallet-card-main">
        <div class="wallet-balance-block">
            <div class="wallet-card-hardware-row">
                <div class="wallet-card-chip-group">
                    <!-- Metallic EMV Chip SVG -->
                    <svg width="34" height="26" viewBox="0 0 36 28" fill="none" aria-hidden="true">
                        <rect x="0.75" y="0.75" width="34.5" height="26.5" rx="5.25" fill="url(#emv-gold)" stroke="rgba(255,255,255,0.28)" stroke-width="1"/>
                        <path d="M12 1v26M24 1v26M1 10h11M24 10h11M1 18h11M24 18h11" stroke="rgba(120,53,15,0.45)" stroke-width="1.1"/>
                        <defs>
                            <linearGradient id="emv-gold" x1="0" y1="0" x2="36" y2="28" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#fde68a"/>
                                <stop offset="0.5" stop-color="#f59e0b"/>
                                <stop offset="1" stop-color="#b45309"/>
                            </linearGradient>
                        </defs>
                    </svg>
                    <!-- Contactless NFC Waves SVG -->
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.55)" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M8.5 16.5a6.5 6.5 0 0 1 0-9"/>
                        <path d="M12 19a10 10 0 0 1 0-14"/>
                        <path d="M15.5 21.5a13.5 13.5 0 0 1 0-19"/>
                    </svg>
                </div>
                <span class="wallet-card-eyebrow">
                    <img src="/images/aeropay-logo.png" alt="" class="wallet-card-mini-logo">
                    <?= __('AeroPay Card') ?>
                </span>
            </div>

            <div class="wallet-card-balance-wrap">
                <span class="wallet-balance-label"><?= __('Available Balance') ?></span>
                <div class="wallet-balance-amount" id="wallet-balance">₹0.00</div>
                <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 6px; font-size: 0.74rem; font-weight: 700;">
                    <span style="color: #34d399; background: rgba(52, 211, 153, 0.14); border: 1px solid rgba(52, 211, 153, 0.28); padding: 2px 9px; border-radius: 9999px;">
                        <?= __('Withdrawable:') ?> <span id="wallet-withdrawable">₹0.00</span>
                    </span>
                    <span style="color: rgba(255, 255, 255, 0.72); background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.14); padding: 2px 9px; border-radius: 9999px;">
                        <?= __('Deposit Only:') ?> <span id="wallet-deposit-only">₹0.00</span>
                    </span>
                </div>
            </div>

            <div class="wallet-card-meta-row">
                <span class="wallet-card-digits">•••• •••• •••• <?= substr(preg_replace('/[^0-9]/', '', $user['id']) ?: '4082', -4) ?></span>
                <span class="wallet-card-holder"><?= htmlspecialchars($user['name'] ?: __('Cardholder')); ?></span>
            </div>
        </div>

        <div class="wallet-actions">
            <a href="/deposit" id="wallet-deposit-btn" class="wallet-action-btn wallet-action-btn--deposit">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                <span id="wallet-deposit-label"><?= __('Deposit') ?></span>
            </a>
            <a href="/withdraw" class="wallet-action-btn wallet-action-btn--withdraw">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                <span><?= __('Withdraw') ?></span>
            </a>
        </div>
    </div>
</section>

<!-- Standalone onboarding card when user has 0 balance and no unwatched ads -->
<section class="glass-card wallet-focus-banner" id="wallet-focus-banner" style="display: none; margin-bottom: 24px;">
    <div style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 10px;">
        <div style="font-weight: 800; font-size: 1rem; color: var(--foreground);">
            <?= __('Add money to your wallet to get started') ?>
        </div>
        <p style="font-size: 0.85rem; margin: 0; line-height: 1.5; color: var(--muted); max-width: 520px;">
            <?= __('Once your deposit is approved, marketplace products will appear right here so you can buy and earn daily ad rewards.') ?>
        </p>
        <div class="wallet-focus-steps" style="justify-content: center;">
            <span class="wallet-focus-step">1. <?= __('Add Money') ?></span>
            <span class="wallet-focus-step">2. <?= __('Buy Image Asset') ?></span>
            <span class="wallet-focus-step">3. <?= __('Watch Daily Ad & Earn') ?></span>
        </div>
        <div style="margin-top: 4px; display: flex; justify-content: center;">
            <a href="/deposit" class="btn-primary" style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 20px; font-size: 0.88rem; text-decoration: none; color: #000000;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                <?= __('Deposit Now') ?>
            </a>
        </div>
    </div>
</section>

<!-- Unified Priority Grid: 1) Unwatched Active Investments, 2) Unbought Marketplace Products -->
<section id="home-assets-section" style="display: none; margin-bottom: 28px;">
    <div class="home-section-header">
        <div class="home-section-title-group">
            <h2 style="font-size: 1.2rem; font-weight: 800; margin: 0; color: var(--foreground);" id="home-grid-title"><?= __('Daily Tasks & Marketplace') ?></h2>
            <span class="badge-roi" id="home-pending-badge" style="display: none;"></span>
        </div>
        <div style="display: flex; align-items: center; gap: 12px;">
            <a href="/investments" id="home-investments-link" style="display: none; font-size: 0.82rem; font-weight: 700; color: var(--muted); text-decoration: none;"><?= __('My Investments') ?></a>
            <a href="/marketplace" style="font-size: 0.82rem; font-weight: 700; color: var(--primary); text-decoration: none;"><?= __('View Marketplace →') ?></a>
        </div>
    </div>

    <div class="home-asset-grid" id="home-asset-grid">
        <!-- Dynamically populated: unwatched active investments first, then unbought marketplace products -->
    </div>
</section>

<!-- Native Purchase Confirmation Modal -->
<dialog id="home-purchase-dialog" class="aeropay-dialog" closedby="any" aria-labelledby="home-purchase-title">
    <div style="display: flex; flex-direction: column; gap: 16px;">
        <img id="home-purchase-img" src="" alt="" style="width: 100%; aspect-ratio: 16 / 9; object-fit: cover; border-radius: 14px; background: var(--secondary);">
        <div>
            <h1 id="home-purchase-title" style="font-size: 1.25rem; font-weight: 800; margin: 0 0 6px 0; color: var(--foreground);"><?= __('Confirm Purchase') ?></h1>
            <p id="home-purchase-text" style="font-size: 0.9rem; color: var(--muted); margin: 0; line-height: 1.5;"></p>
        </div>
        <p id="home-purchase-warning" style="display: none; font-size: 0.82rem; font-weight: 600; color: var(--destructive); margin: 0;"></p>
        <form method="dialog" style="display: flex; gap: 10px; margin-top: 4px;">
            <button type="submit" value="cancel" class="btn-secondary" style="flex: 1; padding: 12px 16px;" autofocus><?= __('Cancel') ?></button>
            <button type="button" id="home-purchase-confirm-btn" class="btn-primary" style="flex: 1; padding: 12px 16px;"><?= __('Confirm Purchase') ?></button>
            <a href="/deposit" id="home-purchase-deposit-link" class="btn-primary" style="display: none; flex: 1; padding: 12px 16px; text-decoration: none; text-align: center;"><?= __('Add Money') ?></a>
        </form>
    </div>
</dialog>

<?php require __DIR__ . '/partials/ad_player.php'; ?>

<script>
    let currentWalletBalance = 0;
    let homePurchaseTarget = null;

    function formatRupees(paise) {
        return '₹' + (paise / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function openHomePurchaseDialog(product) {
        homePurchaseTarget = product;
        const dialog = document.getElementById('home-purchase-dialog');
        const img = document.getElementById('home-purchase-img');
        const text = document.getElementById('home-purchase-text');
        const warning = document.getElementById('home-purchase-warning');
        const confirmBtn = document.getElementById('home-purchase-confirm-btn');
        const depositLink = document.getElementById('home-purchase-deposit-link');

        img.src = product.imageUrl;
        img.alt = product.name;

        const dailyEarn = Math.floor((product.price * parseFloat(product.dailyRewardPercent)) / 100);
        text.innerHTML = `Buy <strong>${escapeHtml(product.name)}</strong> for <strong>${formatRupees(product.price)}</strong>? Watch a ${product.adWatchSeconds}s ad daily for ${product.durationDays} days to earn <strong>${formatRupees(dailyEarn)}/day</strong>.`;

        if (currentWalletBalance < product.price) {
            warning.style.display = 'block';
            warning.textContent = `Insufficient balance (${formatRupees(currentWalletBalance)} available). Please add money first.`;
            confirmBtn.style.display = 'none';
            depositLink.style.display = 'inline-flex';
        } else {
            warning.style.display = 'none';
            confirmBtn.style.display = 'inline-flex';
            depositLink.style.display = 'none';
        }

        dialog.showModal();
    }

    function renderHomeAssetGrid(balance, investments, products) {
        const walletCard = document.getElementById('wallet-card');
        const focusBanner = document.getElementById('wallet-focus-banner');
        const depositLabel = document.getElementById('wallet-deposit-label');
        const section = document.getElementById('home-assets-section');
        const grid = document.getElementById('home-asset-grid');
        const pendingBadge = document.getElementById('home-pending-badge');
        const invLink = document.getElementById('home-investments-link');

        const unwatchedInvestments = investments.filter(inv => !inv.watchedToday);
        const activeProductIds = new Set(investments.map(inv => inv.productId));
        const unboughtProducts = products.filter(p => !activeProductIds.has(p.id));

        invLink.style.display = investments.length > 0 ? 'inline-block' : 'none';

        // If no money in wallet and no pending ads to watch, keep wallet highly focused
        if (balance <= 0 && unwatchedInvestments.length === 0) {
            walletCard.classList.add('wallet-card--needs-funds');
            focusBanner.style.display = 'flex';
            if (depositLabel) depositLabel.textContent = '<?= __('Add Money Now') ?>';
            section.style.display = 'none';
            grid.innerHTML = '';
            return;
        }

        walletCard.classList.remove('wallet-card--needs-funds');
        focusBanner.style.display = 'none';
        if (depositLabel) depositLabel.textContent = '<?= __('Deposit') ?>';

        if (unwatchedInvestments.length > 0) {
            pendingBadge.style.display = 'inline-block';
            pendingBadge.textContent = `${unwatchedInvestments.length} Ad${unwatchedInvestments.length > 1 ? 's' : ''} Pending`;
        } else {
            pendingBadge.style.display = 'none';
        }

        // Priority 1: Unwatched active investments. Priority 2: Unbought marketplace products (up to 6).
        const productsToShow = unboughtProducts.slice(0, 6);

        if (unwatchedInvestments.length === 0 && productsToShow.length === 0) {
            // All daily ads completed and all available products already owned
            section.style.display = 'none';
            grid.innerHTML = '';
            return;
        }

        section.style.display = 'block';
        grid.innerHTML = '';

        const playIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 3 20 12 6 21 6 3"/></svg>';
        const clockIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';

        // 1. Render unwatched active investments FIRST
        unwatchedInvestments.forEach(inv => {
            const exp = new Date(inv.expiresAt);
            const now = new Date();
            const daysRemaining = Math.max(0, Math.ceil((exp.getTime() - now.getTime()) / (1000 * 60 * 60 * 24)));
            const dailyReward = Math.floor((inv.purchasePrice * parseFloat(inv.dailyRewardPercent)) / 100);

            const card = document.createElement('article');
            card.className = 'home-asset-card home-asset-card--pending-ad';
            card.innerHTML = `
                <div class="home-asset-media-wrap">
                    <img class="home-asset-media" src="${escapeHtml(inv.imageUrl)}" alt="${escapeHtml(inv.name)}" loading="lazy">
                    <span class="home-asset-badge home-asset-badge--ad" style="display: inline-flex; align-items: center; gap: 4px;">${playIcon} Ad Ready</span>
                    <span class="home-asset-duration-pill">${daysRemaining}d left</span>
                </div>
                <header class="home-asset-header">
                    <h3 class="home-asset-title" title="${escapeHtml(inv.name)}">${escapeHtml(inv.name)}</h3>
                </header>
                <div class="home-asset-specs">
                    <span class="home-asset-chip" style="display: inline-flex; align-items: center; gap: 4px;">${clockIcon} ${inv.adWatchSeconds}s watch</span>
                </div>
                <footer class="home-asset-footer">
                    <div>
                        <span class="home-asset-price-label"><?= __('Daily Yield') ?></span>
                        <span class="home-asset-price" style="color: var(--success);">+${formatRupees(dailyReward)}</span>
                    </div>
                    <button type="button" class="btn-primary home-asset-btn" data-watch-id="${escapeHtml(inv.id)}">${playIcon} <?= __('Watch Ad') ?></button>
                </footer>
            `;
            card.querySelector('[data-watch-id]').addEventListener('click', () => {
                watchAd(inv.id, dailyReward, inv.adWatchSeconds);
            });
            grid.appendChild(card);
        });

        // 2. Render unbought marketplace products AFTER unwatched investments
        productsToShow.forEach(p => {
            const dailyEarn = Math.floor((p.price * parseFloat(p.dailyRewardPercent)) / 100);

            const card = document.createElement('article');
            card.className = 'home-asset-card';
            card.innerHTML = `
                <div class="home-asset-media-wrap">
                    <img class="home-asset-media" src="${escapeHtml(p.imageUrl)}" alt="${escapeHtml(p.name)}" loading="lazy">
                    <span class="home-asset-duration-pill">${p.durationDays}d</span>
                </div>
                <header class="home-asset-header">
                    <h3 class="home-asset-title" title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</h3>
                </header>
                <div class="home-asset-specs">
                    <span class="home-asset-chip home-asset-chip--earn">+${formatRupees(dailyEarn)}/day</span>
                    <span class="home-asset-chip" style="display: inline-flex; align-items: center; gap: 4px;">${clockIcon} ${p.adWatchSeconds}s</span>
                </div>
                <footer class="home-asset-footer">
                    <div>
                        <span class="home-asset-price-label"><?= __('Price') ?></span>
                        <span class="home-asset-price">${formatRupees(p.price)}</span>
                    </div>
                    <button type="button" class="home-asset-btn home-asset-btn--buy" data-buy-id="${escapeHtml(p.id)}"><?= __('Buy') ?></button>
                </footer>
            `;
            card.querySelector('[data-buy-id]').addEventListener('click', () => {
                openHomePurchaseDialog(p);
            });
            grid.appendChild(card);
        });
    }

    function applyHomeData(data) {
        const balData = data.wallet || {};
        currentWalletBalance = balData.balance ?? 0;
        document.getElementById('wallet-balance').innerText = formatRupees(currentWalletBalance);
        document.getElementById('wallet-withdrawable').innerText = formatRupees(balData.withdrawableBalance ?? 0);
        document.getElementById('wallet-deposit-only').innerText = formatRupees(balData.depositBalance ?? 0);

        renderHomeAssetGrid(currentWalletBalance, data.investments || [], data.products || []);
    }

    async function fetchOverview(forceRefresh = false) {
        try {
            const data = await cachedApiRequest('home_data', '/api/user/home-data', {
                ttlMs: 15000,
                forceRefresh,
                onRevalidate: applyHomeData
            });
            applyHomeData(data);
        } catch (err) {
            Toast.show(err.message, 'error');
        }
    }

    // Native dialog close cleanup + Safari light-dismiss fallback
    const purchaseDialog = document.getElementById('home-purchase-dialog');
    purchaseDialog.addEventListener('close', () => {
        purchaseDialog.returnValue = '';
        homePurchaseTarget = null;
    });

    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const isOutsideDialog = (e, dialog) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let pressedOutside = false;
        purchaseDialog.addEventListener('pointerdown', (e) => { pressedOutside = isOutsideDialog(e, purchaseDialog); });
        purchaseDialog.addEventListener('pointerup', (e) => { if (pressedOutside && isOutsideDialog(e, purchaseDialog)) purchaseDialog.close(); });
    }

    document.getElementById('home-purchase-confirm-btn').addEventListener('click', async () => {
        if (!homePurchaseTarget) return;
        const btn = document.getElementById('home-purchase-confirm-btn');
        btn.disabled = true;
        btn.textContent = '<?= __('Processing...') ?>';
        try {
            await apiRequest(`/api/products/buy/${homePurchaseTarget.id}`, { method: 'POST' });
            Toast.show('<?= __('Asset purchased successfully!') ?>');
            purchaseDialog.close();
            await fetchOverview(true);
        } catch (err) {
            Toast.show(err.message, 'error');
        } finally {
            btn.disabled = false;
            btn.textContent = '<?= __('Confirm Purchase') ?>';
        }
    });

    window.onAdRewardClaimed = () => fetchOverview(true);
    window.addEventListener('aeropay:realtime', (e) => {
        const ch = e.detail?.channel;
        if (ch !== 'user' && ch !== 'visibility') return;
        const adModal = document.getElementById('ad-theater');
        if (adModal && adModal.classList.contains('active')) return;
        fetchOverview(true);
    });
    document.addEventListener('DOMContentLoaded', () => fetchOverview(false));
</script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
