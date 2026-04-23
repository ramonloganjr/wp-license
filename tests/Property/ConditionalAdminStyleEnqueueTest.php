<?php
/**
 * Property Test: Conditional Admin Style Enqueue
 *
 * **Validates: Requirements 6.9**
 *
 * Property 4: For any WordPress admin page hook string that does not match the
 * plugin's registered page slug (`toplevel_page_developer-contacts`), calling
 * the admin style enqueue function SHALL not enqueue any stylesheets. When the
 * hook does match, stylesheets SHALL be enqueued.
 */

namespace Tests\Property;

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;

class ConditionalAdminStyleEnqueueTest extends TestCase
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
        Functions\when('esc_html__')->returnArg();

        require_once __DIR__ . '/../../includes/admin.php';
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    /**
     * Build a generator for random hook strings that are NOT the target hook.
     *
     * Generates realistic WordPress admin hook strings that differ from
     * `toplevel_page_developer-contacts`.
     */
    private function nonMatchingHookGenerator()
    {
        return Generators::map(
            function (array $parts) {
                return $parts[0] . $parts[1];
            },
            Generators::tuple(
                Generators::elements(
                    'toplevel_page_',
                    'admin_page_',
                    'settings_page_',
                    'plugins_page_',
                    'tools_page_',
                    'users_page_',
                    'edit_page_',
                    'upload_page_',
                    'media_page_',
                    'themes_page_'
                ),
                Generators::elements(
                    'some-other-plugin',
                    'woocommerce',
                    'jetpack',
                    'akismet',
                    'contact-form-7',
                    'yoast-seo',
                    'developer-contacts-pro',
                    'developer-contact',
                    'my-custom-page',
                    'general-settings'
                )
            )
        );
    }

    /**
     * Property 4 (Part A): Non-matching hooks do not enqueue styles
     *
     * For any WordPress admin page hook string that does NOT match
     * `toplevel_page_developer-contacts`, calling dev_license_enqueue_admin_styles()
     * SHALL NOT enqueue any stylesheets.
     *
     * **Validates: Requirements 6.9**
     */
    public function testStylesNotEnqueuedForNonMatchingHooks(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                $this->nonMatchingHookGenerator()
            )
            ->then(function (string $hook): void {
                // Reset Brain Monkey between iterations.
                Monkey\tearDown();
                Monkey\setUp();

                // Track wp_enqueue_style calls.
                $enqueueCalls = [];

                Functions\when('wp_enqueue_style')->alias(function () use (&$enqueueCalls) {
                    $enqueueCalls[] = func_get_args();
                });

                // Call the function under test with a non-matching hook.
                dev_license_enqueue_admin_styles($hook);

                // Assert: wp_enqueue_style should NOT have been called.
                $this->assertEmpty(
                    $enqueueCalls,
                    "wp_enqueue_style was called for non-matching hook '{$hook}'. " .
                    "Expected no styles to be enqueued."
                );
            });
    }

    /**
     * Property 4 (Part B): Matching hook enqueues styles
     *
     * When the hook matches `toplevel_page_developer-contacts`, calling
     * dev_license_enqueue_admin_styles() SHALL enqueue stylesheets.
     *
     * **Validates: Requirements 6.9**
     */
    public function testStylesEnqueuedForMatchingHook(): void
    {
        // Reset Brain Monkey for a clean state.
        Monkey\tearDown();
        Monkey\setUp();

        // Track wp_enqueue_style calls.
        $enqueueCalls = [];

        Functions\when('wp_enqueue_style')->alias(function () use (&$enqueueCalls) {
            $enqueueCalls[] = func_get_args();
        });

        // Call the function under test with the correct hook.
        dev_license_enqueue_admin_styles('toplevel_page_developer-contacts');

        // Assert: wp_enqueue_style should have been called at least once.
        $this->assertNotEmpty(
            $enqueueCalls,
            "wp_enqueue_style was NOT called for the matching hook 'toplevel_page_developer-contacts'. " .
            "Expected styles to be enqueued."
        );

        // Assert: exactly 2 styles enqueued (Roboto font + admin-style.css).
        $this->assertCount(
            2,
            $enqueueCalls,
            "Expected exactly 2 wp_enqueue_style calls (Roboto font + admin-style.css), " .
            "but got " . count($enqueueCalls) . "."
        );
    }
}
