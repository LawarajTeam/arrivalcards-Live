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
                <?php
                $footerViewStats = ['today' => 0, 'total' => 0];
                try {
                    // Cached 60s: counting the whole page_views table on every page was a full scan
                    $footerViewStats = cacheRemember('footer_view_stats', 60, function () use ($pdo) {
                        $row = $pdo->query("
                            SELECT COUNT(*) AS total_views,
                                   SUM(viewed_at >= CURDATE() AND viewed_at < CURDATE() + INTERVAL 1 DAY) AS today_views
                            FROM page_views
                        ")->fetch();
                        return [
                            'today' => (int)($row['today_views'] ?? 0),
                            'total' => (int)($row['total_views'] ?? 0),
                        ];
                    });
                } catch (Exception $e) {}
                ?>
                <?php
                require_once __DIR__ . '/analytics_functions.php';
                recordVisitorHeartbeat();
                $onlineNow = getOnlineVisitors();
                ?>
                <div class="footer-stats-inline">
                    <?php if ($onlineNow !== null): ?>
                    <span class="live-traffic" title="Visitors active in the last 5 minutes"><span class="live-dot" aria-hidden="true"></span><strong id="liveVisitorCount"><?php echo number_format($onlineNow); ?></strong> online now</span>
                    <span class="fsep">·</span>
                    <?php endif; ?>
                    <span><?php echo getCountryCount(); ?> countries</span>
                    <span class="fsep">·</span>
                    <span><?php echo number_format($footerViewStats['today']); ?> views today</span>
                    <span class="fsep">·</span>
                    <span><?php echo number_format($footerViewStats['total']); ?> all time</span>
                </div>
            </div>

            <!-- Bottom row: disclaimer · copyright -->
            <div class="footer-bottom">
                <span>⚠️ <?php echo e(t('footer_disclaimer')); ?></span>
                <span class="footer-copy">&copy; <?php echo date('Y'); ?> Arrival Cards. All rights reserved. &nbsp;·&nbsp; A <a href="https://www.shmarlo.com" target="_blank" rel="noopener noreferrer">Shmarlo SDA Project</a></span>
            </div>
        </div>
    </footer>
    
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

    <!-- Realtime visitor counter: heartbeat + live count every 30s while the tab is visible -->
    <script>
    (function () {
        var el = document.getElementById('liveVisitorCount');
        if (!el) return;
        function refresh() {
            if (document.hidden) return;
            fetch('<?php echo APP_URL; ?>/api/online.php', {cache: 'no-store', credentials: 'same-origin'})
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) { if (d && d.success) el.textContent = d.online.toLocaleString(); })
                .catch(function () {});
        }
        setInterval(refresh, 30000);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) refresh(); });
    })();
    </script>

    <!-- JavaScript -->
    <script src="/assets/js/main.js" defer></script>
    <script src="/assets/js/passport-personalization.js" defer></script>
    <?php if (isset($additionalJS)): ?>
        <script src="/assets/js/<?php echo $additionalJS; ?>"></script>
    <?php endif; ?>
</body>
</html>
