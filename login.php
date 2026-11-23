<?php

/**
 * Handles user login for MyShelf
 *
 * Verifies submitted credentials against the users table
 * and creates data after a successful login.
 */

require_once __DIR__ . '/includes/auth.php';
$pdo = require __DIR__ . '/includes/database.php';

// Initial error and username values, blank so rest of page can reference them
$error = '';
$username = '';

// Note a successful registration if redirected from the registration page
$registrationSuccess = ($_GET['registered'] ?? '') === '1';

// Code to run when processing a submitted login, instead of just visiting the page via GET
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? ''); // if username/password exists use it, otherwise set empty string
    $password = $_POST['password'] ?? ''; // no trim because whitespace may be intentional in passwords

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        // Find the account associated with the submitted username.
        $sql = '
            SELECT
                user_id,
                username,
                password_hash
            FROM users
            WHERE username = :username
        ';

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        // Verify the submitted password against the stored password hatch.
        if (
                $user && // Did the database return the user?
                password_verify($password, $user['password_hash']) // Is the password correct?
        ) {
            // Generate a new session ID after successful authentication.
            session_regenerate_id(true);

            // Store user information for access on other pages.
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['login_time'] = time();

            // Redirect back to index page after a successful login.
            header('Location: index.php');
            exit;
        }

        // Failed login attempt
        $error = 'Invalid username or password.';

    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | MyShelf</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="wrapper">
    <section class="auth-section">
        <div class="auth-card">
            <h2>Welcome Back</h2>

            <p class="auth-intro">
                Log in to access your personal library.
            </p>

            <?php // Confirm successful account registration. ?>
            <?php if ($registrationSuccess): ?>
                <p class="auth-success">
                    Account created successfully. You can now log in.
                </p>
            <?php endif; ?>

            <?php // Display an authentication error after an unsuccessful login. ?>
            <?php if ($error !== ''): ?>
                <p class="auth-error">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <form class="auth-form" action="login.php" method="post">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        <?php // Preserve the submitted username after a failed login. ?>
                        value="<?= htmlspecialchars($username) ?>"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="auth-button">
                    Log In
                </button>
            </form>

            <p class="auth-link">
                Don't have an account?
                <a href="register.php">Create an account</a>
            </p>

            <p class="dev-link">
                Development preview:
                <a href="logout.php">Logout page</a>
            </p>
        </div>
    </section>
</main>

<?php require __DIR__ . '/footer.php'; ?>

</body>
</html>