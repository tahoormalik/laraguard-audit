<?php

declare(strict_types=1);

namespace LaraGuard\Audit\Tests;

use DateTimeImmutable;
use LaraGuard\Audit\Scanner;
use PHPUnit\Framework\TestCase;

final class ScannerTest extends TestCase
{
    public function testFlagsExpiredAndImminentLegacyLaravelApp(): void
    {
        $scanner = new Scanner(new DateTimeImmutable('2026-12-07'));
        $report = $scanner->scan(__DIR__ . '/fixtures/legacy-laravel-app');

        $this->assertSame('acme/legacy-billing-portal', $report['project_name']);
        $this->assertSame('8.2', $report['php']['detected_minor']);
        $this->assertSame('EOL_IMMINENT', $report['php']['lifecycle']['status']);
        $this->assertSame(24, $report['php']['lifecycle']['days_remaining']);

        $this->assertSame('11', $report['laravel']['detected_major']);
        $this->assertSame('EOL_EXPIRED', $report['laravel']['lifecycle']['status']);
        $this->assertTrue($report['laravel']['has_legacy_http_kernel']);

        $this->assertCount(2, $report['abandoned_packages']);
        $this->assertArrayHasKey('uuid_v7_shift', $report['code_findings']);
        $this->assertArrayHasKey('svg_image_validation', $report['code_findings']);
        $this->assertGreaterThanOrEqual(75, $report['risk_score']);
        $this->assertStringStartsWith('F', $report['grade']);
    }
}
