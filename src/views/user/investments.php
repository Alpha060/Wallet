<?php
// src/views/user/investments.php - My Investments (Assets) Page
require_once dirname(dirname(dirname(__DIR__))) . '/src/helpers.php';
$user = requireAuth();

$title = __("AeroPay - My Investments");
$description = __("Manage active yield contracts and watch daily ads to get your returns");
$activePage = "investments";

ob_start();
?>

<div class="home-asset-grid" id="investments-list">
    <!-- Investments dynamically loaded -->
</div>

<?php require __DIR__ . '/partials/ad_player.php'; ?>

<script>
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

    function renderInvestments(data) {
        const list = document.getElementById('investments-list');
        list.innerHTML = '';

        if (!data.investments || data.investments.length === 0) {
            list.innerHTML = '<div class="glass-card" style="grid-column: 1/-1; text-align: center; padding: 40px; color: var(--muted);"><?= __('You do not have any active investment contracts. Buy yield assets from the Marketplace to get started.') ?></div>';
            return;
        }

        const playIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 3 20 12 6 21 6 3"/></svg>';
        const checkIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
        const clockIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';

        data.investments.forEach(inv => {
            const exp = new Date(inv.expiresAt);
            const now = new Date();
            const daysRemaining = Math.max(0, Math.ceil((exp.getTime() - now.getTime()) / (1000 * 60 * 60 * 24)));
            const dailyReward = Math.floor((inv.purchasePrice * parseFloat(inv.dailyRewardPercent)) / 100);

            const card = document.createElement('article');
            card.className = `home-asset-card ${inv.watchedToday ? '' : 'home-asset-card--pending-ad'}`;
            card.innerHTML = `
                <div class="home-asset-media-wrap">
                    <img class="home-asset-media" src="${escapeHtml(inv.imageUrl)}" alt="${escapeHtml(inv.name)}" loading="lazy">
                    ${inv.watchedToday
                        ? `<span class="home-asset-badge" style="display: inline-flex; align-items: center; gap: 4px;">${checkIcon} <?= __('Done') ?></span>`
                        : `<span class="home-asset-badge home-asset-badge--ad" style="display: inline-flex; align-items: center; gap: 4px;">${playIcon} Ad Ready</span>`
                    }
                    <span class="home-asset-duration-pill">${daysRemaining}d left</span>
                </div>
                <header class="home-asset-header">
                    <h3 class="home-asset-title" title="${escapeHtml(inv.name)}">${escapeHtml(inv.name)}</h3>
                </header>
                <div class="home-asset-specs">
                    <span class="home-asset-chip home-asset-chip--earn">+${formatRupees(dailyReward)}/day</span>
                    <span class="home-asset-chip" style="display: inline-flex; align-items: center; gap: 4px;">${clockIcon} ${inv.adWatchSeconds}s</span>
                </div>
                <footer class="home-asset-footer home-asset-footer--stacked">
                    <div class="home-asset-btn-row">
                        ${inv.watchedToday
                            ? `<button type="button" class="btn-secondary home-asset-btn" style="flex: 1; border-color: var(--success); color: var(--success); cursor: default;" disabled>${checkIcon} <?= __('Completed') ?></button>`
                            : `<button type="button" class="btn-primary home-asset-btn" style="flex: 1;" data-watch-btn>${playIcon} <?= __('Watch Ad') ?></button>`
                        }
                        <button type="button" class="btn-destructive home-asset-btn home-asset-btn--exit" data-exit-btn title="<?= __('Exit') ?>"><?= __('Exit') ?></button>
                    </div>
                </footer>
            `;

            const watchBtn = card.querySelector('[data-watch-btn]');
            if (watchBtn) {
                watchBtn.addEventListener('click', () => watchAd(inv.id, dailyReward, inv.adWatchSeconds));
            }
            const earnedRewards = parseInt(inv.earnedRewards || 0, 10);
            card.querySelector('[data-exit-btn]').addEventListener('click', () => exitInvestmentEarly(inv.id, inv.name, inv.purchasePrice, earnedRewards));
            list.appendChild(card);
        });
    }

    async function fetchInvestments(forceRefresh = false) {
        try {
            const data = await cachedApiRequest('my_investments', '/api/products/my-investments', {
                ttlMs: 15000,
                forceRefresh,
                onRevalidate: renderInvestments
            });
            renderInvestments(data);
        } catch (err) {
            Toast.show(err.message, 'error');
        }
    }

    async function exitInvestmentEarly(id, name, price, earnedRewards = 0) {
        const netRefund = Math.max(0, price - earnedRewards);
        const msg = earnedRewards > 0
            ? `<?= __('Terminate "') ?>${name}<?= __('" contract early?') ?>\n\n<?= __('Purchase Price:') ?> ${formatRupees(price)}\n<?= __('Rewards Earned (Deducted):') ?> -${formatRupees(earnedRewards)}\n<?= __('Net Refund:') ?> ${formatRupees(netRefund)}`
            : `<?= __('Are you sure you want to terminate "') ?>${name}<?= __('" contract early? Your initial purchase principal of ') ?>${formatRupees(netRefund)}<?= __(' will be immediately refunded to your wallet balance.') ?>`;

        const confirmExit = confirm(msg);
        if (!confirmExit) return;

        try {
            const res = await apiRequest(`/api/products/sell/${id}`, { method: 'POST' });
            Toast.show(`<?= __('Contract exited. Refunded:') ?> ${formatRupees(res.refundAmount ?? netRefund)}`);
            fetchInvestments(true);
        } catch (err) {
            Toast.show(err.message, 'error');
        }
    }

    window.onAdRewardClaimed = () => fetchInvestments(true);
    window.addEventListener('aeropay:realtime', (e) => {
        const ch = e.detail?.channel;
        if (ch !== 'user' && ch !== 'visibility') return;
        const adModal = document.getElementById('ad-theater');
        if (adModal && adModal.classList.contains('active')) return;
        fetchInvestments(true);
    });
    document.addEventListener('DOMContentLoaded', () => fetchInvestments(false));
</script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
