<?php
/**
 * Property Test: HTML escaping of dynamic output (admin)
 *
 * **Validates: Requirements 2.5, 3.3, 9.2**
 *
 * Property 2: For any string value stored as the license key or client domain
 * (including strings containing HTML special characters such as <, >, &, ", '),
 * the rendered HTML output from the Admin Dashboard SHALL contain the properly
 * escaped version of that string, with no raw HTML entities present.
 */

namespace Tests\Property;

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;

class HtmlEscapingAdminTest extends TestCase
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
     * Build a generator for strings that always contain at least one HTML special character.
     *
     * Generates a random prefix, a random HTML special character, and a random suffix,
     * ensuring every generated string exercises the escaping logic.
     */
    private function htmlSpecialCharStringGenerator()
    {
        return Generators::map(
            function (array $parts) {
                return $parts[0] . $parts[1] . $parts[2];
            },
            Generators::tuple(
                Generators::elements(
                    'alpha', 'test', 'domain', 'key', 'value', 'hello',
                    'site', 'my-app', 'license', 'client', 'foo', 'bar'
                ),
                Generators::elements('<', '>', '&', '"', "'"),
                Generators::elements(
                    'beta', 'data', '.com', '-end', '_suffix', 'world',
                    '123', '-test', '.org', 'baz', 'qux', 'info'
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
     * Property 2: HTML escaping of dynamic output (admin)
     *
     * For any string containing HTML special characters stored as the license key
     * and client domain, the admin page rendered output SHALL contain the properly
     * escaped version and SHALL NOT contain the raw unescaped string.
     *
     * **Validates: Requirements 2.5, 3.3, 9.2**
     */
    public function testAdminPageEscapesHtmlSpecialCharacters(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                $this->htmlSpecialCharStringGenerator(),
                $this->htmlSpecialCharStringGenerator()
            )
            ->then(function (string $rawDomain, string $rawLicenseKey): void {
                // Reset Brain Monkey between iterations.
                Monkey\tearDown();
                Monkey\setUp();

                // Mock get_option to return the raw strings with HTML special chars.
                Functions\when('get_option')->alias(function ($key, $default = false) use ($rawDomain, $rawLicenseKey) {
                    if ($key === 'dev_license_check_client_domain') {
                        return $rawDomain;
                    }
                    if ($key === 'dev_license_check_license_code') {
                        return $rawLicenseKey;
                    }
                    return $default;
                });

                // Mock esc_html to perform real HTML entity encoding.
                Functions\when('esc_html')->alias(function ($str) {
                    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
                });

                // Mock esc_html__ to pass through (translation is a no-op in tests).
                Functions\when('esc_html__')->returnArg();

                // Mock esc_url and esc_attr__ to pass through.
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

                $escapedDomain = $this->escapeHtml($rawDomain);
                $escapedKey = $this->escapeHtml($rawLicenseKey);

                // Assert: output contains the escaped versions.
                $this->assertStringContainsString(
                    $escapedDomain,
                    $output,
                    "Admin page output does not contain escaped domain. " .
                    "Raw: '{$rawDomain}', Expected escaped: '{$escapedDomain}'"
                );

                $this->assertStringContainsString(
                    $escapedKey,
                    $output,
                    "Admin page output does not contain escaped license key. " .
                    "Raw: '{$rawLicenseKey}', Expected escaped: '{$escapedKey}'"
                );

                // Assert: output does NOT contain the raw unescaped strings.
                // Only check when the raw and escaped versions differ (i.e., the string
                // actually contains characters that need escaping).
                if ($rawDomain !== $escapedDomain) {
                    $this->assertStringNotContainsString(
                        $rawDomain,
                        $output,
                        "Admin page output contains raw unescaped domain '{$rawDomain}'. " .
                        "Expected only the escaped version '{$escapedDomain}'."
                    );
                }

                if ($rawLicenseKey !== $escapedKey) {
                    $this->assertStringNotContainsString(
                        $rawLicenseKey,
                        $output,
                        "Admin page output contains raw unescaped license key '{$rawLicenseKey}'. " .
                        "Expected only the escaped version '{$escapedKey}'."
                    );
                }
            });
    }
}
