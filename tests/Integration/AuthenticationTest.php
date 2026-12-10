<?php

declare(strict_types=1);

/**
 * Tests user login and authenticated session access.
 */

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use PHPUnit\Framework\Attributes\TestDox;

require_once __DIR__ . '/IntegrationTestCase.php';

final class AuthenticationTest extends IntegrationTestCase
{
    #[TestDox('Registered user can log in, access their library, and see authenticated navigation')]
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

        // Authenticated navigation should be displayed.
        $this->assertStringContainsString('href="library.php">My Library</a>', $html);
        $this->assertStringContainsString('href="logout.php">Log Out</a>', $html);

        // Guest-only navigation should no longer appear.
        $this->assertStringNotContainsString('href="login.php">Log In</a>', $html);
        $this->assertStringNotContainsString('href="register.php">Register</a>', $html);
    }


    #[TestDox('Logging out restores guest navigation and revokes access to the library')]
    public function testLogoutRestoresGuestNavigationAndRevokesAccess(): void
    {
        $client = new Client([
            'base_uri' => 'http://127.0.0.1:8001/',
            'cookies' => new CookieJar(),
            'allow_redirects' => false,
            'http_errors' => false
        ]);

        // Log in as a seeded user.
        $login = $client->post('login.php', [
            'form_params' => [
                'username' => 'alexreader',
                'password' => 'TestPassword123!'
            ]
        ]);

        $this->assertSame(302, $login->getStatusCode());

        // Verify authenticated navigation.
        $home = $client->get('index.php');
        $this->assertSame(200, $home->getStatusCode());

        $html = (string) $home->getBody();

        $this->assertStringContainsString('href="library.php">My Library</a>', $html);
        $this->assertStringContainsString('href="logout.php">Log Out</a>', $html);
        $this->assertStringNotContainsString('href="register.php">Register</a>', $html);

        // Log out using the same session.
        $logout = $client->get('logout.php');

        $this->assertSame(200, $logout->getStatusCode());
        $this->assertStringContainsString(
            "You've Been Logged Out",
            (string) $logout->getBody()
        );

        // Verify navigation switches to its logged-out state.
        $html = (string) $logout->getBody();

        $this->assertStringContainsString('href="login.php">Log In</a>', $html);
        $this->assertStringContainsString('href="register.php">Register</a>', $html);
        $this->assertStringNotContainsString('href="library.php">My Library</a>', $html);
        $this->assertStringNotContainsString('href="logout.php">Log Out</a>', $html);

        // The previous session must no longer access protected pages.
        $library = $client->get('library.php');

        $this->assertSame(302, $library->getStatusCode());
        $this->assertSame('login.php', $library->getHeaderLine('Location'));
    }

}
