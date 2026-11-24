<?php

/**
 * Provides the personal library page for MyShelf.
 *
 * Displays books saved by the current user along with their
 * reading status, rating, notes, and other library information.
 * (WIP, mostly just getting this workable for now to display database working.)
 *
 * Currently reuses CSS from the book search functionality, though with an added CSS class
 * if they later need slightly different styling.
 */

require_once __DIR__ . '/includes/auth.php';

requireLogin();

$pdo = require __DIR__ . '/includes/database.php';

// Join each user's library record with its shared book information.
$sql = '
    SELECT
        user_books.user_book_id,
        books.open_library_key,
        books.title,
        books.author,
        books.cover_id,
        books.first_publish_year,
        user_books.status,
        user_books.rating,
        user_books.notes,
        user_books.date_added,
        user_books.date_started,
        user_books.date_finished
    FROM user_books
    INNER JOIN books
        ON user_books.book_id = books.book_id
    WHERE user_books.user_id = :user_id
    ORDER BY user_books.date_added DESC
';

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'user_id' => $_SESSION['user_id']
]);

$libraryBooks = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Library | MyShelf</title>

    <link rel="stylesheet" href="styles.css">

    <script src="js/library-actions.js" defer></script>
</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="wrapper">

    <section class="library-section">
        <h2>My Library</h2>

        <p class="library-intro">
            View the books you have saved and keep track of your reading progress.
        </p>

        <?php // Special message if user library is empty ?>
        <?php if (empty($libraryBooks)): ?>

            <div class="library-empty">
                <p>Your library is currently empty.</p>
                <a href="index.php">Find a book to add</a>
            </div>

        <?php else: ?>

            <div class="book-grid library-grid">

                <?php foreach ($libraryBooks as $book): ?>

                    <article class="book-card library-book-card">

                        <?php if ($book['cover_id'] !== null): ?>
                            <img class="book-cover"
                                 src="https://covers.openlibrary.org/b/id/<?= (int) $book['cover_id'] ?>-M.jpg?default=false"
                                 alt="Cover of <?= htmlspecialchars($book['title']) ?>"
                                 loading="lazy">

                        <?php // placeholder cover if there is no cover id ?>
                        <?php else: ?>
                            <div class="cover-placeholder">Book Cover</div>
                        <?php endif; ?>

                        <?php // Escape data from the database or external sources to be on the safe side ?>
                        <h3><?= htmlspecialchars($book['title']) ?></h3>

                        <p><?= htmlspecialchars($book['author']) ?></p>

                        <?php if ($book['first_publish_year'] !== null): ?>
                            <p class="book-year">
                                First published <?= (int) $book['first_publish_year'] ?>
                            </p>
                        <?php endif; ?>

                        <?php // initially, books will default to "Want to Read", but this will be able to be changed. ?>
                        <p class="library-status">
                            <strong>Status:</strong>
                            <?= htmlspecialchars($book['status']) ?>
                        </p>

                        <?php // For now, Rating will be a simple number/5, but star ratings can be implemented later. ?>
                        <p class="library-rating">
                            <strong>Rating:</strong>

                            <?php if ($book['rating'] !== null): ?>
                                <?= (int) $book['rating'] ?>/5
                            <?php else: ?>
                                Not rated
                            <?php endif; ?>
                        </p>

                        <?php // Only display a note section if there are actual notes. ?>
                        <?php if ($book['notes'] !== null && trim($book['notes']) !== ''): ?>
                            <div class="library-notes">
                                <strong>Notes:</strong>
                                <p><?= nl2br(htmlspecialchars($book['notes'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <?php // Turns MySQL timestamp into human-readable format, like November 11, 2026 ?>
                        <p class="library-date">
                            Added <?= date('F j, Y', strtotime($book['date_added'])) ?>
                        </p>

                        <?php // Reuses stored Open library work link to allow the user to visit that page ?>
                        <?php if ($book['open_library_key'] !== ''): ?>
                            <a class="book-view-link"
                               href="https://openlibrary.org<?= htmlspecialchars($book['open_library_key']) ?>"
                               target="_blank"
                               rel="noopener noreferrer">View on Open Library</a>
                        <?php endif; ?>

                        <div class="library-book-actions">

                            <a class="edit-book-button"
                               href="edit-book.php?id=<?= (int) $book['user_book_id'] ?>">
                                Edit
                            </a>

                            <form class="remove-book-form"
                                  action="actions/remove-book.php"
                                  method="post"
                                  data-title="<?= htmlspecialchars($book['title'], ENT_QUOTES) ?>">
                                <input type="hidden"
                                       name="user_book_id"
                                       value="<?= (int) $book['user_book_id'] ?>">

                                <button class="remove-book-button"
                                        type="submit">
                                    Remove
                                </button>
                            </form>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

<?php require __DIR__ . '/footer.php'; ?>

</body>
</html>
