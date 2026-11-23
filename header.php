<?php
/**
 * Provides the shared site header and navigation for MyShelf
 *
 * Displays navigation and account options based on the current
 * user's authentication status. (Login/Logout)
 *
 * Currently, the "Find Books" and "My Library" header links are disabled until those pages are properly implemented.
 */

?>

<header class="site-header">
    <div class="wrapper">
        <h1>
            <a href="index.php">MyShelf</a>
        </h1>

        <nav>
            <a href="index.php">Home</a>
            <a href="search.php" class="nav-disabled">Find Books</a>

            <?php // Only show 'My Library' and 'Log Out' if user is logged in ?>
            <?php if (isLoggedIn()): ?>
                <a href="library.php">My Library</a>

                <span class="nav-user">
                    <?= htmlspecialchars($_SESSION['username']) ?>
                </span>

                <a href="logout.php">Log Out</a>
            <?php // When logged out, show 'Log in' and 'Register' instead ?>
            <?php else: ?>
                <a href="login.php">Log In</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
