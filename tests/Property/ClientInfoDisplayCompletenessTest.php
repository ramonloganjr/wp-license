<?php
/**
 * Property Test: Client information display completeness (admin)
 *
 * **Validates: Requirements 3.1, 3.2, 3.4**
 *
 * Property 3: For any client domain string and license key string, the Admin
 * Dashboard rendered output SHALL contain both the (escaped) domain and the
 * (escaped) license key within their respective labeled sections.
 */

namespace Tests\Property;

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;

class ClientInfoDisplayCompletenessTest extends TestCase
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

        // Define constants needed by admin.php if not already defined.
        if (! defined('DEV_LICENSE_PLUGIN_URL')) {
            define('DEV_LICENSE_PLUGIN_URL', 'https://example.com/wp-content/plugins/developer-license/');
        }
        if (! defined('DEV_LICENSE_VERSION')) {
            define('DEV_LICENSE_VERSION', '3.0.0');
        }

        // Mock top-level side effects in admin.php (add_action, add_menu_page).
        Functions\when('add_action')->justReturn(true);
        Functions\when('add_menu_page')->justReturn(true);
        Functions\when('__')->returnArg();

        require_once __DIR__ . '/../../includes/license.php';
        require_once __DIR__ . '/../../includes/cta.php';
        require_once __DIR__ . '/../../includes/admin.php';
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    /**
     * Build a generator for random domain-like strings.
     *
     * Produces strings resembling URLs/domains by combining random prefixes
     * with random TLD suffixes.
     */
    private function domainGenerator()
    {
        return Generators::map(
            function (array $parts) {
                return $parts[0] . '.' . $parts[1];
            },
            Generators::tuple(
                Generators::elements(
                    'example', 'mysite', 'client-app', 'test-domain', 'acme',
                    'widgets', 'shop', 'portal', 'dashboard', 'api-server',
                    'staging', 'production'
                ),
                Generators::elements(
                    'com', 'org', 'net', 'io', 'dev', 'co.uk', 'app',
                    'site', 'cloud', 'tech', 'info', 'biz'
                )
            )
        );
    }

    /**
     * Build a generator for random license-key-like strings.
     *
     * Produces UUID-like strings by combining hex-like segments.
     */
    private function licenseKeyGenerator()
    {
        return Generators::map(
            function (array $parts) {
                return $parts[0] . '-' . $parts[1] . '-' . $parts[2] . '-' . $parts[3];
            },
            Generators::tuple(
                Generators::elements(
                    'a1b2c3d4', 'e5f6a7b8', '12345678', 'deadbeef',
                    'cafebabe', '0f0f0f0f', 'abcdef01', '98765432'
                ),
                Generators::elements(
                    'e1f2', 'a3b4', '5678', '9abc', 'def0', '1234'
                ),
                Generators::elements(
                    '4a5b', '4c6d', '4e7f', '4081', '4293', '44a5'
                ),
                Generators::elements(
                    'b6c7d8e9f0a1', 'aabbccddeeff', '112233445566',
                    'ffeeddccbbaa', '000111222333', '999888777666'
                )
            )
        );
    }

    /**
     * Perform HTML entity encoding the same way WordPress esc_html() does.
     *
     * @param string $str The raw string.
     * @return string The escaped string.
     */
    private function escapeHtml(string $str): string
    {
        return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Property 3: Client information display completeness (admin)
     *
     * For any client domain string and license key string, the admin page
     * rendered output SHALL contain both the escaped domain and the escaped
     * license key.
     *
     * **Validates: Requirements 3.1, 3.2, 3.4**
     */
    public function testAdminPageDisplaysBothDomainAndLicenseKey(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                $this->domainGenerator(),
                $this->licenseKeyGenerator()
            )
            ->then(function (string $domain, string $licenseKey): void {
                // Reset Brain Monkey between iterations.
                Monkey\tearDown();
                Monkey\setUp();

                // Mock get_option to return the generated values.
                Functions\when('get_option')->alias(function ($key, $default = false) use ($domain, $licenseKey) {
                    if ($key === 'dev_license_check_client_domain') {
                        return $domain;
                    }
                    if ($key === 'dev_license_check_license_code') {
                        return $licenseKey;
                    }
                    return $default;
                });

                // Mock esc_html to perform real HTML entity encoding.
                Functions\when('esc_html')->alias(function ($str) {
                    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
                });

                // Mock esc_html__ as pass-through (translation is a no-op in tests).
                Functions\when('esc_html__')->returnArg();

                // Mock esc_url and esc_attr__ as pass-through.
                Functions\when('esc_url')->returnArg();
                Functions\when('esc_attr__')->returnArg();

                // Mock add_action and add_menu_page (top-level side effects).
                Functions\when('add_action')->justReturn(true);
                Functions\when('add_menu_page')->justReturn(true);
                Functions\when('__')->returnArg();

                // Capture the admin page output.
                ob_start();
                dev_license_admin_page();
                $output = ob_get_clean();

                $escapedDomain = $this->escapeHtml($domain);
                $escapedKey = $this->escapeHtml($licenseKey);

                // Assert: output contains the escaped domain.
                $this->assertStringContainsString(
                    $escapedDomain,
                    $output,
                    "Admin page output does not contain escaped domain. " .
                    "Domain: '{$domain}', Expected escaped: '{$escapedDomain}'"
                );

                // Assert: output contains the escaped license key.
                $this->assertStringContainsString(
                    $escapedKey,
                    $output,
                    "Admin page output does not contain escaped license key. " .
                    "Key: '{$licenseKey}', Expected escaped: '{$escapedKey}'"
                );
            });
    }
}
