<?php
// src/views/admin/dashboard.php - Admin Dashboard statistics
require_once dirname(dirname(dirname(__DIR__))) . '/src/helpers.php';
$user = requireAdmin();
$csrfToken = generateCsrfToken();

$title = __("Dashboard");
$description = __("Lifetime statistics and pending transaction queues");
$activePage = "dashboard";

ob_start();
?>
<div class="admin-stats-grid">
    <div class="glass-card admin-stat-card" id="card-pending-deposits">
        <div class="admin-stat-label"><?= __('Pending Deposits') ?></div>
        <h2 class="admin-stat-value" id="stats-pending-deposits">0</h2>
        <a href="/admin/deposits" class="btn-secondary admin-stat-link"><?= __('Manage Queue') ?></a>
    </div>
    <div class="glass-card admin-stat-card" id="card-pending-withdrawals">
        <div class="admin-stat-label"><?= __('Pending Withdrawals') ?></div>
        <h2 class="admin-stat-value" id="stats-pending-withdrawals">0</h2>
        <a href="/admin/withdrawals" class="btn-secondary admin-stat-link"><?= __('Manage Queue') ?></a>
    </div>
    <div class="glass-card admin-stat-card" id="card-pending-claims">
        <div class="admin-stat-label"><?= __('Pending Bonus Claims') ?></div>
        <h2 class="admin-stat-value" id="stats-pending-claims">0</h2>
        <a href="/admin/claims" class="btn-secondary admin-stat-link"><?= __('Manage Queue') ?></a>
    </div>
</div>

<div class="admin-stats-grid" style="margin-top: 18px;">
    <div class="glass-card admin-stat-card">
        <div class="admin-stat-label"><?= __('Total Approved Deposits') ?></div>
        <h2 class="admin-stat-value" style="color: var(--success);" id="stats-approved-deposits">₹0.00</h2>
    </div>
    <div class="glass-card admin-stat-card">
        <div class="admin-stat-label"><?= __('Total Completed Withdrawals') ?></div>
        <h2 class="admin-stat-value" style="color: var(--destructive);" id="stats-completed-withdrawals">₹0.00</h2>
    </div>
</div>

<script>
    function formatRupees(paise) {
        return '₹' + (paise / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    async function fetchStatistics() {
        try {
            const data = await apiRequest('/api/admin/statistics');
            
            document.getElementById('stats-pending-deposits').innerText = data.pendingDepositsCount;
            document.getElementById('stats-pending-withdrawals').innerText = data.pendingWithdrawalsCount;
            document.getElementById('stats-pending-claims').innerText = data.pendingClaimsCount;
            
            document.getElementById('stats-approved-deposits').innerText = formatRupees(data.totalApprovedDeposits);
            document.getElementById('stats-completed-withdrawals').innerText = formatRupees(data.totalCompletedWithdrawals);

            // Pulse effects
            document.getElementById('card-pending-deposits').classList.toggle('pulse', data.pendingDepositsCount > 0);
            document.getElementById('card-pending-withdrawals').classList.toggle('pulse', data.pendingWithdrawalsCount > 0);
            document.getElementById('card-pending-claims').classList.toggle('pulse', data.pendingClaimsCount > 0);
        } catch (err) {
            Toast.show('<?= __('Failed to fetch statistics') ?>', 'error');
        }
    }

    window.addEventListener('aeropay:realtime', (e) => {
        const ch = e.detail?.channel;
        if (ch === 'admin' || ch === 'visibility') fetchStatistics();
    });
    document.addEventListener('DOMContentLoaded', fetchStatistics);
</script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
