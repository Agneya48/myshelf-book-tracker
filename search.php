<?php

/**
 *  Provides advance book searching using the Open Library API.
 */

require_once __DIR__ . '/includes/auth.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Search Books | MyShelf</title>

    <link rel="stylesheet" href="styles.css">

    <script src="js/book-search.js" defer></script>
    <script src="js/library-actions.js" defer></script>
</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="wrapper">

    <section class="search-page">

        <div class="search-page-heading">
            <h2>Search Books</h2>

            <p>Search the Open Library catalog by title, author, subject, ISBN, or publication year.</p>
        </div>

        <form class="book-search advanced-book-search"
              data-results-id="search-book-results"
              data-pagination-id="search-pagination"
              data-heading-id="search-results-heading"
              data-count-id="search-result-count"
              data-limit="12"
              data-max-pages="25"
              data-logged-in="<?= isLoggedIn() ? 'true' : 'false' ?>"
              role="search">

            <div class="search-primary-row">

                <input type="search"
                       class="book-search-input"
                       placeholder="Search by keywords (optional)"
                       aria-label="Search book keywords"
                       required>

                <button type="submit">Search</button>

            </div>

            <div class="search-filter-panel">

                <div class="search-filter-header">
                    <span>Refine Search</span>

                    <button class="clear-search-filters" type="button">Clear Filters</button>
                </div>

                <div class="search-filters search-metadata-fields">
                    <div class="form-group">
                        <label for="search-title">Title</label>
                        <input type="search"
                               id="search-title"
                               class="book-search-title"
                               placeholder="Book title">
                    </div>

                    <div class="form-group">
                        <label for="search-author">Author</label>
                        <input type="search"
                               id="search-author"
                               class="book-search-author"
                               placeholder="Author name">
                    </div>

                    <div class="form-group">
                        <label for="search-subject">Subject</label>
                        <input type="search"
                               id="search-subject"
                               class="book-search-subject"
                               placeholder="e.g. Science fiction">
                    </div>

                    <div class="form-group">
                        <label for="search-isbn">ISBN</label>
                        <input type="search"
                               id="search-isbn"
                               class="book-search-isbn"
                               placeholder="ISBN-10 or ISBN-13">
                    </div>
                </div>

                <div class="search-filters search-range-sort-options">
                    <div class="form-group">
                        <label for="year-from">Published From</label>
                        <input type="number"
                               id="year-from"
                               class="book-search-year-from"
                               min="0"
                               max="<?= date('Y') ?>"
                               placeholder="Year">
                    </div>

                    <div class="form-group">
                        <label for="year-to">Published To</label>
                        <input type="number"
                               id="year-to"
                               class="book-search-year-to"
                               min="0"
                               max="<?= date('Y') ?>"
                               placeholder="Year">
                    </div>

                    <div class="form-group">
                        <label for="search-sort">Sort By</label>
                        <select id="search-sort"
                                class="book-search-sort">
                            <option value="">Relevance</option>
                            <option value="new">Newest First</option>
                            <option value="old">Oldest First</option>
                        </select>
                    </div>
                </div>

            </div>

        </form>

        <div class="search-results-header">
            <h2 id="search-results-heading"></h2>

            <p id="search-result-count" class="search-result-count" hidden></p>
        </div>

        <div class="book-grid book-results"
             id="search-book-results"></div>

        <div class="search-pagination"
             id="search-pagination"
             hidden></div>

    </section>

</main>

<?php require __DIR__ . '/footer.php'; ?>

</body>
</html>
