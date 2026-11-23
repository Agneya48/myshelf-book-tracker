<?php

/**
 * Handles new user registration for MyShelf.
 *
 * Validates submitted account information, hashes the password,
 * and creates a new record in the users table.
 */

require_once __DIR__ . '/includes/auth.php';

$pdo = require __DIR__ . '/includes/database.php';

$error = '';
$username = '';
$email = '';

// Only run the registration logic after the user submits the form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve fields from the submitted form.
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate the submitted registration information.
    if (
        $username === '' ||
        $email === '' ||
        $password === '' ||
        $confirmPassword === ''
    ) {
        $error = 'Please complete all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { //php's built-in email filter
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirmPassword) {
        $error = 'The passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } else {
        // Check whether the username or email is already registered.
        $sql = '
            SELECT
                user_id
            FROM users
            WHERE username = :username
               OR email = :email
        ';

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'username' => $username,
            'email' => $email
        ]);

        $existingUser = $stmt->fetch();

        if ($existingUser) {
            $error = 'That username or email is already in use.';
        } else {
            // Hash the password before storing it in the database.
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $sql = '
                INSERT INTO users (
                    username,
                    email,
                    password_hash
                )
                VALUES (
                    :username,
                    :email,
                    :password_hash
                )
            ';

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'username' => $username,
                'email' => $email,
                'password_hash' => $passwordHash
            ]);

            header('Location: login.php?registered=1');
            exit;
        }
    }
}

?>

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | MyShelf</title>

    <link rel="stylesheet" href="styles.css">
</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="wrapper">
    <section class="auth-section">
        <div class="auth-card">
            <h2>Create an Account</h2>

            <p class="auth-intro">
                Create an account to start building your personal library.
            </p>

            <?php // Display a registration error when validation fails. ?>
            <?php if ($error !== ''): ?>
                <p class="auth-error">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <form class="auth-form" action="register.php" method="post">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?= htmlspecialchars($username) ?>"
                        autocomplete="username"
                        maxlength="50"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars($email) ?>"
                        autocomplete="email"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="confirm-password">Confirm Password</label>
                    <input
                        type="password"
                        id="confirm-password"
                        name="confirm_password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <button type="submit" class="auth-button">
                    Create Account
                </button>
            </form>

            <p class="auth-link">
                Already have an account?
                <a href="login.php">Log in</a>
            </p>
        </div>
    </section>
</main>

<?php require __DIR__ . '/footer.php'; ?>

</body>
</html>
