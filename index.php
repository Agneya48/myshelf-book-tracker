<?php

/**
 * Provides the main landing page for MyShelf.
 *
 * Displays introductory content, the current user's login status,
 * and a preview of the Open Library search functionality.
 */

require_once __DIR__ . '/includes/auth.php';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MyShelf | Personal Book Tracker</title>

    <link rel="stylesheet" href="styles.css">

    <script src="js/book-search.js" defer></script>
    <script src="js/library-actions.js" defer></script>
</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="wrapper">

    <section class="hero">
        <h2>Keep track of your next great read.</h2>

        <?php // Welcome the user when an authenticated session is active. ?>
        <?php if (isLoggedIn()): ?>
            <p class="user-welcome">
                Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!
            </p>
        <?php endif; ?>

        <p>
            MyShelf makes it easy to keep your reading life organized in one place.
            Save books that catch your interest, follow your progress, and build a
            collection that grows with you. Whether you're planning what to read next
            or looking back at what you've finished, your library stays easy to browse
            and manage.
        </p>
    </section>

    <section class="featured-books">
        <h2 id="home-book-heading">Featured Books</h2>

        <form class="book-search"
              data-results-id="home-book-results"
              data-pagination-id="home-search-pagination"
              data-heading-id="home-book-heading"
              data-featured-id="featured-books-data"
              data-limit="12"
              data-max-pages="25"
              data-logged-in="<?= isLoggedIn() ? 'true' :'false' // Show different text based on login status ?>"
              role="search">
            <input type="search"
                   class="book-search-input"
                   placeholder="Search by title or author"
                   aria-label="Search books by title or author"
                   required>
            <button type="submit">Search</button>
        </form>

        <div class="book-grid book-results" id="home-book-results"></div>

        <div class="search-pagination" id="home-search-pagination" hidden></div>

        <!--
            Curated books displayed when the homepage first loads.
            book-search.js reads this JSON and creates the same cards
            used for Open Library search results.
        -->
        <script type="application/json" id="featured-books-data">
            [
                {
                    "key": "/works/OL893414W",
                    "title": "Dune",
                    "author_name": ["Frank Herbert"],
                    "cover_i": 11481354,
                    "first_publish_year": 1965
                },
                {
                    "key": "/works/OL27482W",
                    "title": "The Hobbit",
                    "author_name": ["J.R.R. Tolkien"],
                    "cover_i": 14627509,
                    "first_publish_year": 1937
                },
                {
                    "key": "/works/OL450063W",
                    "title": "Frankenstein",
                    "author_name": ["Mary Shelley"],
                    "cover_i": 8236223,
                    "first_publish_year": 1818
                },
                {
                    "key": "/works/OL66554W",
                    "title": "Pride and Prejudice",
                    "author_name": ["Jane Austen"],
                    "cover_i": 14348537,
                    "first_publish_year": 1813
                },
                {
                    "key": "/works/OL59800W",
                    "title": "The Left Hand of Darkness",
                    "author_name": ["Ursula K. Le Guin"],
                    "cover_i": 284550,
                    "first_publish_year": 1969
                },
                {
                    "key": "/works/OL1168083W",
                    "title": "1984",
                    "author_name": ["George Orwell"],
                    "cover_i": 9267242,
                    "first_publish_year": 1949
                }

            ]
        </script>
    </section>

</main>

<?php require __DIR__ . '/footer.php'; ?>

</body>
</html>
