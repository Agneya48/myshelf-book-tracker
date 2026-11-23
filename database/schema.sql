-- MyShelf database schema
-- Select the target database before running this file.

CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE books (
    book_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    open_library_key VARCHAR(50) NOT NULL UNIQUE,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    cover_id INT UNSIGNED NULL,
    first_publish_year SMALLINT UNSIGNED NULL
);

CREATE TABLE user_books (
    user_book_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    book_id INT UNSIGNED NOT NULL,

    status ENUM(
        'Want to Read',
        'Reading',
        'Finished'
    ) NOT NULL DEFAULT 'Want to Read',

    rating TINYINT UNSIGNED NULL,
    notes TEXT NULL,

    date_added TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_started DATE NULL,
    date_finished DATE NULL,

    UNIQUE (user_id, book_id),

    CONSTRAINT fk_user_books_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,

    CONSTRAINT fk_user_books_book
        FOREIGN KEY (book_id)
        REFERENCES books(book_id)
        ON DELETE CASCADE
);