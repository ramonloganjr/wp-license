<?php
/**
 * Unit Tests: Admin menu registration
 *
 * Validates: Requirements 8.1, 8.2
 *
 * Verifies that the admin module registers a top-level menu page
 * with the correct title, icon, position, and capability.
 */

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;

class AdminMenuRegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        // Mock WordPress translation functions used by admin.php.
        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_attr__')->returnArg();
        Functions\when('esc_html')->returnArg();

        // Stub add_action so the file-level hook registrations don't fail.
        Functions\when('add_action')->justReturn();

        require_once __DIR__ . '/../../includes/admin.php';
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    /**
     * Requirement 8.1: Menu registered with title "Dev Info" and dashicons-superhero at position 80.
     * Requirement 8.2: Menu requires manage_options capability.
     */
    public function testAddMenuPageCalledWithCorrectArguments(): void
    {
        Functions\expect('add_menu_page')
            ->once()
            ->with(
                'Dev Info',           // page title
                'Dev Info',           // menu title
                'manage_options',     // capability
                'developer-contacts', // menu slug
                'dev_license_admin_page', // callback
                'dashicons-superhero',    // icon
                80                        // position
            );

        dev_license_add_admin_menu();

        // Verify Mockery expectations (counted as a PHPUnit assertion).
        $this->assertConditionsMet();
    }

    /**
     * Assert that all Mockery expectations have been met.
     */
    protected function assertConditionsMet(): void
    {
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
        \Mockery::close();
    }
}
