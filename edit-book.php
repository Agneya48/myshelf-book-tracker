<?php

/**
 * Provides the editing page for a user's library record.
 *
 * Loads a book belonging to the current user and allows its reading
 * status, rating, and personal notes to be updated.
 *
 * May be replaced with a modal later on.
 */

require_once __DIR__ . '/includes/auth.php';

requireLogin();

$pdo = require __DIR__ . '/includes/database.php';

// ------------------------------------------------------------
// Requested Library Record
// ------------------------------------------------------------

// Read the user_book_id supplied in the Edit link.
$userBookId = $_GET['id'] ?? '';

// The ID must contain only digits and represent a positive integer.
if (!ctype_digit($userBookId) || (int) $userBookId <= 0) {

    header('Location: library.php?edit_error=1');
    exit;
}

// ------------------------------------------------------------
// Load Book
// ------------------------------------------------------------

/*
 * Load both the shared book information and the user's personal
 * library information. Including user_id ensures a user
 * cannot edit another user's record by manually changing
 * the ID in the URL.
 */
$sql = '
    SELECT
        user_books.user_book_id,
        books.title,
        books.author,
        books.cover_id,
        user_books.status,
        user_books.rating,
        user_books.notes
    FROM user_books
    INNER JOIN books 
        ON user_books.book_id = books.book_id
    WHERE user_books.user_book_id = :user_book_id 
      AND user_books.user_id = :user_id
';

$stmt = $pdo->prepare($sql);

$stmt->execute([
        'user_book_id' => (int) $userBookId,
        'user_id' => $_SESSION['user_id']
]);

$book = $stmt->fetch();

// Return to the library if the record does not exist or belongs to another user.
if (!$book) {

    header('Location: library.php?edit_error=1');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Book | MyShelf</title>

    <link rel="stylesheet" href="styles.css">
</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="wrapper">

    <section class="edit-book-section">

        <div class="edit-book-card">

            <h2>Edit Library Book</h2>

            <div class="edit-book-content">

                <div class="edit-book-cover">

                    <?php if ($book['cover_id'] !== null): ?>
                        <img class="book-cover"
                             src="https://covers.openlibrary.org/b/id/<?= (int) $book['cover_id'] ?>-M.jpg?default=false"
                             alt="Cover of <?= htmlspecialchars($book['title']) ?>"
                             loading="lazy">

                    <?php else: ?>
                        <div class="cover-placeholder">
                            Book Cover
                        </div>
                    <?php endif; ?>

                </div>

                <div class="edit-book-details">

                    <div class="edit-book-heading">
                        <h3><?= htmlspecialchars($book['title']) ?></h3>
                        <p><?= htmlspecialchars($book['author']) ?></p>
                    </div>

                    <?php if (isset($_GET['update_error'])): ?>
                        <p class="library-message library-error">
                            The book could not be updated. Please check the submitted values.
                        </p>
                    <?php endif; ?>

                    <form class="edit-book-form"
                          action="actions/update-book.php"
                          method="post">

                        <input type="hidden"
                               name="user_book_id"
                               value="<?= (int) $book['user_book_id'] ?>">

                        <div class="form-group">
                            <label for="status">Reading Status</label>

                            <select id="status"
                                    name="status"
                                    required>
                                <option value="Want to Read"
                                        <?= $book['status'] === 'Want to Read' ? 'selected' : '' ?>>
                                    Want to Read
                                </option>

                                <option value="Reading"
                                        <?= $book['status'] === 'Reading' ? 'selected' : '' ?>>
                                    Reading
                                </option>

                                <option value="Finished"
                                        <?= $book['status'] === 'Finished' ? 'selected' : '' ?>>
                                    Finished
                                </option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="rating">Rating</label>

                            <select id="rating"
                                    name="rating">
                                <option value="">Not rated</option>

                                <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                                    <option value="<?= $rating ?>"
                                            <?= (int) $book['rating'] === $rating ? 'selected' : '' ?>>
                                        <?= $rating ?>/5
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="notes">Notes</label>

                            <textarea id="notes"
                                      name="notes"
                                      rows="5"><?= htmlspecialchars($book['notes'] ?? '') ?></textarea>
                        </div>

                        <div class="edit-book-actions">
                            <button class="edit-save-button"
                                    type="submit">
                                Save Changes
                            </button>

                            <a class="edit-cancel-link"
                               href="library.php">
                                Cancel
                            </a>
                        </div>

                    </form>

                </div>

            </div>

        </div>

    </section>

</main>

<?php require __DIR__ . '/footer.php'; ?>

</body>
</html>

