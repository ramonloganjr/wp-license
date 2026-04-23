<?php
/**
 * Smoke Tests: Module integrity
 *
 * Validates: Requirements 1.1, 1.2, 1.3, 5.1, 10.3
 *
 * Verifies that all module files exist, plugin constants are defined
 * after bootstrap, and the plugin header contains correct metadata.
 */

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;

class ModuleIntegritySmokeTest extends TestCase
{
    /**
     * Absolute path to the plugin root directory.
     */
    private string $pluginRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pluginRoot = dirname(__DIR__, 2) . '/';
    }

    // ---------------------------------------------------------------
    // 1. File existence checks (Requirement 1.1, 1.2)
    // ---------------------------------------------------------------

    /**
     * @dataProvider moduleFileProvider
     */
    public function testModuleFileExists(string $relativePath): void
    {
        $this->assertFileExists(
            $this->pluginRoot . $relativePath,
            "Module file '{$relativePath}' must exist."
        );
    }

    public function moduleFileProvider(): array
    {
        return [
            'bootstrap'  => ['developer-license.php'],
            'license'    => ['includes/license.php'],
            'cta'        => ['includes/cta.php'],
            'lifecycle'  => ['includes/lifecycle.php'],
            'admin'      => ['includes/admin.php'],
            'shortcode'  => ['includes/shortcode.php'],
            'uninstall'  => ['uninstall.php'],
        ];
    }

    // ---------------------------------------------------------------
    // 2. Plugin constants defined after bootstrap (Requirement 1.3)
    // ---------------------------------------------------------------

    public function testPluginConstantsAreDefinedAfterBootstrap(): void
    {
        Monkey\setUp();

        // Mock WordPress functions used during bootstrap and module loading.
        Functions\when('plugin_dir_path')->justReturn($this->pluginRoot);
        Functions\when('plugin_dir_url')->justReturn('https://example.com/wp-content/plugins/developer-license/');
        Functions\when('register_activation_hook')->justReturn();
        Functions\when('register_deactivation_hook')->justReturn();
        Functions\when('register_uninstall_hook')->justReturn();
        Functions\when('add_action')->justReturn();
        Functions\when('add_shortcode')->justReturn();
        Functions\when('plugin_basename')->justReturn('developer-license/developer-license.php');
        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_html')->returnArg();
        Functions\when('esc_attr__')->returnArg();
        Functions\when('wp_enqueue_style')->justReturn();

        require_once $this->pluginRoot . 'developer-license.php';

        $this->assertTrue(defined('DEV_LICENSE_VERSION'), 'DEV_LICENSE_VERSION must be defined.');
        $this->assertTrue(defined('DEV_LICENSE_PLUGIN_DIR'), 'DEV_LICENSE_PLUGIN_DIR must be defined.');
        $this->assertTrue(defined('DEV_LICENSE_PLUGIN_URL'), 'DEV_LICENSE_PLUGIN_URL must be defined.');
        $this->assertTrue(defined('DEV_LICENSE_DEVELOPER_EMAIL'), 'DEV_LICENSE_DEVELOPER_EMAIL must be defined.');
        $this->assertTrue(defined('DEV_LICENSE_TEXT_DOMAIN'), 'DEV_LICENSE_TEXT_DOMAIN must be defined.');

        Monkey\tearDown();
    }

    // ---------------------------------------------------------------
    // 3. Plugin header metadata (Requirements 5.1, 10.3)
    // ---------------------------------------------------------------

    public function testPluginHeaderContainsCorrectAuthorEmail(): void
    {
        $header = file_get_contents($this->pluginRoot . 'developer-license.php');

        $this->assertStringContainsString(
            'hello@ramonloganjr.com',
            $header,
            'Plugin header must contain the author email hello@ramonloganjr.com.'
        );
    }

    public function testPluginHeaderContainsCorrectDomainPath(): void
    {
        $header = file_get_contents($this->pluginRoot . 'developer-license.php');

        $this->assertMatchesRegularExpression(
            '/Domain\s*Path:\s*\/languages/',
            $header,
            'Plugin header must contain Domain Path: /languages.'
        );
    }
}
