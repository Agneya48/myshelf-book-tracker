<?php

declare(strict_types=1);

/**
 * Provides shared database setup for MyShelf integration tests.
 */

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/Support/TestDatabase.php';

abstract class IntegrationTestCase extends TestCase
{
    protected PDO $pdo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pdo = TestDatabase::connect();
        TestDatabase::reset($this->pdo);
    }
}