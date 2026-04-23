<?php
/**
 * Property Test: Notification Email Body Completeness
 *
 * **Validates: Requirements 7.2, 7.4, 9.4**
 *
 * Property 6: For any event type string ("Deactivated" or "Uninstalled"), any
 * client domain string, and any license key string, the composed notification
 * email body SHALL contain both the sanitized client domain and the license key.
 */

namespace Tests\Property;

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;

class NotificationEmailBodyTest extends TestCase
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
     * Build a license key generator using Eris elements.
     */
    private function licenseKeyGenerator()
    {
        return Generators::elements(
            '550e8400-e29b-41d4-a716-446655440000',
            'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
            '00000000-0000-0000-0000-000000000000',
            'ffffffff-ffff-ffff-ffff-ffffffffffff',
            '12345678-1234-1234-1234-123456789abc',
            'deadbeef-dead-beef-dead-beefdeadbeef',
            'cafebabe-cafe-babe-cafe-babecafebabe',
            '01020304-0506-0708-090a-0b0c0d0e0f10',
            'abcdef01-2345-6789-abcd-ef0123456789',
            'f47ac10b-58cc-4372-a567-0e02b2c3d479'
        );
    }

    /**
     * Property 6: Notification email body completeness
     *
     * For any event type ("Deactivated" or "Uninstalled"), any client domain
     * string, and any license key string, the composed notification email body
     * SHALL contain both the sanitized client domain and the license key.
     *
     * **Validates: Requirements 7.2, 7.4, 9.4**
     */
    public function testEmailBodyContainsSanitizedDomainAndLicenseKey(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generators::elements('Deactivated', 'Uninstalled'),
                $this->clientDomainGenerator(),
                $this->licenseKeyGenerator()
            )
            ->then(function (string $eventType, string $clientDomain, string $licenseKey): void {
                // Reset Brain Monkey between iterations.
                Monkey\tearDown();
                Monkey\setUp();

                // Capture the body passed to wp_mail.
                $capturedBody = null;

                // Define the developer email constant if not already defined.
                if (! defined('DEV_LICENSE_DEVELOPER_EMAIL')) {
                    define('DEV_LICENSE_DEVELOPER_EMAIL', 'hello@ramonloganjr.com');
                }

                // Mock get_option to return the generated domain and license key.
                Functions\when('get_option')->alias(function ($key, $default = false) use ($clientDomain, $licenseKey) {
                    if ($key === 'dev_license_check_client_domain') {
                        return $clientDomain;
                    }
                    if ($key === 'dev_license_check_license_code') {
                        return $licenseKey;
                    }
                    return $default;
                });

                // Mock esc_url to return input as-is (identity sanitization).
                Functions\when('esc_url')->returnArg();

                // Mock wp_mail to capture the body argument.
                Functions\when('wp_mail')->alias(function ($to, $subject, $body, $headers) use (&$capturedBody) {
                    $capturedBody = $body;
                    return true;
                });

                // Call the function under test.
                dev_license_send_notification($eventType);

                // Assert: wp_mail was called (body was captured).
                $this->assertNotNull(
                    $capturedBody,
                    "wp_mail was not called for event '{$eventType}', domain '{$clientDomain}', key '{$licenseKey}'"
                );

                // Assert: body contains the sanitized client domain.
                // esc_url() is mocked to return input as-is, so the domain should appear verbatim.
                $this->assertStringContainsString(
                    $clientDomain,
                    $capturedBody,
                    "Email body does not contain sanitized client domain '{$clientDomain}'. Body: '{$capturedBody}'"
                );

                // Assert: body contains the license key.
                $this->assertStringContainsString(
                    $licenseKey,
                    $capturedBody,
                    "Email body does not contain license key '{$licenseKey}'. Body: '{$capturedBody}'"
                );
            });
    }
}
