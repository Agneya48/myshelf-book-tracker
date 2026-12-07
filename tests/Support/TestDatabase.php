<?php

declare(strict_types=1);

/**
 * Manages database connections and test data for integration tests.
 */

final class TestDatabase
{
    /**
     * Connects to the isolated test database.
     */
    public static function connect(): PDO
    {
        // Require testing mode before connecting.
        if (getenv('MYSHELF_ENV') !== 'testing') {
            throw new RuntimeException('Database tests require the testing environment');
        }

        // Reuse MyShelf's existing PDO connection.
        $pdo = require dirname(__DIR__, 2) . '/includes/database.php';

        self::verifyConnection($pdo);

        return $pdo;
    }

    /**
     * Verifies that the connection uses the correct test database.
     *
     * Important — we don't want to accidentally modify or reset any database
     * but the testing one when running automated tests.
     */
    private static function verifyConnection(PDO $pdo): void
    {
        if (getenv('MYSHELF_ENV') !== 'testing') {
            throw new RuntimeException('Database operations require testing mode');
        }

        $database = $pdo->query('SELECT DATABASE()')->fetchColumn();

        if ($database !== 'myshelf_test') {
            throw new RuntimeException('Database tests must use myshelf_test');
        }
    }

    /**
     * Restores the test database to its original seeded state.
     */
    public static function reset(PDO $pdo): void
    {
        self::verifyConnection($pdo);

        // Load the existing seed data.
        $seedFile = dirname(__DIR__, 2) . '/database/seed.sql';
        $seedSql = file_get_contents($seedFile);

        if ($seedSql === false) {
            throw new RuntimeException('Could not load seed.sql.');
        }

        // Separate the SQL statements.
        // Simple parser: assumes semicolons only separate SQL statements, not appear inside comments
        // or quoted string. Works here because seed.sql is a controlled file that is always the same.
        $statements = explode(';', $seedSql);

        $pdo->beginTransaction();

        try {
            // Clear existing records in foreign-key order.
            $pdo->exec('DELETE FROM user_books');
            $pdo->exec('DELETE FROM books');
            $pdo->exec('DELETE FROM users');

            // Execute each statement from seed.sql.
            foreach ($statements as $statement) {
                $statement = trim($statement);

                if ($statement !== '') {
                    $pdo->exec($statement);
                }
            }

            $pdo->commit();

        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $error;
        }
    }
}
