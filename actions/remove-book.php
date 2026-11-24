<?php

/**
 * Removes a book from the current user's MyShelf library.
 *
 * Deletes only the user's personal library record. The shared
 * book information remains available in the books table.
 */

require_once __DIR__ . '/../includes/auth.php';

$pdo = require __DIR__ . '/../includes/database.php';

// Only allow removal through a submitted form.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// A user must be logged in before modifying a library.
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}


// ------------------------------------------------------------
// Submitted Library Record
// ------------------------------------------------------------

$userBookId = $_POST['user_book_id'] ?? ''; // default to empty string if not submitted

/*
 * The submitted ID should contain only digits and must be greater than 0.
 * ctype_digit checks if the string has only decimal digits.
 */
if (!ctype_digit($userBookId) || (int) $userBookId <= 0) {

    header('Location: ../library.php?remove_error=1');
    exit;
}


// ------------------------------------------------------------
// Remove Book from Library
// ------------------------------------------------------------

$sql = '
    DELETE FROM user_books
    WHERE user_book_id = :user_book_id
      AND user_id = :user_id
';

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'user_book_id' => (int) $userBookId,
    'user_id' => $_SESSION['user_id']
]);

/*
 * Including user_id in the DELETE prevents one user from removing
 * another user's library record by changing the submitted ID.
 */
if ($stmt->rowCount() === 0) {

    header('Location: ../library.php?remove_error=1');
    exit;
}

// Return to the library with a success flag in the URL.
header('Location: ../library.php?removed=1');

exit;