    </main>

    <footer class="site-footer">
        <div class="container">
            <!-- Main row: brand · links · stats -->
            <div class="footer-main">
                <span class="footer-brand"><?php echo e(t('site_title')); ?></span>
                <nav class="footer-nav">
                    <a href="<?php echo APP_URL; ?>/"><?php echo e(t('home')); ?></a>
                    <a href="<?php echo APP_URL; ?>/about">About</a>
                    <a href="<?php echo APP_URL; ?>/faq">FAQ</a>
                    <a href="<?php echo APP_URL; ?>/contact">Contact</a>
                    <a href="<?php echo APP_URL; ?>/privacy">Privacy</a>
                    <a href="<?php echo APP_URL; ?>/terms">Terms</a>
                    <a href="<?php echo APP_URL; ?>/report-error">Report Error</a>
                </nav>
                <div class="footer-stats-inline">
                    <span><?php echo getCountryCount(); ?> countries</span>
                </div>
            </div>

            <!-- Bottom row: disclaimer · copyright -->
            <div class="footer-bottom">
                <span>⚠️ <?php echo e(t('footer_disclaimer')); ?></span>
                <span class="footer-copy">&copy; <?php echo date('Y'); ?> Arrival Cards. All rights reserved.</span>
            </div>

            <!-- Bottom bar: version · traffic counter · project link -->
            <?php
            require_once __DIR__ . '/traffic_counter.php';
            trafficTrackPageView();
            $appVersion = defined('APP_VERSION') ? APP_VERSION : getenv('APP_VERSION');
            $appVersion = ltrim(trim((string)$appVersion), 'vV') ?: '1.0.0';
            ?>
            <div class="footer-meta">
                <span class="footer-version">v<?php echo e($appVersion); ?></span>
                <div id="traffic-counter" data-url="<?php echo APP_URL; ?>/traffic/pulse" aria-live="polite">
                    <span class="traffic-online">
                        <span class="traffic-dot" aria-hidden="true"></span>
                        <strong data-traffic="online">–</strong> online now
                    </span>
                    <span><strong data-traffic="visitors_today">–</strong> visitors today</span>
                    <span><strong data-traffic="visits_today">–</strong> page views today</span>
                    <span><strong data-traffic="visits_total">–</strong> total page views</span>
                </div>
                <a href="https://shmarlo.com" target="_blank" rel="noopener noreferrer">Shmarlo SDA Project</a>
            </div>
        </div>
    </footer>
    <style>
        .footer-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem 1.25rem; margin-top: 0.45rem; font-size: 0.75rem; color: rgba(255,255,255,0.6); }
        .footer-meta a { color: rgba(255,255,255,0.7); text-decoration: none; }
        .footer-meta a:hover { color: white; }
        #traffic-counter { display: flex; flex-wrap: wrap; align-items: center; gap: 0.25rem 1.25rem; font-size: 0.75rem; color: rgba(255,255,255,0.6); }
        #traffic-counter strong { color: rgba(255,255,255,0.9); }
        #traffic-counter .traffic-online { display: inline-flex; align-items: center; gap: 0.375rem; }
        #traffic-counter .traffic-dot { position: relative; width: 8px; height: 8px; border-radius: 50%; background: #22c55e; }
        #traffic-counter .traffic-dot::after { content: ""; position: absolute; inset: 0; border-radius: 50%; background: #4ade80; opacity: 0.75; animation: traffic-ping 1s cubic-bezier(0, 0, 0.2, 1) infinite; }
        @keyframes traffic-ping { 75%, 100% { transform: scale(2); opacity: 0; } }
        @media (prefers-reduced-motion: reduce) { #traffic-counter .traffic-dot::after { animation: none; } }
    </style>
    <script src="/assets/js/traffic-counter.js" defer></script>
    
    <!-- Floating Callback Button (hidden on the callback page itself) -->
    <?php if (basename($_SERVER['PHP_SELF']) !== 'request-callback.php'): ?>
    <a href="<?php echo APP_URL; ?>/request-callback.php" class="callback-fab" aria-label="Talk to a visa agent">
        <span class="callback-fab-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.37 2 2 0 0 1 3.6 1h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.56a16 16 0 0 0 5.53 5.53l1.62-1.85a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>
            </svg>
        </span>
        <span class="callback-fab-label">Talk to an Agent</span>
    </a>
    <?php endif; ?>

    <!-- JavaScript -->
    <script src="/assets/js/main.js" defer></script>
    <script src="/assets/js/passport-personalization.js" defer></script>
    <?php if (isset($additionalJS)): ?>
        <script src="/assets/js/<?php echo $additionalJS; ?>"></script>
    <?php endif; ?>
</body>
</html>
