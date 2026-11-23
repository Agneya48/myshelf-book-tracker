<?php

/**
 * Handles user logout for Myshelf.
 *
 * Clears the current user's session data, removes the session cookie,
 * and destroys the session before displaying a logout confirmation.
 */

require_once __DIR__ . '/includes/auth.php';

// Remove all data stored in the current session.
$_SESSION = [];

// Remove the session cookie from the browser, if sessions use cookies. (Makes code a little more portable.)
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
            session_name(), // name of session cookie, set its value to an empty string
            '',
            time() - 42000, // set expiration time into the past
            // reuse existing cookie properties, so it is still identified properly
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
    );
}

// Destroy the current session on the server.
session_destroy();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logged Out | MyShelf</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="wrapper">
    <section class="auth-section">
        <div class="auth-card logout-card">
            <h2>You've Been Logged Out</h2>

            <p class="auth-intro">
                Your MyShelf session has ended successfully.
            </p>

            <a href="login.php" class="auth-button">
                Log In Again
            </a>

            <a href="index.php" class="secondary-link">
                Return to Home
            </a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/footer.php'; ?>

</body>
</html>