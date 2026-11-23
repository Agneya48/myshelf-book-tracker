<?php

/**
 * Adds a selected book to the current user's library.
 *
 * A lot of the complexity comes from turning this into a JSON endpoint,
 * but you can just scroll down to the Add Book to Library section to check
 * the pdo code that interacts with the database.
 */

require_once __DIR__ . '/../includes/auth.php';

$pdo = require __DIR__ . '/../includes/database.php';

// Only allow this script to process submitted Add to My Library forms.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(
        false,
        'Only POST requests are allowed.',
        405
    );
}

// The user must be logged in before modifying their library.
if (!isLoggedIn()) {
    sendJsonResponse(
        false,
        'Please log in to add books.',
        401
    );
}


// ------------------------------------------------------------
// Submitted Book Data
// ------------------------------------------------------------

$openLibraryKey = trim($_POST['open_library_key'] ?? '');
$title = trim($_POST['title'] ?? '');
$author = trim($_POST['author'] ?? '');

$coverId = null;

if (
    isset($_POST['cover_id']) &&
    ctype_digit($_POST['cover_id'])
) {
    $coverId = (int) $_POST['cover_id'];
}

$firstPublishYear = null;

if (
    isset($_POST['first_publish_year']) &&
    ctype_digit($_POST['first_publish_year'])
) {
    $firstPublishYear =
        (int) $_POST['first_publish_year'];
}


// ------------------------------------------------------------
// Validation
// ------------------------------------------------------------

if (
    $openLibraryKey === '' ||
    $title === '' ||
    $author === '' ||
    strpos($openLibraryKey, '/works/') !== 0
) {
    sendJsonResponse(
        false,
        'The submitted book information is invalid.',
        422
    );
}


// ------------------------------------------------------------
// Add Book to Library (actual PHP pdo code!)
// ------------------------------------------------------------

try {
    $pdo->beginTransaction();

    // Check whether this Open Library book is already stored in the database
    $sql = '
        SELECT book_id
        FROM books
        WHERE open_library_key = :open_library_key
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['open_library_key' => $openLibraryKey]);

    $book = $stmt->fetch();

    // Book already present in table, just match the id to the existing record
    if ($book) {
        $bookId = (int) $book['book_id'];

    } else {
        // Store the shared book information if MyShelf has not seen it before.
        $sql = '
            INSERT INTO books (
                open_library_key,
                title,
                author,
                cover_id,
                first_publish_year
            )
            VALUES (
                :open_library_key,
                :title,
                :author,
                :cover_id,
                :first_publish_year
            )
        ';

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'open_library_key' => $openLibraryKey,
            'title' => $title,
            'author' => $author,
            'cover_id' => $coverId,
            'first_publish_year' => $firstPublishYear
        ]);

        $bookId = (int) $pdo->lastInsertId();
    }

    // Check whether the current user already has this book.
    $sql = '
        SELECT user_book_id
        FROM user_books
        WHERE user_id = :user_id
          AND book_id = :book_id
    ';

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'book_id' => $bookId
    ]);

    $existingUserBook = $stmt->fetch();

    // Book already present in library
    if ($existingUserBook) {
        $pdo->commit();

        sendJsonResponse(
            true,
            'This book is already in your library.',
            200,
            true
        );
    }

    /*
     * status is omitted because the database automatically
     * defaults new library records to "Want to Read".
     */
    $sql = '
        INSERT INTO user_books (
            user_id,
            book_id
        )
        VALUES (
            :user_id,
            :book_id
        )
    ';

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'book_id' => $bookId
    ]);

    $pdo->commit();

    sendJsonResponse(
        true,
        'Book added to your library.'
    );

} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'MyShelf add-book error: ' .
        $error->getMessage()
    );

    sendJsonResponse(
        false,
        'The book could not be added.',
        500
    );
}


// ------------------------------------------------------------
// Response Helper
// ------------------------------------------------------------

/**
 * Sends a JSON response to the browser and ends the request.
 *
 * @param bool $success
 * @param string $message
 * @param int $statusCode
 * @param bool $alreadyExists
 */
function sendJsonResponse(
    bool $success,
    string $message,
    int $statusCode = 200,
    bool $alreadyExists = false
): void {
    http_response_code($statusCode);
    header('Content-Type: application/json');

    echo json_encode([
        'success' => $success,
        'alreadyExists' => $alreadyExists,
        'message' => $message
    ]);

    exit;
}


