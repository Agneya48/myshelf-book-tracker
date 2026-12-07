<?php

declare(strict_types=1);

/**
 * Verifies that the test database contains the expected seed data.
 */

use PHPUnit\Framework\Attributes\TestDox;

require_once __DIR__ . '/IntegrationTestCase.php';

final class SeedDataTest extends IntegrationTestCase
{
    #[TestDox('Database contains the expected seed records')]
    public function testSeededRecordCounts(): void
    {
        // Verify the test is connected to the correct database.
        $database = $this->pdo->query('SELECT DATABASE()')->fetchColumn();

        $this->assertSame('myshelf_test', $database);

        // Verify that the seed script populated all three tables.
        $userCount = $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $bookCount = $this->pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
        $libraryCount = $this->pdo->query('SELECT COUNT(*) FROM user_books')->fetchColumn();

        $this->assertSame(3, (int) $userCount, 'Incorrect user count');
        $this->assertSame(5, (int) $bookCount, 'Incorrect book count');
        $this->assertSame(9, (int) $libraryCount, 'Incorrect library record count');
    }
}
