<?php


declare(strict_types=1);

/**
 * Tests removing personal library entries without deleting shared books
 * or modifying another user's library.
 */

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Psr\Http\Message\ResponseInterface;

require_once __DIR__ . '/IntegrationTestCase.php';

final class DeleteBookTest extends IntegrationTestCase
{
    private const string DUNE_KEY = '/works/OL893414W';
    private const string HOBBIT_KEY = '/works/OL27482W';
    private const string FRANKENSTEIN_KEY = '/works/OL450063W';
    private const string PRIDE_KEY = '/works/OL66554W';

    #[TestDox('Removing a book affects only the current user, not the shared catalog or other libraries')]
    public function testUserCanRemoveTheirOwnBook(): void
    {
        $alexDune = $this->findLibraryEntry('alexreader', self::DUNE_KEY);
        $jamieDune = $this->findLibraryEntry('jamiebooks', self::DUNE_KEY);
        $alexHobbit = $this->findLibraryEntry('alexreader', self::HOBBIT_KEY);
        $this->assertIsArray($alexDune);
        $this->assertIsArray($jamieDune);
        $this->assertIsArray($alexHobbit);
        $catalogBefore = $this->catalogRows();

        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $response = $this->submitRemoval($client, (string) $alexDune['user_book_id']);
        $this->assertRedirectResponse($response);

        // Dune removed, other user book entries should still be fine
        $this->assertFalse($this->findLibraryEntry('alexreader', self::DUNE_KEY));
        $this->assertSame($jamieDune, $this->findLibraryEntry('jamiebooks', self::DUNE_KEY));
        $this->assertSame($alexHobbit, $this->findLibraryEntry('alexreader', self::HOBBIT_KEY));
        $this->assertSame($catalogBefore, $this->catalogRows());
        $this->assertCount(8, $this->libraryRows());
    }

    #[TestDox('Removing the last personal copy of a book does not delete its catalog record')]
    public function testRemovingLastLibraryCopyKeepsCatalogBook(): void
    {
        // Pride and Prejudice belongs only to Jamie in the seeded data.
        $entry = $this->findLibraryEntry('jamiebooks', self::PRIDE_KEY);
        $this->assertIsArray($entry);
        $catalogBefore = $this->catalogRows();

        $client = $this->newClient();
        $this->logIn($client, 'jamiebooks');

        $this->assertRedirectResponse($this->submitRemoval($client, (string) $entry['user_book_id']));

        // Pride and Prejudice removed from jamiebooks' library, but book catalog table is still the same
        $this->assertFalse($this->findLibraryEntry('jamiebooks', self::PRIDE_KEY));
        $this->assertSame($catalogBefore, $this->catalogRows());

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM user_books WHERE book_id = :book_id');
        $stmt->execute(['book_id' => $entry['book_id']]);
        $this->assertSame(0, (int) $stmt->fetchColumn());
    }

    public function testUserCannotRemoveAnotherUsersBook(): void
    {
        $jamieBook = $this->findLibraryEntry('jamiebooks', self::FRANKENSTEIN_KEY);
        $this->assertIsArray($jamieBook);
        $before = $this->libraryRows();

        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $this->assertRedirectResponse(
            $this->submitRemoval($client, (string) $jamieBook['user_book_id'])
        );

        $this->assertSame($before, $this->libraryRows());
    }

    public function testGuestCannotRemoveBook(): void
    {
        // without logging in, test occurs as a guest without an authenticated session
        $entry = $this->findLibraryEntry('alexreader', self::DUNE_KEY);
        $this->assertIsArray($entry);
        $before = $this->libraryRows();

        $this->assertRedirectResponse(
            $this->submitRemoval($this->newClient(), (string) $entry['user_book_id'])
        );

        $this->assertSame($before, $this->libraryRows());
    }

    #[DataProvider('invalidIdCases')]
    public function testInvalidRecordIdIsRejected(string $id): void
    {
        $before = $this->libraryRows();
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $this->assertRedirectResponse($this->submitRemoval($client, $id));
        $this->assertSame($before, $this->libraryRows());
    }

    public static function invalidIdCases(): iterable
    {
        yield 'missing ID' => [''];
        yield 'nonnumeric ID' => ['abc'];
        yield 'zero ID' => ['0'];
        yield 'negative ID' => ['-1'];
    }

    public function testNonexistentRecordIsRejected(): void
    {
        $before = $this->libraryRows();
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $this->assertRedirectResponse($this->submitRemoval($client, '999999'));
        $this->assertSame($before, $this->libraryRows());
    }

    public function testRemovingTheSameRecordTwiceDoesNotRemoveAnotherBook(): void
    {
        $entry = $this->findLibraryEntry('alexreader', self::DUNE_KEY);
        $this->assertIsArray($entry);
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $this->assertRedirectResponse($this->submitRemoval($client, (string) $entry['user_book_id']));
        $afterFirstRemoval = $this->libraryRows();
        $this->assertCount(8, $afterFirstRemoval);

        $this->assertRedirectResponse($this->submitRemoval($client, (string) $entry['user_book_id']));
        $this->assertSame($afterFirstRemoval, $this->libraryRows());
    }

    public function testRemoveRequiresPost(): void
    {
        $entry = $this->findLibraryEntry('alexreader', self::DUNE_KEY);
        $this->assertIsArray($entry);
        $before = $this->libraryRows();
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $response = $client->get('actions/remove-book.php', [
            'query' => ['user_book_id' => (string) $entry['user_book_id']]
        ]);

        $this->assertSame(405, $response->getStatusCode());
        $this->assertSame($before, $this->libraryRows());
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
        $this->assertNotSame('', $response->getHeaderLine('Location'));
    }

    private function submitRemoval(Client $client, string $id): ResponseInterface
    {
        return $client->post('actions/remove-book.php', ['form_params' => ['user_book_id' => $id]]);
    }

    private function assertRedirectResponse(ResponseInterface $response): void
    {
        $this->assertSame(302, $response->getStatusCode());
        $this->assertNotSame('', $response->getHeaderLine('Location'));
    }

    private function findLibraryEntry(string $username, string $bookKey): array|false
    {
        $stmt = $this->pdo->prepare('
            SELECT ub.*
            FROM user_books AS ub
            JOIN users AS u ON u.user_id = ub.user_id
            JOIN books AS b ON b.book_id = ub.book_id
            WHERE u.username = :username AND b.open_library_key = :book_key
        ');
        $stmt->execute(['username' => $username, 'book_key' => $bookKey]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function libraryRows(): array
    {
        return $this->pdo->query(
            'SELECT * FROM user_books ORDER BY user_book_id')->fetchAll(PDO::FETCH_ASSOC);
    }

    private function catalogRows(): array
    {
        return $this->pdo->query('SELECT * FROM books ORDER BY book_id')->fetchAll(PDO::FETCH_ASSOC);
    }
}