<?php

/**
 * Creates the PDO database connection used throughout MyShelf.
 *
 * Loads the current database configuration and returns a PDO
 * connection for use by the requesting page. Centralized so the same
 * connection is used across all pages.
 */

// Select the database configuration based on the environment.
// Default to normal development unless testing is explicitly enabled.
$environment = getenv('MYSHELF_ENV') ?: 'development';

if ($environment === 'testing') {
    $configFile = 'database_test.php';
} elseif ($environment === 'development') {
    $configFile = 'database.php';
} else {
    throw new RuntimeException('Unknown MyShelf environment.');
}

// Load the selected configuration file.
$config = require __DIR__ . '/../config/' . $configFile;

// Prevent tests from accidentally targeting the development database.
if ($environment === 'testing' && $config['dbname'] !== 'myshelf_test') {
    throw new RuntimeException('Automated tests must connect to myshelf_test.');
}

$dsn = 'mysql:host=' . $config['host']
    . ';dbname=' . $config['dbname']
    . ';charset=' . $config['charset'];

return new PDO(
    $dsn,
    $config['username'],
    $config['password'],
    [
        // If a database operation fails, throw a PHP exception
        // Not needed on PHP 8, but UC Homepages may be running an earlier version
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

        // Returns an associate array when making a fetch call
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
);