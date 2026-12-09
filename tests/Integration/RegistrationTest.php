<?php

declare(strict_types=1);

/**
 * Test account registration through the website and test database.
 */

use Guzzlehttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Psr\Http\Message\ResponseInterface;

require_once __DIR__ . '/IntegrationTestCase.php';

final class RegistrationTest extends IntegrationTestCase
{
    #[TestDox('New User can register and password is hashed')]
    public function testUserCanRegister(): void
    {
        $response = $this->submitRegistration([
            'username' => 'newreader',
            'email' => 'newreader@example.com',
            'password' => 'ATestPassword123!',
            'confirm_password' => 'ATestPassword123!'
        ]);

        // Successful registration redirects to the login page.
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('login.php?registered=1', $response->getHeaderLine('Location'));

        // Confirm that the account was actually inserted into MySQL.
        $stmt = $this->pdo->prepare(
            'SELECT username, email, password_hash FROM users WHERE username = :username'
        );
        $stmt->execute(['username' => 'newreader']);
        $user = $stmt->fetch();

        $this->assertIsArray($user);
        $this->assertSame('newreader', $user['username']);
        $this->assertSame('newreader@example.com', $user['email']);
        $this->assertNotSame('ATestPassword123!', $user['password_hash']);
        $this->assertTrue(password_verify('ATestPassword123!', $user['password_hash']));
    }

    #[TestDox('Duplicate username is rejected')]
    public function testDuplicateUsernameIsRejected(): void
    {
        $response = $this->submitRegistration([
            'username' => 'alexreader', // Existing seeded user
            'email' => 'anotherreader@example.com',
            'password' => 'ATestPassword123!',
            'confirm_password' => 'ATestPassword123!'
        ]);

        $this->assertRejectedRegistration($response, 'That username or email is already in use.');
    }

    #[TestDox('Duplicate email is rejected')]
    public function testDuplicateEmailIsRejected(): void
    {
        $response = $this->submitRegistration([
            'username' => 'anotherreader',
            'email' => 'alex.reader@example.com', // Existing seeded email
            'password' => 'ATestPassword123!',
            'confirm_password' => 'ATestPassword123!'
        ]);

        $this->assertRejectedRegistration($response, 'That username or email is already in use.');
    }

    #[DataProvider('invalidRegistrationCases')]
    public function testInvalidRegistrationIsRejected(array $changes, string $expectedError): void
    {
        $form = array_replace([
            'username' => 'newreader',
            'email' => 'newreader@example.com',
            'password' => 'ATestPassword123!',
            'confirm_password' => 'ATestPassword123!'
        ], $changes);

        $response = $this->submitRegistration($form);
        $this->assertRejectedRegistration($response, $expectedError);
    }


    #[TestDox('Newly registered user can log in and access their library')]
    public function testNewUserCanLogIn(): void
    {
        // Register a new account.
        $response = $this->submitRegistration([
            'username' => 'newreader',
            'email' => 'newreader@example.com',
            'password' => 'MyTestPassword123!',
            'confirm_password' => 'MyTestPassword123!'
        ]);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('login.php?registered=1', $response->getHeaderLine('Location'));

        // Create an HTTP client that preserves session cookies.
        $client = new Client([
            'base_uri' => 'http://127.0.0.1:8001/',
            'cookies' => new CookieJar(),
            'allow_redirects' => false,
            'http_errors' => false
        ]);

        // Log in using the newly registered account.
        $loginResponse = $client->post('login.php', [
            'form_params' => [
                'username' => 'newreader',
                'password' => 'MyTestPassword123!'
            ]
        ]);

        $this->assertSame(302, $loginResponse->getStatusCode());
        $this->assertSame('index.php', $loginResponse->getHeaderLine('Location'));

        // Verify that the login session can access the user's library.
        $libraryResponse = $client->get('library.php');

        $this->assertSame(200, $libraryResponse->getStatusCode());

        $html = (string) $libraryResponse->getBody();

        $this->assertStringContainsString('newreader', $html);
    }


    public static function invalidRegistrationCases(): iterable
    {
        yield 'invalid email' => [
            ['email' => 'not-an-email'],
            'Please enter a valid email address.'
        ];
        yield 'mismatched passwords' => [
            ['confirm_password' => 'DifferentPassword123!'],
            'The passwords do not match.'
        ];
        yield 'short password' => [
            ['password' => 'short', 'confirm_password' => 'short'],
            'Password must be at least 8 characters long.'
        ];
        yield 'missing username' => [
            ['username' => ''],
            'Please complete all fields.'
        ];
    }

    private function submitRegistration(array $form): ResponseInterface
    {
        // Keep redirects visible so tests can verify the exact target.
        $client = new Client([
            'base_uri' => 'http://127.0.0.1:8001/',
            'allow_redirects' => false,
            'http_errors' => false
        ]);

        return $client->post('register.php', ['form_params' => $form]);
    }

    private function assertRejectedRegistration(ResponseInterface $response, string $error): void
    {
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString($error, (string) $response->getBody());

        // setUp() restores the same three seeded accounts before each test.
        $count = $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $this->assertSame(3, $count);
    }
}
