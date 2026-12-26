<?php
/**
 * GET /traffic/pulse: heartbeat + traffic figures for the footer counter.
 * The extensionless URL is served by the existing clean-URL rule in .htaccess.
 */

header('Content-Type: application/json');
header('Cache-Control: no-store');

try {
    require_once __DIR__ . '/../includes/config.php';
    require_once __DIR__ . '/../includes/traffic_counter.php';

    // Don't hold the session lock for a heartbeat
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    // Config may send its own cache headers (session_start does)
    header('Cache-Control: no-store');

    if (!trafficIsBot()) {
        if (trafficPulseLimitReached()) {
            http_response_code(429);
            header('Retry-After: 60');
            echo json_encode(['error' => 'too_many_requests']);
            exit;
        }
        trafficRecord('ping');
    }

    echo json_encode(trafficStats());
} catch (Throwable $e) {
    error_log('Traffic pulse failed: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'unavailable']);
}
