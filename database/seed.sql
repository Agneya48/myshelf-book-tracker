-- ============================================================
-- MyShelf Development Seed Data
-- ============================================================
--
-- Creates a small set of sample records for local
-- development and testing.
--
-- This seed contains:
--   3 test users
--   5 books
--   9 user-library records
--
-- Numeric IDs are assigned explicitly so relationships in the
-- user_books table are easy to read and reproduce after a reset.
--
-- These IDs are ONLY development fixtures. The actual MyShelf
-- application must not assume that a particular user or book
-- will always have a specific numeric ID.
--
-- In normal use, books will be added dynamically when users
-- select results returned by Open Library. Their book_id values
-- will therefore be assigned automatically by MySQL.
--
-- All test users may use the same disposable development
-- password, TestPassword123!, then turned into a hash via PHP's
-- password_hash() function.
-- ============================================================


-- ------------------------------------------------------------
-- Test Users
-- ------------------------------------------------------------

INSERT INTO users (
    user_id,
    username,
    email,
    password_hash
)
VALUES
    (
        1,
        'alexreader',
        'alex.reader@example.com',
        '$2y$12$11d6w9qT/VIcDt18ikBYJu6dWuSIjnpYPCO0VAH6hysRHznHeTu8O'
    ),
    (
        2,
        'jamiebooks',
        'jamie.books@example.com',
        '$2y$12$11d6w9qT/VIcDt18ikBYJu6dWuSIjnpYPCO0VAH6hysRHznHeTu8O'
    ),
    (
        3,
        'morganreads',
        'morgan.reads@example.com',
        '$2y$12$11d6w9qT/VIcDt18ikBYJu6dWuSIjnpYPCO0VAH6hysRHznHeTu8O'
    );


-- ------------------------------------------------------------
-- Sample Books
-- ------------------------------------------------------------
--
-- These rows represent books that users have already selected
-- from Open Library and added to MyShelf.
--
-- They are not intended to represent a complete book catalog.
-- MyShelf can add any book returned by an Open Library search.
--
-- ------------------------------------------------------------

INSERT INTO books (
    book_id,
    open_library_key,
    title,
    author,
    cover_id,
    first_publish_year
)
VALUES
    (
        1,
        '/works/OL893414W',
        'Dune',
        'Frank Herbert',
        11481354,
        1965
    ),
    (
        2,
        '/works/OL27482W',
        'The Hobbit',
        'J.R.R. Tolkien',
        14627509,
        1937
    ),
    (
        3,
        '/works/OL450063W',
        'Frankenstein',
        'Mary Shelley',
        12356249,
        1818
    ),
    (
        4,
        '/works/OL66554W',
        'Pride and Prejudice',
        'Jane Austen',
        14348537,
        1813
    ),
    (
        5,
        '/works/OL59800W',
        'The Left Hand of Darkness',
        'Ursula K. Le Guin',
        284550,
        1969
    );


-- ------------------------------------------------------------
-- User Libraries
-- ------------------------------------------------------------
--
-- Natural reading of the sample data:
--
-- alexreader:
--   Dune                       - Reading
--   The Hobbit                 - Finished, 5/5
--   The Left Hand of Darkness  - Want to Read
--
-- jamiebooks:
--   Dune                       - Finished, 4/5
--   Frankenstein               - Reading
--   Pride and Prejudice        - Want to Read
--
-- morganreads:
--   The Hobbit                 - Reading
--   Frankenstein               - Finished, 5/5
--   The Left Hand of Darkness  - Finished, 4/5
--
-- Some books intentionally appear in more than one user's
-- library, to demonstrate a many-to-many relationship
-- between the two linked tables.
-- ------------------------------------------------------------

INSERT INTO user_books (
    user_book_id,
    user_id,
    book_id,
    status,
    rating,
    notes,
    date_started,
    date_finished
)
VALUES

    -- alexreader
    (
        1,
        1,
        1,
        'Reading',
        NULL,
        'About halfway through.',
        '2026-10-18',
        NULL
    ),
    (
        2,
        1,
        2,
        'Finished',
        5,
        'Would read again.',
        '2026-09-02',
        '2026-09-14'
    ),
    (
        3,
        1,
        5,
        'Want to Read',
        NULL,
        NULL,
        NULL,
        NULL
    ),

    -- jamiebooks
    (
        4,
        2,
        1,
        'Finished',
        4,
        NULL,
        '2026-08-10',
        '2026-08-28'
    ),
    (
        5,
        2,
        3,
        'Reading',
        NULL,
        'Reading for a class.',
        '2026-10-25',
        NULL
    ),
    (
        6,
        2,
        4,
        'Want to Read',
        NULL,
        NULL,
        NULL,
        NULL
    ),

    -- morganreads
    (
        7,
        3,
        2,
        'Reading',
        NULL,
        NULL,
        '2026-10-20',
        NULL
    ),
    (
        8,
        3,
        3,
        'Finished',
        5,
        'One of my favorites.',
        '2026-07-04',
        '2026-07-12'
    ),
    (
        9,
        3,
        5,
        'Finished',
        4,
        NULL,
        '2026-09-15',
        '2026-09-25'
    );