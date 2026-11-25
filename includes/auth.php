<?php

/**
 * Provides centralized session and authentication management.
 *
 * Starts or resumes the current session and provides helper
 * functions for checking and requiring user authentication.
 */

if (session_status() === PHP_SESSION_NONE) {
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