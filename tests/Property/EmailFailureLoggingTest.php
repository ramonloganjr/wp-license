<?php
/**
 * Property Test: Email Failure Logging
 *
 * **Validates: Requirements 7.5**
 *
 * Property 7: For any client domain string and event type, when wp_mail()
 * returns false, the Lifecycle Monitor SHALL call error_log() with a message
 * containing both the client domain and the event type.
 */

namespace Tests\Property;

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;

class EmailFailureLoggingTest extends TestCase
{
    use TestTrait;

    /**
     * Bridge for Eris compatibility: Eris calls $this->name() but PHPUnit 9 uses getName().
     */
    public function name(): string
    {
        return $this->getName();
    }

    protected function setUp(): void
    {
        parent::setUp();
        self::erisSetupBeforeClass();
        $this->erisSetup();
        Monkey\setUp();
        require_once __DIR__ . '/../../includes/license.php';
        require_once __DIR__ . '/../../includes/lifecycle.php';
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    /**
     * Build a client domain generator using Eris elements.
     */
    private function clientDomainGenerator()
    {
        return Generators::map(
            function (array $parts) {
                return $parts[0] . '://' . $parts[1] . $parts[2];
            },
            Generators::tuple(
                Generators::elements('https', 'http'),
                Generators::elements(
                    'example.com',
                    'my-site.org',
                    'test.localhost',
                    'shop.example.co.uk',
                    'blog.example.net',
                    'subdomain.deep.example.com',
                    'wordpress.local',
                    'client-site.dev',
                    'enterprise.acme.io',
                    'staging.myapp.com'
                ),
                Generators::elements('', '/path', '/blog', '/shop/items', ':8080', ':3000')
            )
        );
    }

    /**
     * Property 7: Email failure logging
     *
     * For any client domain string and event type ("Deactivated" or "Uninstalled"),
     * when wp_mail() returns false, the Lifecycle Monitor SHALL call error_log()
     * with a message containing both the client domain and the event type.
     *
     * **Validates: Requirements 7.5**
     */
    public function testErrorLogCalledWithDomainAndEventTypeOnMailFailure(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generators::elements('Deactivated', 'Uninstalled'),
                $this->clientDomainGenerator()
            )
            ->then(function (string $eventType, string $clientDomain): void {
                // Reset Brain Monkey between iterations.
                Monkey\tearDown();
                Monkey\setUp();

                // Capture the message passed to error_log.
                $capturedLogMessage = null;

                // Define the developer email constant if not already defined.
                if (! defined('DEV_LICENSE_DEVELOPER_EMAIL')) {
                    define('DEV_LICENSE_DEVELOPER_EMAIL', 'hello@ramonloganjr.com');
                }

                // Mock get_option to return the generated domain and a dummy license key.
                Functions\when('get_option')->alias(function ($key, $default = false) use ($clientDomain) {
                    if ($key === 'dev_license_check_client_domain') {
                        return $clientDomain;
                    }
                    if ($key === 'dev_license_check_license_code') {
                        return 'dummy-license-key';
                    }
                    return $default;
                });

                // Mock esc_url to pass through.
                Functions\when('esc_url')->returnArg();

                // Mock wp_mail to return false (simulate send failure).
                Functions\when('wp_mail')->justReturn(false);

                // Mock error_log to capture the logged message.
                Functions\when('error_log')->alias(function ($message) use (&$capturedLogMessage) {
                    $capturedLogMessage = $message;
                });

                // Call the function under test.
                dev_license_send_notification($eventType);

                // Assert: error_log was called (message was captured).
                $this->assertNotNull(
                    $capturedLogMessage,
                    "error_log was not called when wp_mail failed for event '{$eventType}' and domain '{$clientDomain}'"
                );

                // Assert: logged message contains the event type.
                $this->assertStringContainsString(
                    $eventType,
                    $capturedLogMessage,
                    "error_log message does not contain event type '{$eventType}'. Message: '{$capturedLogMessage}'"
                );

                // Assert: logged message contains the client domain.
                $this->assertStringContainsString(
                    $clientDomain,
                    $capturedLogMessage,
                    "error_log message does not contain client domain '{$clientDomain}'. Message: '{$capturedLogMessage}'"
                );
            });
    }
}
