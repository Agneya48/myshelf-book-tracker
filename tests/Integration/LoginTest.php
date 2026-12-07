<?php

declare(strict_types=1);

/**
 * Tests user login and authenticated session access.
 */

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use PHPUnit\Framework\Attributes\TestDox;

require_once __DIR__ . '/IntegrationTestCase.php';

final class LoginTest extends IntegrationTestCase
{
    #[TestDox('Registered user can log in and access their library')]
    public function testUserCanLogIn(): void
    {
        // Create an HTTP client that preserves session cookies.
        $client = new Client([
            'base_uri' => 'http://127.0.0.1:8001/',
            'cookies' => new CookieJar(),
            'allow_redirects' => false,
            'http_errors' => false
        ]);

        // Submit the credentials of a seeded test user.
        $response = $client->post('login.php', [
            'form_params' => [
                'username' => 'alexreader',
                'password' => 'TestPassword123!'
            ]
        ]);

        // Verify that successful login redirects to the homepage.
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('index.php', $response->getHeaderLine('Location'));

        // Verify that the authenticated session can access the library.
        $libraryResponse = $client->get('library.php');

        $this->assertSame(200, $libraryResponse->getStatusCode());

        $html = (string) $libraryResponse->getBody();

        $this->assertStringContainsString('My Library', $html);
        $this->assertStringContainsString('alexreader', $html);
    }
}
