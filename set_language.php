<?php
/**
 * Language Switcher Handler
 * Sets the user's language preference and redirects back
 */

// Harden the session cookie here: this script starts a session without loading config,
// and the php_value settings in .htaccess only apply under mod_php.
session_set_cookie_params([
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Get requested language
$requestedLang = $_GET['lang'] ?? 'en';

// Validate language
$validLangs = ['en', 'es', 'zh', 'fr', 'de', 'it', 'ar'];
if (in_array($requestedLang, $validLangs)) {
    $_SESSION['lang'] = $requestedLang;
    
    // Set cookie for 1 year
    setcookie('lang', $requestedLang, [
        'expires' => time() + (365 * 24 * 60 * 60),
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

// Redirect back to previous page or home
$redirect = $_GET['redirect'] ?? '/';

// Parse the redirect URL to get just the path
$parsedUrl = parse_url($redirect);
$path = $parsedUrl['path'] ?? '/';

// Remove the base path (/ArrivalCards/) if it exists to avoid duplication
$path = preg_replace('#^/ArrivalCards/#', '', $path);
$path = ltrim($path, '/');

// Ensure redirect is safe (no external URLs)
if (empty($path) || strpos($path, 'http') === 0 || strpos($path, '//') === 0) {
    $path = '';
}

// Redirect to the language-prefixed version of the current page
$langPattern = '(' . implode('|', $validLangs) . ')';
if (preg_match('#^' . $langPattern . '(/.*)?$#', $path, $matches)) {
    // Replace existing language prefix
    $restOfPath = $matches[2] ?? '';
    $finalRedirect = '/' . $requestedLang . $restOfPath;
} else {
    // No language prefix found - go to homepage with new language
    $finalRedirect = '/' . $requestedLang;
}

header('Location: ' . $finalRedirect);
exit;
