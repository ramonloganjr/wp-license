<?php
/**
 * Property Test: Activation Idempotency
 *
 * **Validates: Requirements 2.3, 2.4**
 *
 * Property 1: For any pre-existing license key (valid UUID4 string) and client domain
 * (valid URL string) already stored in the WordPress options table, calling
 * dev_license_activate() again SHALL leave both stored values unchanged.
 */

namespace Tests\Property;

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;

class LicenseActivationIdempotencyTest extends TestCase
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
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    /**
     * Build a UUID4 generator using Eris map + elements.
     */
    private function uuid4Generator()
    {
        return Generators::map(
            function (array $parts) {
                $hexChars = $parts[0];
                $variantChar = $parts[1];
                $h = implode('', $hexChars);
                return sprintf(
                    '%s-%s-4%s-%s%s-%s',
                    substr($h, 0, 8),
                    substr($h, 8, 4),
                    substr($h, 12, 3),
                    $variantChar,
                    substr($h, 15, 3),
                    substr($h, 18, 12)
                );
            },
            Generators::tuple(
                Generators::vector(30, Generators::elements('0','1','2','3','4','5','6','7','8','9','a','b','c','d','e','f')),
                Generators::elements('8','9','a','b')
            )
        );
    }

    /**
     * Build a URL generator using Eris elements.
     */
    private function urlGenerator()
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
                    'client-site.dev'
                ),
                Generators::elements('', '/path', '/blog', '/shop/items', ':8080', ':3000')
            )
        );
    }

    /**
     * Property 1: Activation idempotency
     *
     * For any pre-existing UUID4 license key and URL client domain already stored
     * in the options table, calling dev_license_activate() SHALL leave both
     * stored values unchanged.
     *
     * **Validates: Requirements 2.3, 2.4**
     */
    public function testActivationDoesNotOverwriteExistingOptions(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                $this->uuid4Generator(),
                $this->urlGenerator()
            )
            ->then(function (string $existingLicenseKey, string $existingDomain): void {
                // Reset Brain Monkey between iterations.
                Monkey\tearDown();
                Monkey\setUp();

                // Track what gets stored via update_option.
                $storedOptions = [];

                // Mock get_option to return the pre-existing values.
                Functions\when('get_option')->alias(function ($key, $default = false) use ($existingLicenseKey, $existingDomain) {
                    if ($key === 'dev_license_check_license_code') {
                        return $existingLicenseKey;
                    }
                    if ($key === 'dev_license_check_client_domain') {
                        return $existingDomain;
                    }
                    return $default;
                });

                // Mock update_option to track any writes.
                Functions\when('update_option')->alias(function ($key, $value) use (&$storedOptions) {
                    $storedOptions[$key] = $value;
                });

                // wp_generate_uuid4 and site_url should NOT be called when options exist,
                // but mock them to detect unexpected calls.
                Functions\when('wp_generate_uuid4')->justReturn('new-uuid-should-not-be-used');
                Functions\when('site_url')->justReturn('https://new-site-should-not-be-used.com');

                // Call the activation function.
                dev_license_activate();

                // Assert: update_option should NOT have been called for either key,
                // because both options already have values.
                $this->assertArrayNotHasKey(
                    'dev_license_check_license_code',
                    $storedOptions,
                    "License key was overwritten despite already existing. " .
                    "Existing key: {$existingLicenseKey}"
                );

                $this->assertArrayNotHasKey(
                    'dev_license_check_client_domain',
                    $storedOptions,
                    "Client domain was overwritten despite already existing. " .
                    "Existing domain: {$existingDomain}"
                );
            });
    }
}
