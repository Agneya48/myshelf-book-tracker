<?php

declare(strict_types=1);

/**
 * Exercises MyShelf's main account and book-management workflow
 * using one HTTP session and the isolated test database.
 * Smoke test for if any component in the chain breaks.
 */

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use PHPUnit\Framework\Attributes\TestDox;

require_once __DIR__ . '/IntegrationTestCase.php';

final class CompleteWorkflowTest extends IntegrationTestCase
{
    private const string BOOK_KEY = '/works/TEST_COMPLETE_FLOW_001';

    #[TestDox('New user can register, log in, add, view, edit, remove a book, and log out in a single visit')]
    public function testCompleteUserWorkflow(): void
    {
        // Reuse one client and cookie jar throughout the entire journey.
        $client = new Client([
            'base_uri' => 'http://127.0.0.1:8001/',
            'cookies' => new CookieJar(),
            'allow_redirects' => false,
            'http_errors' => false
        ]);

        // 1. Register a new account.
        $registration = $client->post('register.php', [
            'form_params' => [
                'username' => 'workflowreader',
                'email' => 'workflowreader@example.com',
                'password' => 'WorkflowPassword123!',
                'confirm_password' => 'WorkflowPassword123!'
            ]
        ]);
        $this->assertSame(302, $registration->getStatusCode());

        $stmt = $this->pdo->prepare('SELECT user_id FROM users WHERE username = :username');
        $stmt->execute(['username' => 'workflowreader']);
        $userId = $stmt->fetchColumn();
        $this->assertNotFalse($userId);

        // 2. Log in, then check the new library's empty state.
        $login = $client->post('login.php', [
            'form_params' => [
                'username' => 'workflowreader',
                'password' => 'WorkflowPassword123!'
            ]
        ]);
        $this->assertSame(302, $login->getStatusCode());

        $library = $client->get('library.php');
        $this->assertSame(200, $library->getStatusCode());
        $this->assertStringContainsString(
            'Your library is currently empty.',
            (string) $library->getBody()
        );

        // 3. Add a book through the same endpoint used by MyShelf.
        $addition = $client->post('actions/add-book.php', [
            'form_params' => [
                'open_library_key' => self::BOOK_KEY,
                'title' => 'Workflow Test Book',
                'author' => 'Example Author',
                'first_publish_year' => '2001'
            ]
        ]);
        $this->assertSame(200, $addition->getStatusCode());

        $data = json_decode((string) $addition->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($data);
        $this->assertTrue($data['success']);
        $this->assertFalse($data['alreadyExists']);

        $entry = $this->findLibraryEntry((int) $userId);
        $this->assertIsArray($entry);
        $this->assertSame('Want to Read', $entry['status']);
        $this->assertNull($entry['rating']);

        // 4. View the saved book through the library page.
        $library = $client->get('library.php');
        $this->assertSame(200, $library->getStatusCode());
        $this->assertStringContainsString(
            'Workflow Test Book',
            (string) $library->getBody()
        );

        // 5. Edit the personal reading details and verify persistence.
        $update = $client->post('actions/update-book.php', [
            'form_params' => [
                'user_book_id' => (string) $entry['user_book_id'],
                'status' => 'Finished',
                'rating' => '4',
                'notes' => 'Updated during the complete workflow test.'
            ]
        ]);
        $this->assertSame(302, $update->getStatusCode());
        $this->assertNotSame('', $update->getHeaderLine('Location'));

        $updated = $this->findLibraryEntry((int) $userId);
        $this->assertIsArray($updated);
        $this->assertSame($entry['user_book_id'], $updated['user_book_id']);
        $this->assertSame('Finished', $updated['status']);
        $this->assertSame(4, (int) $updated['rating']);
        $this->assertSame(
            'Updated during the complete workflow test.',
            $updated['notes']
        );

        $library = $client->get('library.php');
        $this->assertSame(200, $library->getStatusCode());
        $this->assertStringContainsString(
            'Updated during the complete workflow test.',
            (string) $library->getBody()
        );

        // 6. Remove the personal entry, leaving the shared book intact.
        $removal = $client->post('actions/remove-book.php', [
            'form_params' => ['user_book_id' => (string) $entry['user_book_id']]
        ]);
        $this->assertSame(302, $removal->getStatusCode());
        $this->assertFalse($this->findLibraryEntry((int) $userId));

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM books WHERE open_library_key = :book_key');
        $stmt->execute(['book_key' => self::BOOK_KEY]);
        $this->assertSame(1, (int) $stmt->fetchColumn());
        $this->assertSame(9,
            (int) $this->pdo->query('SELECT COUNT(*) FROM user_books')->fetchColumn()
        );

        $library = $client->get('library.php');
        $this->assertSame(200, $library->getStatusCode());
        $this->assertStringContainsString(
            'Your library is currently empty.',
            (string) $library->getBody()
        );

        // 7. Log out; the same browser session must lose library access.
        $logout = $client->get('logout.php');
        $this->assertSame(200, $logout->getStatusCode());

        $denied = $client->get('library.php');
        $this->assertSame(302, $denied->getStatusCode());
        $this->assertSame('login.php', $denied->getHeaderLine('Location'));
    }


    private function findLibraryEntry(int $userId): array|false
    {
        $stmt = $this->pdo->prepare('
            SELECT ub.user_book_id, ub.status, ub.rating, ub.notes
            FROM user_books AS ub
            JOIN books AS b ON b.book_id = ub.book_id
            WHERE ub.user_id = :user_id
              AND b.open_library_key = :book_key
        ');
        $stmt->execute([
            'user_id' => $userId,
            'book_key' => self::BOOK_KEY
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}