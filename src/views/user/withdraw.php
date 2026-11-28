<?php
// src/views/user/withdraw.php - Withdraw Funds Page
require_once dirname(dirname(dirname(__DIR__))) . '/src/helpers.php';
$user = requireAuth();

$title = __("AeroPay - Withdraw Funds");
$description = __("Cash out your balance to bank or UPI");
$activePage = "withdraw";

ob_start();
?>

<div class="glass-panel" style="padding: 36px; max-width: 600px; border: 1px solid var(--border);">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 18px;">
        <div style="padding: 14px; border-radius: var(--radius-sm); background: var(--success-glow); border: 1px solid rgba(52, 211, 153, 0.25);">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--muted);"><?= __('Withdrawable (Earned)') ?></div>
            <div style="font-size: 1.25rem; font-weight: 800; color: var(--success); margin-top: 4px;" id="withdraw-available-balance">₹0.00</div>
        </div>
        <div style="padding: 14px; border-radius: var(--radius-sm); background: var(--secondary); border: 1px solid var(--border);">
            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--muted);"><?= __('Deposit Only (Locked)') ?></div>
            <div style="font-size: 1.25rem; font-weight: 800; color: var(--foreground); margin-top: 4px;" id="withdraw-deposit-balance">₹0.00</div>
        </div>
    </div>
    <p style="font-size: 0.78rem; color: var(--muted); margin: 0 0 20px 0; line-height: 1.45;">
        <?= __('Total Wallet:') ?> <strong id="withdraw-total-balance" style="color: var(--foreground);">₹0.00</strong> · <?= __('Only earned rewards and referral bonuses can be withdrawn. Deposited funds can be used to buy assets.') ?>
    </p>

    <div id="withdrawal-referral-warning" style="display: none; background: var(--destructive-glow); border: 1px solid rgba(239, 68, 68, 0.15); color: var(--destructive); padding: 16px; border-radius: var(--radius-sm); margin-bottom: 24px; font-size: 0.85rem; font-weight: 600;">
        <!-- Display referral limits warnings -->
    </div>

    <form id="withdrawal-form">
        <div class="form-group">
            <label class="form-label"><?= __('Withdrawal Amount (Rupees)') ?></label>
            <input class="form-input" type="text" id="withdraw-amount-input" name="amount" placeholder="e.g. 500" required>
        </div>

        <div class="form-group">
            <label class="form-label"><?= __('Payment Type') ?></label>
            <div style="display: flex; gap: 12px; margin-bottom: 16px;">
                <label style="flex: 1; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 12px; display: flex; align-items: center; gap: 8px; cursor: pointer; color: var(--foreground);">
                    <input type="radio" name="withdrawMethod" value="upi" checked onclick="toggleWithdrawMethod('upi')"> <?= __('UPI') ?>
                </label>
                <label style="flex: 1; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 12px; display: flex; align-items: center; gap: 8px; cursor: pointer; color: var(--foreground);">
                    <input type="radio" name="withdrawMethod" value="bank" onclick="toggleWithdrawMethod('bank')"> <?= __('Bank Account') ?>
                </label>
            </div>
        </div>

        <!-- UPI Field -->
        <div id="withdraw-upi-fields" class="form-group">
            <label class="form-label"><?= __('UPI ID') ?></label>
            <input class="form-input" type="text" id="withdraw-upi-id" placeholder="yourname@bank">
        </div>

        <!-- Bank Fields -->
        <div id="withdraw-bank-fields" style="display: none;">
            <div class="form-group">
                <label class="form-label"><?= __('Account Holder Name') ?></label>
                <input class="form-input" type="text" id="withdraw-acc-name" placeholder="John Doe">
            </div>
            <div class="form-group">
                <label class="form-label"><?= __('Account Number') ?></label>
                <input class="form-input" type="text" id="withdraw-acc-num" placeholder="1234567890">
            </div>
            <div class="form-group">
                <label class="form-label"><?= __('IFSC Code') ?></label>
                <input class="form-input" type="text" id="withdraw-ifsc" placeholder="ABCD0123456">
            </div>
        </div>

        <div style="margin-top: 32px;">
            <label class="form-label" style="text-align: center; margin-bottom: 12px; display: block;"><?= __('Swipe to confirm withdrawal') ?></label>
            <div class="swipe-container" id="withdraw-swipe">
                <div class="swipe-bg"></div>
                <div class="swipe-text"><?= __('Swipe Right to Cashout') ?></div>
                <div class="swipe-handle" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    // Formatters
    function formatRupees(paise) {
        return '₹' + (paise / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Format currency amount input automatically
    formatCurrencyInput(document.getElementById('withdraw-amount-input'));

    async function fetchWithdrawalDetails() {
        try {
            const [balData, refStats, payment] = await Promise.all([
                apiRequest('/api/wallet/balance'),
                apiRequest('/api/referrals/stats'),
                apiRequest('/api/auth/payment-details')
            ]);
            document.getElementById('withdraw-available-balance').innerText = formatRupees(balData.withdrawableBalance ?? 0);
            document.getElementById('withdraw-available-balance').setAttribute('data-raw', balData.withdrawableBalance ?? 0);
            document.getElementById('withdraw-deposit-balance').innerText = formatRupees(balData.depositBalance ?? 0);
            document.getElementById('withdraw-total-balance').innerText = formatRupees(balData.balance ?? 0);

            // Fetch limits/referral limits
            const warningDiv = document.getElementById('withdrawal-referral-warning');
            
            if (refStats.confirmedReferrals < refStats.requiredReferrals) {
                const needed = refStats.requiredReferrals - refStats.confirmedReferrals;
                const warnIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; margin-top: 2px;" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>';
                const msg = `<?= __('Requirement: You must invite %s friends with active deposits to unlock withdrawals. You currently have %s (%s remaining).') ?>`.replace('%s', refStats.requiredReferrals).replace('%s', refStats.confirmedReferrals).replace('%s', needed);
                warningDiv.innerHTML = `<span style="display: flex; align-items: flex-start; gap: 8px;">${warnIcon}<span></span></span>`;
                warningDiv.querySelector('span > span').textContent = msg;
                warningDiv.style.display = 'block';
            } else {
                warningDiv.style.display = 'none';
            }

            // Autoload saved settings
            if (payment.savedUpiId) {
                document.getElementById('withdraw-upi-id').value = payment.savedUpiId;
            }
            if (payment.savedBankDetails) {
                document.getElementById('withdraw-acc-name').value = payment.savedBankDetails.accountName || '';
                document.getElementById('withdraw-acc-num').value = payment.savedBankDetails.accountNumber || '';
                document.getElementById('withdraw-ifsc').value = payment.savedBankDetails.ifscCode || '';
            }
            if (payment.preferredPaymentMethod) {
                const radio = document.querySelector(`input[name="withdrawMethod"][value="${payment.preferredPaymentMethod}"]`);
                if (radio) {
                    radio.checked = true;
                    toggleWithdrawMethod(payment.preferredPaymentMethod);
                }
            }
        } catch (err) {}
    }

    function toggleWithdrawMethod(method) {
        document.getElementById('withdraw-upi-fields').style.display = method === 'upi' ? 'block' : 'none';
        document.getElementById('withdraw-bank-fields').style.display = method === 'bank' ? 'block' : 'none';
    }

    // Initialize swipe to withdraw
    SwipeSlider.init('withdraw-swipe', async () => {
        const amount = parseFloat(document.getElementById('withdraw-amount-input').value);
        if (isNaN(amount) || amount <= 0) {
            Toast.show('<?= __('Please enter a valid amount') ?>', 'error');
            SwipeSlider.reset();
            return;
        }
        const amountPaise = Math.round(amount * 100);
        const maxWithdrawable = parseInt(document.getElementById('withdraw-available-balance').getAttribute('data-raw') || '0', 10);
        if (amountPaise > maxWithdrawable) {
            Toast.show(`<?= __('Only earned balance can be withdrawn. Available:') ?> ${formatRupees(maxWithdrawable)}`, 'error');
            SwipeSlider.reset();
            return;
        }

        const method = document.querySelector('input[name="withdrawMethod"]:checked').value;
        let bankDetails = {};

        if (method === 'upi') {
            const upiVal = document.getElementById('withdraw-upi-id').value.trim();
            if (!upiVal) {
                Toast.show('<?= __('UPI ID is required') ?>', 'error');
                SwipeSlider.reset();
                return;
            }
            bankDetails = { upiId: upiVal };
        } else {
            const name = document.getElementById('withdraw-acc-name').value.trim();
            const num = document.getElementById('withdraw-acc-num').value.trim();
            const ifsc = document.getElementById('withdraw-ifsc').value.trim().toUpperCase();

            if (!name || !num || !ifsc) {
                Toast.show('<?= __('All bank account details are required') ?>', 'error');
                SwipeSlider.reset();
                return;
            }
            bankDetails = { accountName: name, accountNumber: num, ifscCode: ifsc };
        }

        try {
            await apiRequest('/api/withdrawals/create', {
                method: 'POST',
                body: {
                    amount: Math.round(amount * 100),
                    bankDetails
                }
            });

            Toast.show('<?= __('Withdrawal request submitted successfully!') ?>');
            document.getElementById('withdraw-amount-input').value = '';
            SwipeSlider.reset();
            window.location.href = '/dashboard';
        } catch (err) {
            Toast.show(err.message, 'error');
            SwipeSlider.reset();
        }
    });

    window.addEventListener('aeropay:realtime', (e) => {
        const ch = e.detail?.channel;
        if (ch === 'user' || ch === 'visibility') fetchWithdrawalDetails();
    });
    document.addEventListener('DOMContentLoaded', fetchWithdrawalDetails);
</script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
