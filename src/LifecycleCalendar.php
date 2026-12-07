<?php

declare(strict_types=1);

namespace LaraGuard\Audit;

use DateTimeImmutable;

/**
 * Verified official PHP (php.net) and Laravel (laravel.com) support lifecycle dates.
 */
final class LifecycleCalendar
{
    /**
     * @return array<string, array{bug_fixes_until: string, security_until: string}>
     */
    public static function phpVersions(): array
    {
        return [
            '7.4' => ['bug_fixes_until' => '2021-11-28', 'security_until' => '2022-11-28'],
            '8.0' => ['bug_fixes_until' => '2022-11-26', 'security_until' => '2023-11-26'],
            '8.1' => ['bug_fixes_until' => '2023-11-25', 'security_until' => '2025-12-31'],
            '8.2' => ['bug_fixes_until' => '2024-12-31', 'security_until' => '2026-12-31'],
            '8.3' => ['bug_fixes_until' => '2025-12-31', 'security_until' => '2027-12-31'],
            '8.4' => ['bug_fixes_until' => '2026-12-31', 'security_until' => '2028-12-31'],
            '8.5' => ['bug_fixes_until' => '2027-12-31', 'security_until' => '2029-12-31'],
        ];
    }

    /**
     * @return array<string, array{bug_fixes_until: string, security_until: string, php_requirement: string}>
     */
    public static function laravelVersions(): array
    {
        return [
            '8'  => ['bug_fixes_until' => '2022-07-26', 'security_until' => '2023-01-24', 'php_requirement' => '7.3-8.1'],
            '9'  => ['bug_fixes_until' => '2023-08-08', 'security_until' => '2024-02-06', 'php_requirement' => '8.0-8.2'],
            '10' => ['bug_fixes_until' => '2024-08-06', 'security_until' => '2025-02-04', 'php_requirement' => '8.1-8.3'],
            '11' => ['bug_fixes_until' => '2025-09-03', 'security_until' => '2026-03-12', 'php_requirement' => '8.2-8.4'],
            '12' => ['bug_fixes_until' => '2026-08-13', 'security_until' => '2027-02-24', 'php_requirement' => '8.2-8.5'],
            '13' => ['bug_fixes_until' => '2027-09-17', 'security_until' => '2028-03-17', 'php_requirement' => '8.3-8.5'],
        ];
    }

    /**
     * Version-aware risk packages: min_safe_major = null means always legacy/abandoned.
     *
     * @return array<string, array{min_safe_major: int|null, note: string}>
     */
    public static function knownRiskPackages(): array
    {
        return [
            'fideloper/proxy' => ['min_safe_major' => null, 'note' => 'Merged into Laravel core (Illuminate\\Http\\Middleware\\TrustProxies).'],
            'fruitcake/laravel-cors' => ['min_safe_major' => null, 'note' => 'Merged into Laravel core since Laravel 9.2.'],
            'laravelcollective/html' => ['min_safe_major' => null, 'note' => 'Officially abandoned; replace with Blade components or spatie/laravel-html.'],
            'swiftmailer/swiftmailer' => ['min_safe_major' => null, 'note' => 'Abandoned; Laravel 9+ requires Symfony Mailer.'],
            'facade/ignition' => ['min_safe_major' => null, 'note' => 'Replaced by spatie/laravel-ignition or Laravel built-in renderer.'],
            'doctrine/dbal' => ['min_safe_major' => 4, 'note' => 'Legacy doctrine/dbal (<4) often causes conflicts during Laravel 11-13 upgrades.'],
            'nesbot/carbon' => ['min_safe_major' => 3, 'note' => 'Carbon <3.0 requires migration to Carbon 3 (signed float diffIn* changes).'],
            'nunomaduro/collision' => ['min_safe_major' => 8, 'note' => 'Collision <8.0 requires major bump alongside Laravel 11-13 and PHPUnit 11.'],
            'tymon/jwt-auth' => ['min_safe_major' => null, 'note' => 'Frequently lags Laravel major releases; verify php-open-source-saver/jwt-auth or Sanctum.'],
        ];
    }

    /**
     * @return array{status: string, days_remaining: int|null, security_until: string|null}
     */
    public static function evaluateStatus(string $type, ?string $version, ?DateTimeImmutable $today = null): array
    {
        $now = $today ?? new DateTimeImmutable('today');
        $map = $type === 'php' ? self::phpVersions() : self::laravelVersions();

        if ($version === null || !isset($map[$version])) {
            return ['status' => 'UNKNOWN', 'days_remaining' => null, 'security_until' => null];
        }

        $entry = $map[$version];
        $securityEnd = new DateTimeImmutable($entry['security_until']);
        $bugEnd = new DateTimeImmutable($entry['bug_fixes_until']);
        $diff = (int) $now->diff($securityEnd)->format('%r%a');

        if ($diff < 0) {
            $status = 'EOL_EXPIRED';
        } elseif ($diff <= 90) {
            $status = 'EOL_IMMINENT';
        } elseif ($now > $bugEnd) {
            $status = 'SECURITY_ONLY';
        } else {
            $status = 'ACTIVE';
        }

        return [
            'status' => $status,
            'days_remaining' => $diff,
            'security_until' => $entry['security_until'],
        ];
    }
}
