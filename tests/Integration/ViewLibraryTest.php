<?php

declare(strict_types=1);

/**
 * Tests that personal libraries display the correct books and reading details.
 */

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

require_once __DIR__ . '/IntegrationTestCase.php';

final class ViewLibraryTest extends IntegrationTestCase
{
    #[DataProvider('seededLibraries')]
    #[TestDox('Seeded user sees exactly their own books and reading details')]
    public function testSeededLibrary(string $username, array $expectedBooks): void
    {
        $client = $this->newClient();
        $this->login($client, $username);

        $response = $client->get('library.php');
        $this->assertSame(200, $response->getStatusCode());

        $actualBooks = $this->bookCardsFromHtml((string) $response->getBody());

        // Check the complete set, not merely that a few expected titles appear.
        $this->assertCount(count($expectedBooks), $actualBooks);
        $this->assertEqualsCanonicalizing(array_keys($expectedBooks), array_keys($actualBooks));

        // Each status, rating, and note must belong to the correct book card.
        foreach ($expectedBooks as $title => $expectedDetails) {
            $this->assertArrayHasKey($title, $actualBooks);
            $this->assertSame($expectedDetails, $actualBooks[$title], $title);
        }
    }

    public static function seededLibraries(): iterable
    {
        // Each yields an array in the form of [string username, array expectedBooks]
        // for each seeded user and their book libraries
        yield 'alexreader' => [
            'alexreader',
            [
                'Dune' => [
                    'author' => 'Frank Herbert',
                    'status' => 'Reading',
                    'rating' => 'Not rated',
                    'notes' => 'About halfway through.'
                ],
                'The Hobbit' => [
                    'author' => 'J.R.R. Tolkien',
                    'status' => 'Finished',
                    'rating' => '5/5',
                    'notes' => 'Would read again.'
                ],
                'The Left Hand of Darkness' => [
                    'author' => 'Ursula K. Le Guin',
                    'status' => 'Want to Read',
                    'rating' => 'Not rated',
                    'notes' => null
                ]
            ]
        ];

        yield 'jamiebooks' => [
            'jamiebooks',
            [
                'Dune' => [
                    'author' => 'Frank Herbert',
                    'status' => 'Finished',
                    'rating' => '4/5',
                    'notes' => null
                ],
                'Frankenstein' => [
                    'author' => 'Mary Shelley',
                    'status' => 'Reading',
                    'rating' => 'Not rated',
                    'notes' => 'Reading for a class.'
                ],
                'Pride and Prejudice' => [
                    'author' => 'Jane Austen',
                    'status' => 'Want to Read',
                    'rating' => 'Not rated',
                    'notes' => null
                ]
            ]
        ];

        yield 'morganreads' => [
            'morganreads',
            [
                'The Hobbit' => [
                    'author' => 'J.R.R. Tolkien',
                    'status' => 'Reading',
                    'rating' => 'Not rated',
                    'notes' => null
                ],
                'Frankenstein' => [
                    'author' => 'Mary Shelley',
                    'status' => 'Finished',
                    'rating' => '5/5',
                    'notes' => 'One of my favorites.'
                ],
                'The Left Hand of Darkness' => [
                    'author' => 'Ursula K. Le Guin',
                    'status' => 'Finished',
                    'rating' => '4/5',
                    'notes' => null
                ]
            ]
        ];
    }

    #[TestDox('Three logged-in users keep their libraries and book settings separate')]
    public function testUsersHaveIndependentLibraries(): void
    {
        // Separate cookie jars simulate three browsers logged in simultaneously.
        $alex = $this->newClient();
        $jamie = $this->newClient();
        $morgan = $this->newClient();
        $this->login($alex, 'alexreader');
        $this->login($jamie, 'jamiebooks');
        $this->login($morgan, 'morganreads');

        $alexResponse = $alex->get('library.php');
        $jamieResponse = $jamie->get('library.php');
        $morganResponse = $morgan->get('library.php');
        $this->assertSame(200, $alexResponse->getStatusCode());
        $this->assertSame(200, $jamieResponse->getStatusCode());
        $this->assertSame(200, $morganResponse->getStatusCode());

        $alexBooks = $this->bookCardsFromHtml((string) $alexResponse->getBody());
        $jamieBooks = $this->bookCardsFromHtml((string) $jamieResponse->getBody());
        $morganBooks = $this->bookCardsFromHtml((string) $morganResponse->getBody());

        // Alex and Jamie own Dune, but their readings settings are different.
        $this->assertSame('Reading', $alexBooks['Dune']['status']);
        $this->assertSame('Finished', $jamieBooks['Dune']['status']);
        $this->assertSame('4/5', $jamieBooks['Dune']['rating']);

        // Alex and Morgan own The Hobbit, and their reading settings are different.
        $this->assertSame('Finished', $alexBooks['The Hobbit']['status']);
        $this->assertSame('Reading', $morganBooks['The Hobbit']['status']);
        $this->assertSame('5/5', $alexBooks['The Hobbit']['rating']);

        // Jamie and Morgan own Frankenstein, and the reading settings are different.
        $this->assertSame('Reading', $jamieBooks['Frankenstein']['status']);
        $this->assertSame('Finished', $morganBooks['Frankenstein']['status']);
        $this->assertSame('5/5', $morganBooks['Frankenstein']['rating']);

        // A book missing from a user's library that is present in the others' should not appear.
        $this->assertArrayNotHasKey('Frankenstein', $alexBooks);
        $this->assertArrayNotHasKey('The Hobbit', $jamieBooks);
        $this->assertArrayNotHasKey('Dune', $morganBooks);
    }

    #[TestDox('Newly registered user has an empty library')]
    public function testNewUserHasEmptyLibrary(): void
    {
        $client = $this->newClient();

        $registration = $client->post('register.php', [
            'form_params' => [
                'username' => 'emptyreader',
                'email' => 'emptyreader@example.com',
                'password' => 'MyTestPassword123!',
                'confirm_password' => 'MyTestPassword123!'
            ]
        ]);

        $this->assertSame(302, $registration->getStatusCode());
        $this->assertSame('login.php?registered=1', $registration->getHeaderLine('Location'));

        // Confirm the new account has zero saved books in the database.
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM user_books
             INNER JOIN users ON user_books.user_id = users.user_id
             WHERE users.username = :username'
        );
        $stmt->execute(['username' => 'emptyreader']);
        $this->assertSame(0, (int) $stmt->fetchColumn());

        $this->logIn($client, 'emptyreader', 'MyTestPassword123!');

        $response = $client->get('library.php');
        $this->assertSame(200, $response->getStatusCode());

        // Confirm the library appears empty to the user client-side.
        $html = (string) $response->getBody();
        $this->assertSame([], $this->bookCardsFromHtml($html));
        $this->assertStringContainsString('Your library is currently empty.', $html);
    }

    #[TestDox('Guest is redirected to login instead of viewing a library')]
    public function testGuestCannotViewLibrary(): void
    {
        $response = $this->newClient()->get('library.php');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('login.php', $response->getHeaderLine('Location'));
    }

    private function logIn(
        Client $client,
        string $usernanme,
        string $password = 'TestPassword123!'
    ): void
    {
        $response = $client->post('login.php', [
            'form_params' => [
                'username' => $usernanme,
                'password' => $password
            ]
        ]);

        // Login succeeds and redirects to Homepage
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('index.php', $response->getHeaderLine('Location'));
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

    /**
     * Finds every book card on the library page and organizes its contents
     * into an associate array, so the details for each book can be checked together.
     */
    private function bookCardsFromHtml(string $html): array
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true); // collect parser errors without displaying them

        try {
            $loaded = $document->loadHTML($html);
        } finally { // clear parser errors, return original libxml setting even if an exception is thrown
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $this->assertTrue($loaded);

        $xpath = new DOMXPath($document);
        $nodes = $xpath->query(
            '//article[contains(concat(" ", normalize-space(@class), " "), " library-book-card ")]'
        );

        $books = [];

        foreach ($nodes as $card) {
            $title = trim((string) $xpath->evaluate('string(.//h3)', $card));
            $this->assertNotSame('', $title); // title not blank
            $this->assertArrayNotHasKey($title, $books, 'Duplicate book card: ' . $title);

            $books[$title] = [
                'author' => (string) $xpath->evaluate(
                    'normalize-space(./h3/following-sibling::p[1])',
                    $card
                ),
                'status' => $this->bookField($xpath, $card, 'library-status', 'Status:'),
                'rating' => $this->bookField($xpath, $card, 'library-rating', 'Rating:'),
                'notes' => $this->bookField($xpath, $card, 'library-notes', 'Notes:')
            ];
        }

        return $books;
    }

    /**
     * Gets a specified label/field for an individual book
     *
     * @return string|null - returns the field if present or null if blank
     */
    private function bookField(
        DOMXPath $xpath,
        DOMElement $card,
        string $className,
        string $label
    ): ?string {
        $query = 'normalize-space(.//*[contains(concat(" ", normalize-space(@class), " "), " ' . $className . ' ")])';
        $text = (string) $xpath->evaluate($query, $card);

        if ($text === '') {
            return null;
        }

        $this->assertStringStartsWith($label, $text);

        return trim(substr($text, strlen($label)));
    }
}