<?php

/**
 * Updates an existing book in the current user's library.
 *
 * Validates the submitted reading status, rating, and notes before
 * updating the user's personal record in the user_books table.
 */

require_once __DIR__ . '/../includes/auth.php';

$pdo = require __DIR__ . '/../includes/database.php';

// Only allow this action through the Edit Book form.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// The user must be logged in before modifying their library.
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}


// ------------------------------------------------------------
// Submitted Library Data
// ------------------------------------------------------------

$userBookId = $_POST['user_book_id'] ?? '';

$status = trim($_POST['status'] ?? '');

$rating = $_POST['rating'] ?? '';

$notes = trim($_POST['notes'] ?? '');


// ------------------------------------------------------------
// Validation
// ------------------------------------------------------------

if (!ctype_digit($userBookId) || (int) $userBookId <= 0) {

    header('Location: ../library.php?edit_error=1');
    exit;
}

// Only allow values supported by the database ENUM.
$allowedStatuses = [
    'Want to Read',
    'Reading',
    'Finished'
];

if (!in_array($status, $allowedStatuses, true)) {

    header('Location: ../edit-book.php?id=' . (int) $userBookId . '&update_error=1');
    exit;
}

// An empty rating means the book has not been rated.
$ratingValue = null;

if ($rating !== '') {
    if (
        !ctype_digit($rating) ||
        (int) $rating < 1 ||
        (int) $rating > 5
    ) {
        header('Location: ../edit-book.php?id=' . (int) $userBookId . '&update_error=1');
        exit;
    }

    $ratingValue = (int) $rating;
}

// Store an empty notes field as NULL instead of an empty string.
$notesValue = $notes === '' ? null : $notes;


// ------------------------------------------------------------
// Verify Record Ownership
// ------------------------------------------------------------

/*
 * Confirm that the library record belongs to the logged-in user.
 * The Edit page already checks this, but submitted form data can
 * be altered manually and should be checked again on the server.
 */
$sql = '
    SELECT user_book_id
    FROM user_books
    WHERE user_book_id = :user_book_id
      AND user_id = :user_id
';

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'user_book_id' => (int) $userBookId,
    'user_id' => $_SESSION['user_id']
]);

if (!$stmt->fetch()) {

    header('Location: ../library.php?edit_error=1');
    exit;
}


// ------------------------------------------------------------
// Update Library Record
// ------------------------------------------------------------

$sql = '
    UPDATE user_books
    SET
        status = :status,
        rating = :rating,
        notes = :notes
    WHERE user_book_id = :user_book_id
      AND user_id = :user_id
';

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'status' => $status,
    'rating' => $ratingValue,
    'notes' => $notesValue,
    'user_book_id' => (int) $userBookId,
    'user_id' => $_SESSION['user_id']
]);

header('Location: ../library.php?updated=1');
exit;