/* app.js - Premium client logic engine for AeroPay and AdminPay */



// Global Toast Notifications
const Toast = {
    container: null,

    init() {
        this.container = document.createElement('div');
        this.container.className = 'toast-container';
        document.body.appendChild(this.container);
    },

    show(message, type = 'success') {
        if (!this.container) this.init();

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        
        const icon = document.createElement('span');
        icon.style.cssText = 'display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;';
        icon.innerHTML = type === 'success'
            ? '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>'
            : '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

        const text = document.createElement('span');
        text.innerText = message;

        toast.appendChild(icon);
        toast.appendChild(text);
        this.container.appendChild(toast);

        // Remove toast after 4 seconds
        setTimeout(() => {
            toast.style.animation = 'toast-slide-in 0.3s ease reverse forwards';
            setTimeout(() => {
                toast.remove();
            }, 300);
        }, 4000);
    }
};

// CSRF Token Provider
let cachedCsrfToken = null;
async function fetchCsrfToken(force = false) {
    if (cachedCsrfToken && !force) {
        return cachedCsrfToken;
    }
    try {
        const res = await fetch('/api/auth/csrf-token', {
            method: 'GET',
            headers: { 'Cache-Control': 'no-cache' }
        });
        if (!res.ok) throw new Error();
        const data = await res.json();
        cachedCsrfToken = data.csrfToken;
        return cachedCsrfToken;
    } catch (e) {
        console.error('Failed to fetch CSRF token');
        return '';
    }
}

// Client-Side Stale-While-Revalidate (SWR) Cache in sessionStorage
const AppCache = {
    prefix: 'aeropay_swr_',

    get(key) {
        try {
            const raw = sessionStorage.getItem(this.prefix + key);
            if (!raw) return null;
            return JSON.parse(raw);
        } catch (e) {
            return null;
        }
    },

    set(key, data) {
        try {
            sessionStorage.setItem(this.prefix + key, JSON.stringify({
                ts: Date.now(),
                data
            }));
        } catch (e) {}
    },

    invalidateAll() {
        try {
            const keysToRemove = [];
            for (let i = 0; i < sessionStorage.length; i++) {
                const k = sessionStorage.key(i);
                if (k && k.startsWith(this.prefix)) keysToRemove.push(k);
            }
            keysToRemove.forEach(k => sessionStorage.removeItem(k));
        } catch (e) {}
    }
};

/**
 * Fetch with Stale-While-Revalidate caching.
 * Returns cached data immediately if available, and silently refreshes in the background when stale.
 */
async function cachedApiRequest(cacheKey, path, options = {}) {
    const ttlMs = options.ttlMs ?? 15000;
    const forceRefresh = options.forceRefresh ?? false;
    const onRevalidate = options.onRevalidate;

    const cached = forceRefresh ? null : AppCache.get(cacheKey);
    if (cached) {
        const isStale = (Date.now() - cached.ts) > ttlMs;
        if (isStale) {
            apiRequest(path).then(fresh => {
                AppCache.set(cacheKey, fresh);
                if (typeof onRevalidate === 'function') onRevalidate(fresh);
            }).catch(() => {});
        }
        return cached.data;
    }

    const fresh = await apiRequest(path);
    AppCache.set(cacheKey, fresh);
    return fresh;
}

// Unified API Request Wrapper
async function apiRequest(path, options = {}) {
    const method = options.method || 'GET';
    const isMutating = ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method);
    const headers = options.headers || {};

    if (isMutating) {
        AppCache.invalidateAll();
        const csrfToken = await fetchCsrfToken();
        if (csrfToken) {
            headers['x-csrf-token'] = csrfToken;
        }
    }

    let body = options.body;
    if (body && !options.isMultipart) {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify(body);
    }

    let response = await fetch(path, {
        method,
        headers,
        body
    });

    // Handle CSRF expiration retry
    if (response.status === 403 && isMutating) {
        const cloned = response.clone();
        const errorData = await cloned.json().catch(() => ({}));
        if (errorData?.error?.code === 'CSRF_TOKEN_INVALID' || errorData?.error?.code === 'CSRF_TOKEN_MISSING') {
            const newToken = await fetchCsrfToken(true);
            headers['x-csrf-token'] = newToken;
            response = await fetch(path, {
                method,
                headers,
                body
            });
        }
    }

    if (!response.ok) {
        let errorData;
        try {
            errorData = await response.json();
        } catch (e) {
            errorData = { error: { message: `Request failed with status ${response.status}` } };
        }

        // Auto-logout on authorization failures
        if (response.status === 401 && window.location.pathname !== '/login') {
            window.location.href = '/login';
            return;
        }

        throw new Error(errorData?.error?.message || 'Request failed');
    }

    const json = await response.json();
    if (window.refreshAdminSidebarDots && isMutating && path.startsWith('/api/admin/')) {
        window.refreshAdminSidebarDots();
    }
    return json;
}

// Swipe Slider Widget
const SwipeSlider = {
    init(sliderId, onSwipeComplete) {
        const container = document.getElementById(sliderId);
        if (!container) return;

        const handle = container.querySelector('.swipe-handle');
        const bg = container.querySelector('.swipe-bg');
        let isDragging = false;
        let startX = 0;
        let maxSlide = container.clientWidth - handle.clientWidth - 8;

        const setPosition = (x) => {
            const currentX = Math.max(0, Math.min(x, maxSlide));
            handle.style.left = `${currentX + 4}px`;
            bg.style.width = `${currentX + 24}px`;
            return currentX;
        };

        const onStart = (e) => {
            isDragging = true;
            startX = (e.type === 'touchstart' ? e.touches[0].clientX : e.clientX) - handle.offsetLeft;
            handle.style.transition = 'none';
            bg.style.transition = 'none';
        };

        const onMove = (e) => {
            if (!isDragging) return;
            const clientX = e.type === 'touchmove' ? e.touches[0].clientX : e.clientX;
            setPosition(clientX - startX);
        };

        const onEnd = () => {
            if (!isDragging) return;
            isDragging = false;
            handle.style.transition = 'left 0.2s ease';
            bg.style.transition = 'width 0.2s ease';

            const currentX = handle.offsetLeft - 4;
            maxSlide = container.clientWidth - handle.clientWidth - 8;
            
            if (currentX >= maxSlide * 0.9) {
                // Completed swipe
                setPosition(maxSlide);
                if (onSwipeComplete) onSwipeComplete();
            } else {
                // Reset slider
                setPosition(0);
            }
        };

        handle.addEventListener('mousedown', onStart);
        handle.addEventListener('touchstart', onStart);
        window.addEventListener('mousemove', onMove);
        window.addEventListener('touchmove', onMove);
        window.addEventListener('mouseup', onEnd);
        window.addEventListener('touchend', onEnd);

        // Reset helper
        this.reset = () => {
            handle.style.transition = 'left 0.2s ease';
            bg.style.transition = 'width 0.2s ease';
            setPosition(0);
        };
    }
};

// Image Magnifier Widget
const ImageMagnifier = {
    init(imageId, magnifierGlassId, scale = 2) {
        const img = document.getElementById(imageId);
        const glass = document.getElementById(magnifierGlassId);
        if (!img || !glass) return;

        const moveMagnifier = (e) => {
            e.preventDefault();
            const pos = getCursorPos(e);
            let x = pos.x;
            let y = pos.y;

            // Boundaries check
            const w = glass.offsetWidth / 2;
            const h = glass.offsetHeight / 2;
            if (x > img.width - w) x = img.width - w;
            if (x < w) x = w;
            if (y > img.height - h) y = img.height - h;
            if (y < h) y = h;

            glass.style.left = `${x - w}px`;
            glass.style.top = `${y - h}px`;

            // Background positioning
            glass.style.backgroundImage = `url('${img.src}')`;
            glass.style.backgroundRepeat = 'no-repeat';
            glass.style.backgroundSize = `${img.width * scale}px ${img.height * scale}px`;
            glass.style.backgroundPosition = `-${(x * scale) - w}px -${(y * scale) - h}px`;
        };

        const getCursorPos = (e) => {
            const rect = img.getBoundingClientRect();
            let x = (e.type.startsWith('touch') ? e.touches[0].clientX : e.clientX) - rect.left;
            let y = (e.type.startsWith('touch') ? e.touches[0].clientY : e.clientY) - rect.top;
            x = x - window.pageXOffset;
            y = y - window.pageYOffset;
            return { x, y };
        };

        const showGlass = () => { glass.style.display = 'block'; };
        const hideGlass = () => { glass.style.display = 'none'; };

        img.addEventListener('mousemove', moveMagnifier);
        img.addEventListener('touchmove', moveMagnifier);
        img.addEventListener('mouseenter', showGlass);
        img.addEventListener('mouseleave', hideGlass);
        img.addEventListener('touchstart', showGlass);
        img.addEventListener('touchend', hideGlass);
    }
};

// Currency Formatter Helper
function formatCurrencyInput(inputElement) {
    if (!inputElement) return;

    inputElement.addEventListener('input', (e) => {
        let value = e.target.value.replace(/[^0-9.]/g, ''); // strip letters
        const parts = value.split('.');
        if (parts.length > 2) {
            value = parts[0] + '.' + parts.slice(1).join('');
        }
        if (parts[1] && parts[1].length > 2) {
            value = parseFloat(value).toFixed(2);
        }
        e.target.value = value;
    });
}

// Language Toggle Handler
function initLanguageToggle() {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; lang=`);
    const lang = parts.length === 2 ? parts.pop().split(';').shift() : 'en';

    document.querySelectorAll('.lang-toggle-btn').forEach(btn => {
        const globeIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>';
        btn.innerHTML = lang === 'en'
            ? `${globeIcon}<span style="font-size: 0.78rem; font-weight: 800;">HI</span>`
            : `${globeIcon}<span style="font-size: 0.78rem; font-weight: 800;">EN</span>`;
        btn.addEventListener('click', () => {
            const newLang = lang === 'en' ? 'hi' : 'en';
            document.cookie = `lang=${newLang}; path=/; max-age=31536000; SameSite=Lax`;
            window.location.reload();
        });
    });
}

// Password Visibility Toggle Handler
function initPasswordToggles() {
    document.querySelectorAll('.password-toggle').forEach(btn => {
        if (btn.dataset.initialized) return;
        btn.dataset.initialized = 'true';
        btn.addEventListener('click', () => {
            const container = btn.closest('.password-container');
            if (!container) return;
            const input = container.querySelector('input');
            if (!input) return;
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            
            // Modern Lucide SVG Icons
            const eyeOpen = `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>`;
            const eyeClosed = `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.52 13.52 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>`;
            
            btn.innerHTML = isPassword ? eyeClosed : eyeOpen;
        });
    });
}

const TopNotice = {
    current: null,
    timer: null,

    show({ title, message = '', reason = '', variant = 'success' }) {
        if (this.current) {
            clearTimeout(this.timer);
            this.current.remove();
            this.current = null;
        }

        const isError = variant === 'error';
        const accent = isError ? '#ef4444' : '#22c55e';
        const bg = document.documentElement.classList.contains('dark')
            ? 'rgba(18, 18, 22, 0.96)'
            : 'rgba(255, 255, 255, 0.97)';

        const el = document.createElement('div');
        el.setAttribute('role', 'status');
        el.style.cssText = [
            'position: fixed',
            'top: calc(env(safe-area-inset-top, 0px) + 12px)',
            'left: 50%',
            'transform: translate(-50%, -18px)',
            'opacity: 0',
            'width: min(92vw, 420px)',
            `background: ${bg}`,
            'color: var(--foreground, #111827)',
            `border: 1px solid ${isError ? 'rgba(239, 68, 68, 0.35)' : 'rgba(34, 197, 94, 0.35)'}`,
            `border-left: 4px solid ${accent}`,
            'border-radius: 14px',
            'padding: 12px 14px',
            'box-shadow: 0 14px 34px rgba(0, 0, 0, 0.22)',
            'backdrop-filter: blur(12px)',
            'z-index: 9999',
            'transition: transform 0.24s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.24s ease',
            'touch-action: none',
            'user-select: none',
            'cursor: grab'
        ].join(';');

        const row = document.createElement('div');
        row.style.cssText = 'display: flex; align-items: flex-start; gap: 10px;';

        const icon = document.createElement('div');
        icon.style.cssText = `width: 24px; height: 24px; border-radius: 50%; background: ${isError ? 'rgba(239,68,68,0.14)' : 'rgba(34,197,94,0.14)'}; color: ${accent}; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px;`;
        icon.innerHTML = isError
            ? '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>'
            : '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';

        const body = document.createElement('div');
        body.style.cssText = 'flex: 1; min-width: 0;';

        const titleEl = document.createElement('div');
        titleEl.style.cssText = 'font-weight: 700; font-size: 0.88rem; line-height: 1.25;';
        titleEl.textContent = title;
        body.appendChild(titleEl);

        if (message) {
            const msgEl = document.createElement('div');
            msgEl.style.cssText = 'font-size: 0.78rem; color: var(--muted, #6b7280); margin-top: 2px; line-height: 1.35;';
            msgEl.textContent = message;
            body.appendChild(msgEl);
        }

        if (reason) {
            const reasonEl = document.createElement('div');
            reasonEl.style.cssText = 'margin-top: 6px; padding: 6px 8px; border-radius: 8px; background: rgba(239, 68, 68, 0.08); color: var(--foreground, #111827); font-size: 0.76rem; line-height: 1.35; word-break: break-word;';
            const label = document.createElement('strong');
            label.textContent = 'Admin note: ';
            reasonEl.appendChild(label);
            reasonEl.appendChild(document.createTextNode(reason));
            body.appendChild(reasonEl);
        }

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.setAttribute('aria-label', 'Close notification');
        closeBtn.style.cssText = 'background: none; border: none; color: var(--muted, #6b7280); cursor: pointer; padding: 2px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;';
        closeBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

        row.appendChild(icon);
        row.appendChild(body);
        row.appendChild(closeBtn);
        el.appendChild(row);
        document.body.appendChild(el);
        this.current = el;

        const dismiss = (dx = 0, dy = -28) => {
            if (!el.parentNode) return;
            clearTimeout(this.timer);
            el.style.transition = 'transform 0.2s ease, opacity 0.2s ease';
            el.style.transform = `translate(calc(-50% + ${dx}px), ${dy}px)`;
            el.style.opacity = '0';
            setTimeout(() => {
                el.remove();
                if (this.current === el) this.current = null;
            }, 210);
        };

        closeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            dismiss(0, -28);
        });

        let startX = 0;
        let startY = 0;
        let dx = 0;
        let dy = 0;
        let dragging = false;

        const onStart = (x, y) => {
            startX = x;
            startY = y;
            dx = 0;
            dy = 0;
            dragging = true;
            clearTimeout(this.timer);
            el.style.transition = 'none';
        };

        const onMove = (x, y) => {
            if (!dragging) return;
            dx = x - startX;
            dy = Math.min(20, y - startY);
            const dist = Math.max(Math.abs(dx) / 140, Math.max(0, -dy) / 70);
            el.style.transform = `translate(calc(-50% + ${dx}px), ${dy}px)`;
            el.style.opacity = String(Math.max(0.2, 1 - dist * 0.75));
        };

        const onEnd = () => {
            if (!dragging) return;
            dragging = false;
            if (dy < -32 || Math.abs(dx) > 65) {
                dismiss(Math.abs(dx) > 65 ? (dx > 0 ? 160 : -160) : 0, dy < -32 ? -60 : 0);
            } else {
                el.style.transition = 'transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.22s ease';
                el.style.transform = 'translate(-50%, 0)';
                el.style.opacity = '1';
                this.timer = setTimeout(() => dismiss(0, -28), 9000);
            }
        };

        el.addEventListener('touchstart', (e) => {
            if (e.touches[0]) onStart(e.touches[0].clientX, e.touches[0].clientY);
        }, { passive: true });
        el.addEventListener('touchmove', (e) => {
            if (e.touches[0]) onMove(e.touches[0].clientX, e.touches[0].clientY);
        }, { passive: true });
        el.addEventListener('touchend', onEnd);
        el.addEventListener('pointerdown', (e) => {
            if (e.pointerType === 'mouse' && e.button === 0 && !e.target.closest('button')) {
                onStart(e.clientX, e.clientY);
                el.setPointerCapture(e.pointerId);
            }
        });
        el.addEventListener('pointermove', (e) => {
            if (e.pointerType === 'mouse' && dragging) onMove(e.clientX, e.clientY);
        });
        el.addEventListener('pointerup', (e) => {
            if (e.pointerType === 'mouse') onEnd();
        });

        requestAnimationFrame(() => {
            el.style.transform = 'translate(-50%, 0)';
            el.style.opacity = '1';
        });

        this.timer = setTimeout(() => dismiss(0, -28), 10000);
    }
};

function showWalletNotice(data, extraCount = 0) {
    if (!data || !data.type) return;
    const amountText = data.amount
        ? `₹${(Number(data.amount) / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
        : '';
    const notices = {
        deposit_approved: {
            title: 'Deposit Approved',
            message: amountText ? `${amountText} added to your wallet balance.` : 'Your wallet balance has been updated.',
            variant: 'success'
        },
        deposit_rejected: {
            title: 'Deposit Rejected',
            message: 'Your deposit request was not approved.',
            variant: 'error'
        },
        withdrawal_completed: {
            title: 'Withdrawal Completed',
            message: 'Your withdrawal request has been processed.',
            variant: 'success'
        },
        withdrawal_rejected: {
            title: 'Withdrawal Rejected',
            message: amountText ? `${amountText} has been returned to your wallet.` : 'Funds have been returned to your wallet.',
            variant: 'error'
        },
        bonus_approved: {
            title: 'Referral Bonus Approved',
            message: amountText ? `${amountText} credited to your wallet.` : 'Your referral bonus has been credited.',
            variant: 'success'
        },
        bonus_rejected: {
            title: 'Referral Bonus Rejected',
            message: 'Your referral bonus claim was rejected.',
            variant: 'error'
        }
    };
    const cfg = notices[data.type];
    if (!cfg) return;
    const suffix = extraCount > 0 ? ` (+${extraCount} more in History)` : '';
    TopNotice.show({
        ...cfg,
        message: `${cfg.message}${suffix}`,
        reason: data.reason || ''
    });
}

async function checkUnseenNotifications() {
    const cfg = window.AEROPAY_PUSHER;
    if (!cfg || !cfg.userId || cfg.isAdmin) return;
    try {
        const res = await apiRequest('/api/user/notifications/unseen');
        const list = res?.notifications || [];
        if (list.length === 0) return;

        showWalletNotice(list[0], list.length - 1);
        const ids = list.map(n => n.id).filter(Boolean);
        if (ids.length > 0) {
            apiRequest('/api/user/notifications/seen', {
                method: 'POST',
                body: { ids }
            }).catch(() => {});
        }
    } catch (e) {}
}

function initRealtimePusher() {
    const cfg = window.AEROPAY_PUSHER;
    if (!cfg || !cfg.key || typeof Pusher === 'undefined') return;

    const pusher = new Pusher(cfg.key, {
        cluster: cfg.cluster || 'ap2',
        forceTLS: true
    });

    const emitRealtime = (channel, event, payload) => {
        AppCache.invalidateAll();
        window.dispatchEvent(new CustomEvent('aeropay:realtime', {
            detail: { channel, event, ...(payload || {}) }
        }));
    };

    if (cfg.userId) {
        const userChannel = pusher.subscribe(`user-${cfg.userId}`);
        userChannel.bind('wallet-updated', (data) => {
            showWalletNotice(data);
            if (data && data.notificationId) {
                apiRequest('/api/user/notifications/seen', {
                    method: 'POST',
                    body: { ids: [data.notificationId] }
                }).catch(() => {});
            }
            emitRealtime('user', 'wallet-updated', data);
        });
    }

    const marketChannel = pusher.subscribe('marketplace');
    marketChannel.bind('products-updated', (data) => {
        emitRealtime('marketplace', 'products-updated', data);
    });

    if (cfg.isAdmin) {
        const adminChannel = pusher.subscribe('admin-updates');
        adminChannel.bind('queue-updated', (data) => {
            const adminMessages = {
                new_deposit: 'New deposit request received.',
                new_withdrawal: 'New withdrawal request received.',
                new_claim: 'New referral bonus claim received.'
            };
            if (data && data.type && adminMessages[data.type]) {
                Toast.show(adminMessages[data.type], 'info');
            }
            emitRealtime('admin', 'queue-updated', data);
        });
    }
}

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
        window.dispatchEvent(new CustomEvent('aeropay:realtime', {
            detail: { channel: 'visibility', event: 'tab-focused' }
        }));
    }
});

function initInstallPrompt() {
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    if (isStandalone) return;

    try {
        const dismissedAt = Number(localStorage.getItem('aeropay_install_dismissed_at') || '0');
        if (dismissedAt && (Date.now() - dismissedAt) < 3 * 24 * 60 * 60 * 1000) {
            return;
        }
    } catch (e) {}

    let deferredPrompt = null;

    const showPopup = (isIos) => {
        if (document.getElementById('aeropay-install-popup')) return;

        const isDark = document.documentElement.classList.contains('dark');
        const wrap = document.createElement('div');
        wrap.id = 'aeropay-install-popup';
        wrap.style.cssText = [
            'position: fixed',
            'bottom: calc(env(safe-area-inset-bottom, 0px) + 76px)',
            'left: 50%',
            'transform: translate(-50%, 16px)',
            'opacity: 0',
            'width: min(92vw, 400px)',
            `background: ${isDark ? 'rgba(20, 20, 25, 0.97)' : 'rgba(255, 255, 255, 0.98)'}`,
            'color: var(--foreground, #111827)',
            'border: 1px solid var(--border, rgba(0,0,0,0.1))',
            'border-radius: 16px',
            'padding: 14px',
            'box-shadow: 0 14px 36px rgba(0, 0, 0, 0.2)',
            'backdrop-filter: blur(12px)',
            'z-index: 9998',
            'transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.25s ease'
        ].join(';');

        wrap.innerHTML = `
            <div style="display: flex; align-items: center; gap: 12px;">
                <img src="/images/aeropay-logo.png" alt="AeroPay" style="width: 40px; height: 40px; border-radius: 10px; object-fit: contain; flex-shrink: 0;">
                <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 800; font-size: 0.92rem; line-height: 1.2;">Install AeroPay App</div>
                    <div style="font-size: 0.78rem; color: var(--muted, #6b7280); margin-top: 2px; line-height: 1.35;">
                        ${isIos ? 'Tap Share and select "Add to Home Screen" for quick access.' : 'Install for faster access & instant real-time alerts.'}
                    </div>
                </div>
                <button type="button" id="aeropay-install-close" aria-label="Dismiss" style="background: none; border: none; color: var(--muted, #6b7280); cursor: pointer; padding: 4px; display: inline-flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
            ${isIos ? '' : `
            <div style="display: flex; gap: 8px; margin-top: 12px;">
                <button type="button" id="aeropay-install-later" class="btn-secondary" style="flex: 1; padding: 8px 12px; font-size: 0.82rem;">Not Now</button>
                <button type="button" id="aeropay-install-btn" class="btn-primary" style="flex: 1; padding: 8px 12px; font-size: 0.82rem; color: #000000;">Install App</button>
            </div>
            `}
        `;

        document.body.appendChild(wrap);
        requestAnimationFrame(() => {
            wrap.style.transform = 'translate(-50%, 0)';
            wrap.style.opacity = '1';
        });

        const dismiss = () => {
            try { localStorage.setItem('aeropay_install_dismissed_at', String(Date.now())); } catch (e) {}
            wrap.style.transform = 'translate(-50%, 16px)';
            wrap.style.opacity = '0';
            setTimeout(() => wrap.remove(), 240);
        };

        wrap.querySelector('#aeropay-install-close')?.addEventListener('click', dismiss);
        wrap.querySelector('#aeropay-install-later')?.addEventListener('click', dismiss);
        wrap.querySelector('#aeropay-install-btn')?.addEventListener('click', async () => {
            if (!deferredPrompt) return dismiss();
            deferredPrompt.prompt();
            try { await deferredPrompt.userChoice; } catch (e) {}
            deferredPrompt = null;
            wrap.remove();
        });
    };

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        setTimeout(() => showPopup(false), 1200);
    });

    const isIos = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    const isSafari = /^((?!chrome|android|crios|fxios).)*safari/i.test(navigator.userAgent);
    if (isIos && isSafari) {
        setTimeout(() => showPopup(true), 1500);
    }
}

// Initializer
document.addEventListener('DOMContentLoaded', () => {
    Toast.init();
    initPasswordToggles();
    initLanguageToggle();
    initRealtimePusher();
    checkUnseenNotifications();
    initInstallPrompt();
    
    // Register Service Worker for PWA
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js')
                .then(reg => console.log('Service Worker registered successfully:', reg.scope))
                .catch(err => console.log('Service Worker registration failed:', err));
        });
    }
});
