<?php
/**
 * Real traffic counter backed by the traffic_hits table.
 * Visitors are identified by a hash that rotates daily and never stores the raw IP.
 * All dates use the PHP app timezone (date_default_timezone).
 */

require_once __DIR__ . '/functions.php';

const TRAFFIC_ONLINE_WINDOW_SECONDS = 300;
const TRAFFIC_PULSE_LIMIT_PER_MINUTE = 30;

function trafficIsBot() {
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');

    return $ua === '' || (bool)preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|curl|wget|python|httpclient|headless|lighthouse|scan/i', $ua);
}

function trafficSecret() {
    foreach (['APP_KEY', 'SESSION_SECRET', 'DB_PASS'] as $name) {
        $value = defined($name) ? constant($name) : (getenv($name) ?: ($_ENV[$name] ?? ''));
        if (is_string($value) && $value !== '') {
            return $value;
        }
    }

    return __DIR__;
}

function trafficVisitorHash() {
    return hash('sha256', getClientIP() . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . date('Y-m-d') . '|' . trafficSecret());
}

/** Request path relative to the site root, without the query string. */
function trafficPath() {
    $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $base = rtrim((string)parse_url(defined('APP_URL') ? APP_URL : '', PHP_URL_PATH), '/');

    if ($base !== '' && stripos($path, $base . '/') === 0) {
        $path = substr($path, strlen($base));
    }

    return trim($path, '/') ?: '/';
}

/** Create the table on first use. */
function trafficEnsureTable() {
    global $pdo;

    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS traffic_hits (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            visitor_hash CHAR(64) NOT NULL,
            type VARCHAR(8) NOT NULL,
            path VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE INDEX IF NOT EXISTS traffic_hits_type_created_at ON traffic_hits (type, created_at)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS traffic_hits_created_at_visitor ON traffic_hits (created_at, visitor_hash)");
        return;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS traffic_hits (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        visitor_hash CHAR(64) NOT NULL,
        type VARCHAR(8) NOT NULL,
        path VARCHAR(255) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY traffic_hits_type_created_at (type, created_at),
        KEY traffic_hits_created_at_visitor (created_at, visitor_hash)
    )");
}

/** Run a query; if it fails, make sure the table exists and try once more. */
function trafficQuery($sql, array $params = []) {
    global $pdo;

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    } catch (PDOException $e) {
        trafficEnsureTable();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    return $stmt;
}

function trafficRecord($type) {
    trafficQuery(
        'INSERT INTO traffic_hits (visitor_hash, type, path, created_at) VALUES (?, ?, ?, ?)',
        [trafficVisitorHash(), $type, mb_strcut(trafficPath(), 0, 255, 'UTF-8'), date('Y-m-d H:i:s')]
    );

    // Heartbeats are only needed for the "online now" window.
    if ($type === 'ping' && random_int(1, 100) === 1) {
        trafficQuery("DELETE FROM traffic_hits WHERE type = 'ping' AND created_at < ?", [date('Y-m-d H:i:s', time() - 86400)]);
    }
}

function trafficPulseLimitReached() {
    return (int)trafficQuery(
        "SELECT COUNT(*) FROM traffic_hits WHERE created_at >= ? AND visitor_hash = ? AND type = 'ping'",
        [date('Y-m-d H:i:s', time() - 60), trafficVisitorHash()]
    )->fetchColumn() >= TRAFFIC_PULSE_LIMIT_PER_MINUTE;
}

function trafficStats() {
    $today = date('Y-m-d 00:00:00');

    $online = trafficQuery(
        'SELECT COUNT(DISTINCT visitor_hash) FROM traffic_hits WHERE created_at >= ?',
        [date('Y-m-d H:i:s', time() - TRAFFIC_ONLINE_WINDOW_SECONDS)]
    )->fetchColumn();

    $row = trafficQuery(
        "SELECT COUNT(*) AS visits, COUNT(DISTINCT visitor_hash) AS visitors FROM traffic_hits WHERE type = 'view' AND created_at >= ?",
        [$today]
    )->fetch();

    $total = trafficQuery("SELECT COUNT(*) FROM traffic_hits WHERE type = 'view'")->fetchColumn();

    return [
        'online'         => (int)$online,
        'visits_today'   => (int)$row['visits'],
        'visitors_today' => (int)$row['visitors'],
        'visits_total'   => (int)$total,
        'updated_at'     => date('c'),
    ];
}

/**
 * Record a page view. Called from the shared footer, which only public HTML pages include.
 */
function trafficTrackPageView() {
    try {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET'
            || http_response_code() !== 200
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
            || preg_match('#^(traffic|admin|superadmin|api)(/|$)|^admin_#i', trafficPath())
            || trafficIsBot()) {
            return;
        }

        trafficRecord('view');
    } catch (Throwable $e) {
        // Analytics must never break a page.
    }
}
