<?php
// src/views/user/partials/ad_player.php - Shared Ad Watch Theater overlay and controller
?>
<!-- Ad Watch Theater Video Overlay -->
<div class="theater-mode" id="ad-theater" style="display: none;">
    <div class="video-container">
        <video id="ad-video-element" controls autoplay style="display: none;"></video>
        <!-- Supports YouTube, Vimeo, Instagram, Facebook, TikTok, Dailymotion, Twitter/X, and any embeddable URL -->
        <iframe id="ad-iframe-element" style="display: none;" allow="autoplay; encrypted-media; fullscreen; picture-in-picture; accelerometer; gyroscope" allowfullscreen referrerpolicy="no-referrer-when-downgrade" sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-presentation" frameborder="0"></iframe>

        <div class="countdown-overlay">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            <span><span id="ad-time-left">120</span>s <?= __('Remaining') ?></span>
        </div>
        <!-- Fallback if iframe/video fails to load -->
        <div id="ad-fallback" style="display: none; text-align: center; padding: 24px;">
            <p style="color: var(--muted); margin-bottom: 12px; font-size: 0.9rem;"><?= __('Video cannot be embedded directly. Watch it in a new tab:') ?></p>
            <a id="ad-fallback-link" href="#" target="_blank" rel="noopener noreferrer" class="btn-primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; text-decoration: none; color: #000;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                <?= __('Watch Video in New Tab') ?>
            </a>
            <p style="color: var(--muted); margin-top: 12px; font-size: 0.75rem;"><?= __('The countdown timer will continue running. Come back to claim your reward once complete.') ?></p>
        </div>
    </div>
    <div class="claim-button-container" id="ad-claim-box" style="display: none;">
        <button type="button" class="btn-primary" id="ad-claim-btn" onclick="claimDailyReward()">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/></svg>
            <?= __('Claim Daily Reward') ?>
        </button>
    </div>
    <button type="button" class="btn-secondary" onclick="closeAdPlayer()" style="margin-top: 16px; padding: 10px 20px;"><?= __('Cancel') ?></button>
</div>

<script>
    let activeInvestmentId = null;
    let activeAdClaimToken = null;
    let adCountdownTimer = null;
    let iframeLoadTimeout = null;

    /**
     * Universal video URL -> embeddable URL converter.
     */
    function getEmbedUrl(url) {
        const originalUrl = url;
        try {
            const u = new URL(url);
            const host = u.hostname.replace('www.', '').replace('m.', '');

            if (host === 'youtube.com' || host === 'youtu.be' || host === 'youtube-nocookie.com') {
                let videoId = null;
                let playlistId = null;

                if (host === 'youtu.be') {
                    videoId = u.pathname.slice(1).split('/')[0].split('?')[0];
                } else if (u.pathname.startsWith('/embed/')) {
                    videoId = u.pathname.split('/embed/')[1]?.split(/[?/]/)[0];
                } else if (u.pathname.startsWith('/shorts/')) {
                    videoId = u.pathname.split('/shorts/')[1]?.split(/[?/]/)[0];
                } else if (u.pathname.startsWith('/live/')) {
                    videoId = u.pathname.split('/live/')[1]?.split(/[?/]/)[0];
                } else if (u.searchParams.has('v')) {
                    videoId = u.searchParams.get('v');
                }

                if (u.searchParams.has('list')) {
                    playlistId = u.searchParams.get('list').trim();
                }

                if (videoId) {
                    videoId = videoId.trim();
                    if (/^[a-zA-Z0-9_-]{10,12}$/.test(videoId)) {
                        const listParam = playlistId ? `&list=${playlistId}` : '';
                        return { type: 'iframe', url: `https://www.youtube-nocookie.com/embed/${videoId}?autoplay=1&rel=0&modestbranding=1${listParam}`, originalUrl };
                    }
                } else if (playlistId) {
                    return { type: 'iframe', url: `https://www.youtube-nocookie.com/embed/videoseries?list=${playlistId}&autoplay=1&rel=0&modestbranding=1`, originalUrl };
                }

                return { type: 'fallback', url: url, originalUrl };
            }

            if (host === 'vimeo.com' || host === 'player.vimeo.com') {
                const vimeoId = u.pathname.match(/\/(\d+)/)?.[1];
                if (vimeoId) {
                    return { type: 'iframe', url: `https://player.vimeo.com/video/${vimeoId.trim()}?autoplay=1`, originalUrl };
                }
                return { type: 'fallback', url: url, originalUrl };
            }

            if (host === 'dailymotion.com' || host === 'dai.ly') {
                let dmId = null;
                if (host === 'dai.ly') {
                    dmId = u.pathname.slice(1).split('?')[0];
                } else {
                    dmId = u.pathname.match(/\/video\/([a-zA-Z0-9]+)/)?.[1];
                    if (!dmId) dmId = u.pathname.match(/\/embed\/video\/([a-zA-Z0-9]+)/)?.[1];
                }
                if (dmId) {
                    return { type: 'iframe', url: `https://www.dailymotion.com/embed/video/${dmId.trim()}?autoplay=1`, originalUrl };
                }
                return { type: 'fallback', url: url, originalUrl };
            }

            if (host === 'instagram.com') {
                const igMatch = u.pathname.match(/\/(reel|p|tv)\/([A-Za-z0-9_-]+)/);
                if (igMatch) {
                    return { type: 'iframe', url: `https://www.instagram.com/${igMatch[1]}/${igMatch[2]}/embed/captioned/`, originalUrl };
                }
                return { type: 'fallback', url: url, originalUrl };
            }

            if (host === 'facebook.com' || host === 'fb.watch' || host === 'fb.com') {
                return { type: 'iframe', url: `https://www.facebook.com/plugins/video.php?href=${encodeURIComponent(url)}&autoplay=true&show_text=false`, originalUrl };
            }

            if (host === 'tiktok.com' || host === 'vm.tiktok.com') {
                const tiktokMatch = u.pathname.match(/\/video\/(\d+)/);
                if (tiktokMatch) {
                    return { type: 'iframe', url: `https://www.tiktok.com/embed/v2/${tiktokMatch[1]}`, originalUrl };
                }
                return { type: 'fallback', url: url, originalUrl };
            }

            if (host === 'twitter.com' || host === 'x.com') {
                return { type: 'iframe', url: `https://twitframe.com/show?url=${encodeURIComponent(url)}`, originalUrl };
            }

            const ext = u.pathname.split('.').pop()?.toLowerCase();
            if (['mp4', 'webm', 'ogg', 'mov', 'm4v', 'avi'].includes(ext)) {
                return { type: 'video', url: url, originalUrl };
            }

            return { type: 'iframe', url: url, originalUrl };
        } catch (e) {
            return { type: 'fallback', url: url, originalUrl: url };
        }
    }

    function showFallbackLink(originalUrl) {
        const iframeEl = document.getElementById('ad-iframe-element');
        const videoEl = document.getElementById('ad-video-element');
        const fallbackEl = document.getElementById('ad-fallback');
        const fallbackLink = document.getElementById('ad-fallback-link');

        iframeEl.style.display = 'none';
        videoEl.style.display = 'none';
        fallbackEl.style.display = 'block';
        fallbackLink.href = originalUrl;
    }

    async function watchAd(investmentId, rewardAmount, seconds) {
        try {
            const data = await apiRequest(`/api/products/ad-url/${investmentId}`);
            activeInvestmentId = investmentId;
            activeAdClaimToken = data.claimToken;

            const theater = document.getElementById('ad-theater');
            const videoEl = document.getElementById('ad-video-element');
            const iframeEl = document.getElementById('ad-iframe-element');
            const claimBox = document.getElementById('ad-claim-box');
            const fallbackEl = document.getElementById('ad-fallback');

            videoEl.style.display = 'none';
            iframeEl.style.display = 'none';
            claimBox.style.display = 'none';
            fallbackEl.style.display = 'none';
            theater.style.display = 'flex';

            clearTimeout(iframeLoadTimeout);

            const url = data.videoUrl;
            const embedInfo = getEmbedUrl(url);

            if (embedInfo.type === 'fallback') {
                showFallbackLink(embedInfo.originalUrl);
            } else if (embedInfo.type === 'iframe') {
                iframeEl.src = embedInfo.url;
                iframeEl.style.display = 'block';

                iframeLoadTimeout = setTimeout(() => {
                    try {
                        const iframeDoc = iframeEl.contentDocument || iframeEl.contentWindow?.document;
                        if (!iframeDoc || !iframeDoc.body || iframeDoc.body.innerHTML === '') {
                            showFallbackLink(embedInfo.originalUrl);
                        }
                    } catch (e) {
                        // Cross-origin iframe loaded successfully
                    }
                }, 8000);

                iframeEl.onerror = () => {
                    clearTimeout(iframeLoadTimeout);
                    showFallbackLink(embedInfo.originalUrl);
                };
            } else {
                videoEl.src = embedInfo.url;
                videoEl.style.display = 'block';
                videoEl.play().catch(() => {
                    showFallbackLink(embedInfo.originalUrl);
                });

                videoEl.onerror = () => {
                    showFallbackLink(embedInfo.originalUrl);
                };
            }

            let timeLeft = Math.max(1, parseInt(seconds, 10) || 10);
            document.getElementById('ad-time-left').innerText = timeLeft;

            clearInterval(adCountdownTimer);
            adCountdownTimer = setInterval(() => {
                timeLeft--;
                document.getElementById('ad-time-left').innerText = Math.max(0, timeLeft);

                if (timeLeft <= 0) {
                    clearInterval(adCountdownTimer);
                    claimBox.style.display = 'block';
                    Toast.show('<?= __('Daily ad watched completely! Click Claim Reward.') ?>', 'success');
                }
            }, 1000);
        } catch (err) {
            Toast.show(err.message, 'error');
        }
    }

    function closeAdPlayer() {
        clearInterval(adCountdownTimer);
        clearTimeout(iframeLoadTimeout);
        document.getElementById('ad-theater').style.display = 'none';
        document.getElementById('ad-video-element').src = '';
        document.getElementById('ad-iframe-element').src = '';
        document.getElementById('ad-fallback').style.display = 'none';
        activeInvestmentId = null;
        activeAdClaimToken = null;
    }

    function startConfettiAnimation() {
        const canvas = document.getElementById('confetti-canvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        canvas.style.display = 'block';

        const particles = [];
        for (let i = 0; i < 150; i++) {
            particles.push({
                x: Math.random() * canvas.width,
                y: Math.random() * canvas.height - canvas.height,
                size: Math.random() * 8 + 4,
                color: `hsl(${Math.random() * 360}, 80%, 60%)`,
                speedX: Math.random() * 4 - 2,
                speedY: Math.random() * 5 + 3,
                rotation: Math.random() * 360
            });
        }

        function update() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            let active = false;
            particles.forEach(p => {
                p.y += p.speedY;
                p.x += p.speedX;
                p.rotation += 2;
                if (p.y < canvas.height) {
                    active = true;
                    ctx.fillStyle = p.color;
                    ctx.save();
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.rotation * Math.PI / 180);
                    ctx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size);
                    ctx.restore();
                }
            });

            if (active) {
                requestAnimationFrame(update);
            } else {
                canvas.style.display = 'none';
            }
        }
        update();
    }

    async function claimDailyReward() {
        if (!activeInvestmentId || !activeAdClaimToken) return;
        const claimBtn = document.getElementById('ad-claim-btn');
        if (claimBtn) claimBtn.disabled = true;

        try {
            await apiRequest(`/api/products/watch/${activeInvestmentId}`, {
                method: 'POST',
                body: { claimToken: activeAdClaimToken }
            });
            closeAdPlayer();
            startConfettiAnimation();
            Toast.show('<?= __('Reward credited to wallet!') ?>', 'success');
            if (typeof window.onAdRewardClaimed === 'function') {
                await window.onAdRewardClaimed();
            }
        } catch (err) {
            Toast.show(err.message, 'error');
        } finally {
            if (claimBtn) claimBtn.disabled = false;
        }
    }
</script>
