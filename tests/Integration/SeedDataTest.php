<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class SeedDataTest extends TestCase
{
    #[TestDox('Database contains the expected seed records')]
    public function testSeededRecordCounts(): void
    {
        $pdo = require dirname(__DIR__, 2) . '/includes/database.php';

        // Verify the test is connected to the correct database.
        $database = $pdo->query('SELECT DATABASE()')->fetchColumn();

        $this->assertSame('myshelf_test', $database);

        // Verify that the seed script populated all three tables.
        $userCount = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $bookCount = $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
        $libraryCount = $pdo->query('SELECT COUNT(*) FROM user_books')->fetchColumn();

        $this->assertSame(3, (int) $userCount, 'Incorrect user count');
        $this->assertSame(5, (int) $bookCount, 'Incorrect book count');
        $this->assertSame(9, (int) $libraryCount, 'Incorrect library record count');
    }
}
