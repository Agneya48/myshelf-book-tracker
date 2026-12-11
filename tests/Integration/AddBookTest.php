<?php

declare(strict_types=1);

/**
 * Tests adding books through the HTTP endpoint and the test database.
 */

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Psr\Http\Message\ResponseInterface;

require_once __DIR__ . '/IntegrationTestCase.php';

final class AddBookTest extends IntegrationTestCase
{
    private const string SAMPLE_BOOK_KEY = '/works/TEST_ADD_BOOK_001';

    #[TestDox('Adding a new book creates a catalog record and personal library entry with default settings')]
    public function testUserCanAddNewBook(): void
    {
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        // Submit a fictional sample book and check the jsonData returned
        $response = $this->submitBook($client, $this->sampleBook());
        $data = $this->jsonData($response, 200);

        $this->assertTrue($data['success']);
        $this->assertFalse($data['alreadyExists']);
        $this->assertSame('Book added to your library.', $data['message']);

        // Verify the shared book details and the user's personal entry.
        $entry = $this->findLibraryEntry('alexreader', self::SAMPLE_BOOK_KEY);
        $this->assertIsArray($entry);
        $this->assertSame('A Book for Testing', $entry['title']);
        $this->assertSame('Example Author', $entry['author']);
        $this->assertSame(123456, (int) $entry['cover_id']);
        $this->assertSame(2001, (int) $entry['first_publish_year']);
        $this->assertSame('Want to Read', $entry['status']);
        $this->assertNull($entry['rating']);
        $this->assertNull($entry['notes']);
        $this->assertNull($entry['date_started']);
        $this->assertNull($entry['date_finished']);

        $this->assertSame(6, (int) $this->pdo->query('SELECT COUNT(*) FROM books')->fetchColumn());
        $this->assertSame(10, (int) $this->pdo->query('SELECT COUNT(*) FROM user_books')->fetchColumn());
    }

    public function testUserCanAddBookAlreadyInCatalog(): void
    {
        // Dune is in the shared catalog, but not in Morgan's library.
        $client = $this->newClient();
        $this->logIn($client, 'morganreads');

        $response = $this->submitBook($client, [
            'open_library_key' => '/works/OL893414W',
            'title' => 'Dune',
            'author' => 'Frank Herbert'
        ]);
        $data = $this->jsonData($response, 200);

        $this->assertTrue($data['success']);
        $this->assertFalse($data['alreadyExists']);
        $this->assertIsArray($this->findLibraryEntry('morganreads', '/works/OL893414W'));

        // Only the personal library relationship should be new.
        $this->assertSame(5, (int) $this->pdo->query('SELECT COUNT(*) FROM books')->fetchColumn());
        $this->assertSame(10, (int) $this->pdo->query('SELECT COUNT(*) FROM user_books')->fetchColumn());
    }

    public function testAddingTheSameBookTwiceDoesNotDuplicateIt(): void
    {
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $first = $this->jsonData($this->submitBook($client, $this->sampleBook()), 200);
        $second = $this->jsonData($this->submitBook($client, $this->sampleBook()), 200);

        $this->assertTrue($first['success']);
        $this->assertFalse($first['alreadyExists']);
        $this->assertTrue($second['success']);
        $this->assertTrue($second['alreadyExists']);
        $this->assertSame('This book is already in your library.', $second['message']);

        // Two submissions still create only one shared book and one user entry.
        $this->assertSame(6, (int) $this->pdo->query('SELECT COUNT(*) FROM books')->fetchColumn());
        $this->assertSame(10, (int) $this->pdo->query('SELECT COUNT(*) FROM user_books')->fetchColumn());
    }

    #[TestDox('Two users can add the same book without duplicating its shared catalog record')]
    public function testTwoUsersCanAddTheSameBook(): void
    {
        $alex = $this->newClient();
        $jamie = $this->newClient();
        $this->logIn($alex, 'alexreader');
        $this->logIn($jamie, 'jamiebooks');

        $alexResult = $this->jsonData($this->submitBook($alex, $this->sampleBook()), 200);
        $jamieResult = $this->jsonData($this->submitBook($jamie, $this->sampleBook()), 200);

        $this->assertTrue($alexResult['success']);
        $this->assertTrue($jamieResult['success']);
        $this->assertFalse($jamieResult['alreadyExists']);

        $stmt = $this->pdo->prepare('
            SELECT u.username
            FROM user_books AS ub
            JOIN users AS u ON u.user_id = ub.user_id
            JOIN books AS b ON b.book_id = ub.book_id
            WHERE b.open_library_key = :book_key
            ORDER BY u.username
        ');
        $stmt->execute(['book_key' => self::SAMPLE_BOOK_KEY]);

        $this->assertSame(['alexreader', 'jamiebooks'], $stmt->fetchAll(PDO::FETCH_COLUMN));
        $this->assertSame(6, (int) $this->pdo->query('SELECT COUNT(*) FROM books')->fetchColumn());
        $this->assertSame(11, (int) $this->pdo->query('SELECT COUNT(*) FROM user_books')->fetchColumn());
    }

    public function testGuestCannotAddBook(): void
    {
        $response = $this->submitBook($this->newClient(), $this->sampleBook());
        $data = $this->jsonData($response, 401);

        $this->assertFalse($data['success']);
        $this->assertSame('Please log in to add books.', $data['message']);
        $this->assertSeedCountsUnchanged();
    }

    #[DataProvider('invalidBookCases')]
    public function testInvalidBookDataIsRejected(array $changes): void
    {
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $form = array_replace($this->sampleBook(), $changes);
        $data = $this->jsonData($this->submitBook($client, $form), 422);

        $this->assertFalse($data['success']);
        $this->assertSame('The submitted book information is invalid.', $data['message']);
        $this->assertSeedCountsUnchanged();
    }

    public static function invalidBookCases(): iterable
    {
        yield 'missing Open Library key' => [['open_library_key' => '']];
        yield 'invalid Open Library key prefix' => [['open_library_key' => 'OL9999001W']];
        yield 'blank title' => [['title' => '   ']];
        yield 'missing author' => [['author' => '']];
    }

    // Merely requesting the add-book.php page does not add another book to the library
    public function testAddBookRequiresPost(): void
    {
        $response = $this->newClient()->get('actions/add-book.php');
        $data = $this->jsonData($response, 405);

        $this->assertFalse($data['success']);
        $this->assertSame('Only POST requests are allowed.', $data['message']);
        $this->assertSeedCountsUnchanged();
    }

    private function newClient(): Client
    {
        return new Client([
            'base_uri' => 'http://127.0.0.1:8001/',
            'cookies' => new CookieJar(),
            'allow_redirects' => false,
            'http_errors' => false
        ]);
    }

    private function logIn(Client $client, string $username): void
    {
        $response = $client->post('login.php', [
            'form_params' => [
                'username' => $username,
                'password' => 'TestPassword123!'
            ]
        ]);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('index.php', $response->getHeaderLine('Location'));
    }

    private function sampleBook(): array
    {
        return [
            'open_library_key' => self::SAMPLE_BOOK_KEY,
            'title' => 'A Book for Testing',
            'author' => 'Example Author',
            'cover_id' => '123456',
            'first_publish_year' => '2001'
        ];
    }

    private function submitBook(Client $client, array $form): ResponseInterface
    {
        return $client->post('actions/add-book.php', ['form_params' => $form]);
    }

    private function jsonData(ResponseInterface $response, int $status): array
    {
        $this->assertSame($status, $response->getStatusCode());
        $this->assertStringStartsWith('application/json', $response->getHeaderLine('Content-Type'));

        // json_decode() set to throw on error so failures clearly return error instead of a quieter null
        $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($data); // Make sure returned data is in the expected array structure

        return $data;
    }

    private function findLibraryEntry(string $username, string $key): array|false
    {
        // Select explicit fields instead of all of them so new columns added don't break tests
        $stmt = $this->pdo->prepare('
            SELECT b.title, b.author, b.cover_id, b.first_publish_year,
                   ub.status, ub.rating, ub.notes, ub.date_started, ub.date_finished
            FROM user_books AS ub
            JOIN users AS u ON u.user_id = ub.user_id
            JOIN books AS b ON b.book_id = ub.book_id
            WHERE u.username = :username AND b.open_library_key = :book_key
        ');
        $stmt->execute(['username' => $username, 'book_key' => $key]);

        return $stmt->fetch();
    }

    private function assertSeedCountsUnchanged(): void
    {
        $this->assertSame(5, (int) $this->pdo->query('SELECT COUNT(*) FROM books')->fetchColumn());
        $this->assertSame(9, (int) $this->pdo->query('SELECT COUNT(*) FROM user_books')->fetchColumn());
    }
}
