<?php

declare (strict_types = 1);

/**
 * Tests updates to personal reading details through MyShelf's HTTP endpoint.
 * Focuses on data integrity, validation, and ownership rather than edit-page HTML.
 */

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Psr\Http\Message\ResponseInterface;

require_once __DIR__ . '/IntegrationTestCase.php';

final class UpdateBookTest extends IntegrationTestCase
{
    private const string DUNE_KEY = '/works/OL893414W';
    private const string HOBBIT_KEY = '/works/OL27482W';
    private const string FRANKENSTEIN_KEY = '/works/OL450063W';

    public function testUserCanUpdateReadingDetails(): void
    {
    $before = $this->libraryEntry('alexreader', self::DUNE_KEY);
    $client = $this->newClient();
    $this->logIn($client, 'alexreader');

    $response = $this->submitUpdate($client, (string) $before['user_book_id']);
    $this->assertRedirectResponse($response);

    $after = $this->libraryEntry('alexreader', self::DUNE_KEY);
    $this->assertSame('Finished', $after['status']);
    $this->assertSame(5, (int) $after['rating']);
    $this->assertSame('Updated through PHPUnit.', $after['notes']);

    // Editing personal details should not change the book or its stored dates.
    $this->assertSame($before['book_id'], $after['book_id']);
    $this->assertSame($before['date_started'], $after['date_started']);
    $this->assertSame($before['date_finished'], $after['date_finished']);
    $this->assertSame(9, (int) $this->pdo->query('SELECT COUNT(*) FROM user_books')->fetchColumn());
    }

    public function testUserCanClearRatingAndNotes(): void
    {
        $before = $this->libraryEntry('alexreader', self::HOBBIT_KEY);
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $response = $this->submitUpdate($client, (string) $before['user_book_id'], [
            'status' => 'Reading',
            'rating' => '',
            'notes' => '   '
        ]);
        $this->assertRedirectResponse($response);

        $after = $this->libraryEntry('alexreader', self::HOBBIT_KEY);
        $this->assertSame('Reading', $after['status']);
        $this->assertNull($after['rating']);
        $this->assertNull($after['notes']);
    }

    #[TestDox('Updating a shared book does not change another user’s reading settings')]
    public function testUpdatingSharedBookDoesNotAffectOtherUser(): void
    {
        $alexBefore = $this->libraryEntry('alexreader', self::DUNE_KEY);
        $jamieBefore = $this->libraryEntry('jamiebooks', self::DUNE_KEY);

        $client = $this->newClient();
        $this->logIn($client, 'alexreader');
        $response = $this->submitUpdate($client, (string) $alexBefore['user_book_id']);
        $this->assertRedirectResponse($response);

        $alexAfter = $this->libraryEntry('alexreader', self::DUNE_KEY);
        $this->assertSame('Finished', $alexAfter['status']);
        $this->assertSame(5, (int) $alexAfter['rating']);
        $this->assertSame($jamieBefore, $this->libraryEntry('jamiebooks', self::DUNE_KEY));
    }

    public function testUserCannotUpdateAnotherUsersBook(): void
    {
        $otherUsersBook = $this->libraryEntry('jamiebooks', self::FRANKENSTEIN_KEY);
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $response = $this->submitUpdate($client, (string) $otherUsersBook['user_book_id']);
        $this->assertRedirectResponse($response);
        $this->assertSame(
            $otherUsersBook,
            $this->libraryEntry('jamiebooks', self::FRANKENSTEIN_KEY)
        );
    }

    public function testGuestCannotUpdateBook(): void
    {
        // Each test starts with no user logged in, this attempts to submit a library edit as a guest
        $before = $this->libraryEntry('alexreader', self::DUNE_KEY);
        $response = $this->submitUpdate($this->newClient(), (string) $before['user_book_id']);

        // Correct response should be a redirect
        $this->assertRedirectResponse($response);
        $this->assertSame($before, $this->libraryEntry('alexreader', self::DUNE_KEY));
    }

    #[DataProvider('invalidUpdateCases')]
    public function testInvalidUpdateIsRejected(array $changes): void
    {
        $before = $this->libraryEntry('alexreader', self::DUNE_KEY);
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $response = $this->submitUpdate($client, (string) $before['user_book_id'], $changes);

        $this->assertRedirectResponse($response);
        $this->assertSame($before, $this->libraryEntry('alexreader', self::DUNE_KEY));
    }

    public static function invalidUpdateCases(): iterable
    {
        yield 'unknown status' => [['status' => 'Completed']];
        yield 'missing status' => [['status' => '']];
        yield 'rating below minimum' => [['rating' => '0']];
        yield 'rating above maximum' => [['rating' => '6']];
        yield 'nonnumeric rating' => [['rating' => 'excellent']];
    }

    #[DataProvider('invalidIdCases')]
    public function testInvalidRecordIdIsRejected(string $id): void
    {
        $before = $this->libraryEntry('alexreader', self::DUNE_KEY);
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $response = $this->submitUpdate($client, $id);
        $this->assertRedirectResponse($response);
        $this->assertSame($before, $this->libraryEntry('alexreader', self::DUNE_KEY));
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
        $client = $this->newClient();
        $this->logIn($client, 'alexreader');

        $response = $this->submitUpdate($client, '999999');
        $this->assertRedirectResponse($response);
        // Only the 9 seeded user_book entries should still be present
        $this->assertSame(9, (int) $this->pdo->query('SELECT COUNT(*) FROM user_books')->fetchColumn());
    }

    public function testUpdateRequiresPost(): void
    {
        $before = $this->libraryEntry('alexreader', self::DUNE_KEY);

        $response = $this->newClient()->get('actions/update-book.php');

        $this->assertSame(405, $response->getStatusCode());
        $this->assertSame($before, $this->libraryEntry('alexreader', self::DUNE_KEY));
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
        $this->assertRedirectResponse($response);
    }

    private function submitUpdate(Client $client, string $id, array $changes = []): ResponseInterface
    {
        $form = array_replace([
            'user_book_id' => $id,
            'status' => 'Finished',
            'rating' => '5',
            'notes' => 'Updated through PHPUnit.'
        ], $changes);

        return $client->post('actions/update-book.php', ['form_params' => $form]);
    }

    private function assertRedirectResponse(ResponseInterface $response): void
    {
        // Confirm the form submission produced a redirect, without
        // depending on its exact destination or query parameters.
        $this->assertSame(302, $response->getStatusCode());
        $this->assertNotSame('', $response->getHeaderLine('Location'));
    }

    private function libraryEntry(string $username, string $bookKey): array
    {
        $stmt = $this->pdo->prepare('
            SELECT ub.user_book_id, ub.book_id, ub.status, ub.rating, ub.notes,
                   ub.date_started, ub.date_finished
            FROM user_books AS ub
            JOIN users AS u ON u.user_id = ub.user_id
            JOIN books AS b ON b.book_id = ub.book_id
            WHERE u.username = :username AND b.open_library_key = :book_key
        ');
        $stmt->execute(['username' => $username, 'book_key' => $bookKey]);

        $entry = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($entry, "Missing library entry for {$username}: {$bookKey}");
        return $entry;
    }
}