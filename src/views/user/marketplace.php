<?php
// src/views/user/marketplace.php - Marketplace View Page
require_once dirname(dirname(dirname(__DIR__))) . '/src/helpers.php';
$user = requireAuth();

$title = __("AeroPay - Marketplace");
$description = __("Invest in high-yield assets to secure daily rewards");
$activePage = "marketplace";

ob_start();
?>
<div class="home-asset-grid" id="products-list">
    <!-- Products dynamically loaded -->
</div>

<!-- Purchase Confirmation Dialog -->
<dialog id="purchase-dialog" class="aeropay-dialog" closedby="any" aria-labelledby="purchase-dialog-title">
    <div style="display: flex; flex-direction: column; gap: 16px;">
        <img id="purchase-dialog-img" src="" alt="" style="width: 100%; aspect-ratio: 16 / 9; object-fit: cover; border-radius: 14px; background: var(--secondary);">
        <div>
            <h1 id="purchase-dialog-title" style="font-size: 1.25rem; font-weight: 800; margin: 0 0 6px 0; color: var(--foreground);"><?= __('Confirm Purchase') ?></h1>
            <p style="font-size: 0.9rem; color: var(--muted); margin: 0; line-height: 1.5;" id="purchase-modal-text"></p>
        </div>
        <form method="dialog" style="display: flex; gap: 10px; margin-top: 4px;">
            <button type="submit" value="cancel" class="btn-secondary" style="flex: 1; padding: 12px 16px;" autofocus><?= __('Cancel') ?></button>
            <button type="button" id="purchase-confirm-btn" class="btn-primary" style="flex: 1; padding: 12px 16px;"><?= __('Confirm Purchase') ?></button>
        </form>
    </div>
</dialog>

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

    let purchaseTargetProduct = null;
    const purchaseDialog = document.getElementById('purchase-dialog');

    function renderProducts(data) {
        const list = document.getElementById('products-list');
        list.innerHTML = '';

        if (!data.products || data.products.length === 0) {
            list.innerHTML = '<div class="glass-card" style="grid-column: 1/-1; text-align: center; padding: 36px; color: var(--muted);"><?= __('No products available right now.') ?></div>';
            return;
        }

        const clockIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';

        data.products.forEach(p => {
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
                    <button type="button" class="home-asset-btn home-asset-btn--buy" data-buy-btn><?= __('Buy') ?></button>
                </footer>
            `;
            card.querySelector('[data-buy-btn]').addEventListener('click', () => openPurchaseModal(p));
            list.appendChild(card);
        });
    }

    async function fetchMarketplace(forceRefresh = false) {
        try {
            const data = await cachedApiRequest('products', '/api/products', {
                ttlMs: 30000,
                forceRefresh,
                onRevalidate: renderProducts
            });
            renderProducts(data);
        } catch (err) {
            Toast.show(err.message, 'error');
        }
    }

    function openPurchaseModal(product) {
        purchaseTargetProduct = product;
        const dailyEarn = Math.floor((product.price * parseFloat(product.dailyRewardPercent)) / 100);
        document.getElementById('purchase-dialog-img').src = product.imageUrl;
        document.getElementById('purchase-dialog-img').alt = product.name;
        document.getElementById('purchase-modal-text').innerHTML = `<?= __('Are you sure you want to purchase the asset "') ?><strong>${escapeHtml(product.name)}</strong><?= __('" for ') ?><strong>${formatRupees(product.price)}</strong>? Watch a ${product.adWatchSeconds}s ad daily for ${product.durationDays} days to earn <strong>${formatRupees(dailyEarn)}/day</strong>.`;
        purchaseDialog.showModal();
    }

    purchaseDialog.addEventListener('close', () => {
        purchaseDialog.returnValue = '';
        purchaseTargetProduct = null;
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

    document.getElementById('purchase-confirm-btn').addEventListener('click', async () => {
        if (!purchaseTargetProduct) return;
        const btn = document.getElementById('purchase-confirm-btn');
        btn.disabled = true;
        btn.textContent = '<?= __('Processing...') ?>';
        try {
            await apiRequest(`/api/products/buy/${purchaseTargetProduct.id}`, { method: 'POST' });
            Toast.show('<?= __('Asset purchased successfully!') ?>');
            purchaseDialog.close();
            window.location.href = '/investments';
        } catch (err) {
            Toast.show(err.message, 'error');
        } finally {
            btn.disabled = false;
            btn.textContent = '<?= __('Confirm Purchase') ?>';
        }
    });

    window.addEventListener('aeropay:realtime', (e) => {
        const ch = e.detail?.channel;
        if (ch !== 'marketplace' && ch !== 'user' && ch !== 'visibility') return;
        fetchMarketplace(true);
    });
    document.addEventListener('DOMContentLoaded', fetchMarketplace);
</script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
