<?php
/**
 * Property Test: Notification Email Subject Composition
 *
 * **Validates: Requirements 7.1, 7.3**
 *
 * Property 5: For any event type string ("Deactivated" or "Uninstalled") and any
 * client domain string, the composed notification email subject SHALL contain both
 * the event type and the client domain.
 */

namespace Tests\Property;

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;

class NotificationEmailSubjectTest extends TestCase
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
     * Property 5: Notification email subject composition
     *
     * For any event type ("Deactivated" or "Uninstalled") and any client domain
     * string, the composed notification email subject SHALL contain both the
     * event type and the client domain.
     *
     * **Validates: Requirements 7.1, 7.3**
     */
    public function testEmailSubjectContainsEventTypeAndClientDomain(): void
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

                // Capture the subject passed to wp_mail.
                $capturedSubject = null;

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

                // Mock esc_url to pass through (subject doesn't use esc_url, but body does).
                Functions\when('esc_url')->returnArg();

                // Mock wp_mail to capture the subject argument.
                Functions\when('wp_mail')->alias(function ($to, $subject, $body, $headers) use (&$capturedSubject) {
                    $capturedSubject = $subject;
                    return true;
                });

                // Call the function under test.
                dev_license_send_notification($eventType);

                // Assert: wp_mail was called (subject was captured).
                $this->assertNotNull(
                    $capturedSubject,
                    "wp_mail was not called for event type '{$eventType}' and domain '{$clientDomain}'"
                );

                // Assert: subject contains the event type.
                $this->assertStringContainsString(
                    $eventType,
                    $capturedSubject,
                    "Email subject does not contain event type '{$eventType}'. Subject: '{$capturedSubject}'"
                );

                // Assert: subject contains the client domain.
                $this->assertStringContainsString(
                    $clientDomain,
                    $capturedSubject,
                    "Email subject does not contain client domain '{$clientDomain}'. Subject: '{$capturedSubject}'"
                );
            });
    }
}
