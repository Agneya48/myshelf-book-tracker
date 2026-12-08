<?php

/**
 * Provides centralized session and authentication management.
 *
 * Starts or resumes the current session and provides helper
 * functions for checking and requiring user authentication.
 */

if (session_status() === PHP_SESSION_NONE) {
    // Load optional session settings for the current hosting environment.
    // These help avoid cookie conflicts and session permission issues on shared hosting. *cough* cPanel *cough*
    $configPath = __DIR__ . '/../config/session.php';
    $config = is_file($configPath) ? require $configPath : [];

    // Give MyShelf its own session cookie instead of the default PHPSESSID.
    session_name($config['name'] ?? 'MYSHELF');

    // Configure secure session cookies, with an optional custom URL path.
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $config['cookie_path'] ?? '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    // Use private session storage when configured; otherwise use PHP's defaults.
    if (!empty($config['save_path'])) {
        session_save_path($config['save_path']);

        // Keep inactive sessions for up to two hours before cleanup.
        // Give PHP a 1% chance to clean up expired session files per request.
        ini_set('session.gc_maxlifetime', '7200');
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
    }

    session_start();
}


/**
 * Checks whether a user is logged in.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Requires the current user to be logged in, redirects to login.php if they are not
 *
 * Optional manual loginPath for files in a different directory than login.php
 * @param string $loginPath
 */
function requireLogin(string $loginPath = 'login.php'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . $loginPath);
        exit;
    }
}