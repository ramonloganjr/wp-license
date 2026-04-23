<?php
/**
 * Unit Tests: CTA rendering
 *
 * Validates: Requirements 4.1, 4.2, 4.3, 4.4
 *
 * Verifies that the CTA module renders developer contact links
 * with correct attributes, protocols, and distinct dashicon classes.
 */

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;

class CtaRenderingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        // Mock WordPress escaping/translation functions.
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_html')->returnArg();
        Functions\when('esc_html__')->returnArg();

        require_once __DIR__ . '/../../includes/cta.php';
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    /**
     * Requirement 4.1: Website link opens in a new tab with security attributes.
     */
    public function testWebsiteLinkHasTargetBlankAndNoopener(): void
    {
        $html = dev_license_render_cta();

        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    /**
     * Requirement 4.2: Email link uses mailto: protocol with correct address.
     */
    public function testEmailLinkUsesMailtoProtocol(): void
    {
        $html = dev_license_render_cta();

        $this->assertStringContainsString('mailto:hello@ramonloganjr.com', $html);
    }

    /**
     * Requirement 4.3: Phone link uses tel: protocol.
     */
    public function testPhoneLinkUsesTelProtocol(): void
    {
        $html = dev_license_render_cta();

        $this->assertMatchesRegularExpression('/href="tel:\+?\d+"/', $html);
    }

    /**
     * Requirement 4.4: Each CTA has a distinct dashicon class.
     */
    public function testEachCtaHasDistinctDashiconClass(): void
    {
        $html = dev_license_render_cta();

        $this->assertStringContainsString('dashicons-admin-site-alt3', $html);
        $this->assertStringContainsString('dashicons-email-alt', $html);
        $this->assertStringContainsString('dashicons-phone', $html);

        // Verify all three are distinct (they are different strings, but confirm
        // each appears exactly once to ensure no duplication).
        $this->assertSame(1, substr_count($html, 'dashicons-admin-site-alt3'));
        $this->assertSame(1, substr_count($html, 'dashicons-email-alt'));
        $this->assertSame(1, substr_count($html, 'dashicons-phone'));
    }
}
