<?php

/**
 * Example configuration for MyShelf's automated test database.
 *
 * For local testing:
 * Copy to database_test.php and configure your MySQL credentials.
 *
 * For GitHub Actions:
 * The workflow copies this file automatically and supplies
 * credentials through environment variables.
 */

return [
    'host' => getenv('MYSHELF_DB_HOST') ?: '127.0.0.1',
    'dbname' => 'myshelf_test',
    'username' => getenv('MYSHELF_DB_USER') ?: '',
    'password' => getenv('MYSHELF_DB_PASSWORD') ?: '',
    'charset' => 'utf8mb4'
];
