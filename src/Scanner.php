<?php

declare(strict_types=1);

namespace LaraGuard\Audit;

use DateTimeImmutable;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class Scanner
{
    private DateTimeImmutable $today;

    public function __construct(?DateTimeImmutable $today = null)
    {
        $this->today = $today ?? new DateTimeImmutable('today');
    }

    /**
     * @return array<string, mixed>
     */
    public function scan(string $projectPath): array
    {
        $root = rtrim((string) realpath($projectPath) ?: $projectPath, '/\\');
        $composerPath = $root . '/composer.json';
        $lockPath = $root . '/composer.lock';

        if (!is_file($composerPath)) {
            throw new \RuntimeException("No composer.json found at: {$composerPath}");
        }

        $composer = json_decode((string) file_get_contents($composerPath), true, 512, JSON_THROW_ON_ERROR);
        $lock = is_file($lockPath)
            ? json_decode((string) file_get_contents($lockPath), true, 512, JSON_THROW_ON_ERROR)
            : null;

        $require = is_array($composer['require'] ?? null) ? $composer['require'] : [];
        $requireDev = is_array($composer['require-dev'] ?? null) ? $composer['require-dev'] : [];
        $allDeps = array_merge($require, $requireDev);

        $phpConstraint = (string) ($require['php'] ?? '');
        $platformPhp = (string) ($composer['config']['platform']['php'] ?? '');
        $laravelConstraint = (string) ($require['laravel/framework'] ?? '');

        $phpSource = $platformPhp !== '' ? $platformPhp : $phpConstraint;
        $phpVersion = $this->extractPhpMinor($phpSource);
        $phpAllowsNewer = $platformPhp === '' && (bool) preg_match('/(\^|>=)/', $phpConstraint);

        $lockedVersions = $this->extractLockedVersions($lock);
        $laravelVersionStr = $lockedVersions['laravel/framework'] ?? $laravelConstraint;
        $laravelMajorInt = $this->extractMajor($laravelVersionStr);
        $laravelMajor = $laravelMajorInt !== null ? (string) $laravelMajorInt : null;

        $carbonVerStr = $lockedVersions['nesbot/carbon'] ?? (string) ($allDeps['nesbot/carbon'] ?? '');
        $carbonMajor = $this->extractMajor($carbonVerStr);

        $phpEval = LifecycleCalendar::evaluateStatus('php', $phpVersion, $this->today);
        $laravelEval = LifecycleCalendar::evaluateStatus('laravel', $laravelMajor, $this->today);

        $abandonedPackages = $this->detectAbandonedInLock($lock);
        $riskPackages = $this->detectKnownRiskPackages($allDeps, $lockedVersions);
        $codeFindings = $this->scanPhpCodebase($root, $laravelMajorInt, $carbonMajor);
        $testStats = $this->countTests($root);
        $hasLegacyKernel = is_file($root . '/app/Http/Kernel.php');

        $riskScore = $this->computeRiskScore(
            $phpEval,
            $phpAllowsNewer,
            $laravelEval,
            count($abandonedPackages),
            count($riskPackages),
            $codeFindings,
            $testStats,
            $hasLegacyKernel
        );

        $grade = $this->scoreToGrade($riskScore);
        $estimate = $this->estimateEffort($laravelMajorInt, $phpEval, $testStats);

        return [
            'scanned_at' => $this->today->format('Y-m-d'),
            'project_name' => (string) ($composer['name'] ?? basename($root)),
            'php' => [
                'constraint' => $phpConstraint ?: 'unspecified',
                'platform_pin' => $platformPhp !== '' ? $platformPhp : null,
                'detected_minor' => $phpVersion,
                'allows_newer' => $phpAllowsNewer,
                'lifecycle' => $phpEval,
            ],
            'laravel' => [
                'constraint' => $laravelConstraint ?: 'unspecified',
                'detected_major' => $laravelMajor,
                'lifecycle' => $laravelEval,
                'has_legacy_http_kernel' => $hasLegacyKernel,
            ],
            'abandoned_packages' => $abandonedPackages,
            'known_risk_packages' => $riskPackages,
            'code_findings' => $codeFindings,
            'tests' => $testStats,
            'risk_score' => $riskScore,
            'grade' => $grade,
            'upgrade_estimate' => $estimate,
        ];
    }

    private function extractPhpMinor(string $constraint): ?string
    {
        if (preg_match('/(\d+\.\d+)/', $constraint, $m)) {
            return $m[1];
        }
        return null;
    }

    private function extractMajor(string $version): ?int
    {
        if (preg_match('/v?(\d+)(?:\.\d+)?/', $version, $m)) {
            return (int) $m[1];
        }
        return null;
    }

    /**
     * @param array<string, mixed>|null $lock
     * @return array<string, string>
     */
    private function extractLockedVersions(?array $lock): array
    {
        $map = [];
        if (!is_array($lock)) {
            return $map;
        }
        $all = array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []);
        foreach ($all as $pkg) {
            if (!empty($pkg['name']) && isset($pkg['version'])) {
                $map[(string) $pkg['name']] = (string) $pkg['version'];
            }
        }
        return $map;
    }

    /**
     * @param array<string, mixed>|null $lock
     * @return array<int, array{name: string, version: string, replacement: string}>
     */
    private function detectAbandonedInLock(?array $lock): array
    {
        $found = [];
        if (!is_array($lock)) {
            return $found;
        }
        $all = array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []);
        foreach ($all as $pkg) {
            if (!empty($pkg['abandoned'])) {
                $found[] = [
                    'name' => (string) ($pkg['name'] ?? 'unknown'),
                    'version' => (string) ($pkg['version'] ?? 'unknown'),
                    'replacement' => is_string($pkg['abandoned']) ? $pkg['abandoned'] : 'No official replacement listed',
                ];
            }
        }
        return $found;
    }

    /**
     * @param array<string, string> $deps
     * @param array<string, string> $lockedVersions
     * @return array<int, array{package: string, version: string, note: string}>
     */
    private function detectKnownRiskPackages(array $deps, array $lockedVersions): array
    {
        $known = LifecycleCalendar::knownRiskPackages();
        $found = [];
        foreach ($known as $pkg => $meta) {
            if (!isset($deps[$pkg])) {
                continue;
            }
            $verStr = $lockedVersions[$pkg] ?? (string) $deps[$pkg];
            $major = $this->extractMajor($verStr);
            if ($meta['min_safe_major'] === null || ($major !== null && $major < $meta['min_safe_major'])) {
                $found[] = [
                    'package' => $pkg,
                    'version' => $verStr,
                    'note' => $meta['note'],
                ];
            }
        }
        return $found;
    }

    /**
     * @return array<string, array{count: int, severity: string, description: string, samples: array<int, string>}>
     */
    private function scanPhpCodebase(string $root, ?int $laravelMajor, ?int $carbonMajor): array
    {
        $patterns = [
            'carbon3_diff_in' => [
                'regex' => '/->diffIn(Days|Hours|Minutes|Seconds|Months|Years)\s*\(/',
                'severity' => 'HIGH',
                'description' => 'Carbon 3 returns signed floats instead of absolute integers by default; verify date/billing logic before upgrading.',
                'max_laravel' => 10,
            ],
            'uuid_v7_shift' => [
                'regex' => '/\buse\s+HasUuids\b/',
                'severity' => 'MEDIUM',
                'description' => 'Laravel 12+ HasUuids defaults to UUIDv7 instead of UUIDv4; verify downstream API contracts before upgrading.',
                'max_laravel' => 11,
            ],
            'svg_image_validation' => [
                'regex' => "/(?:['\"][^'\"]*\\|image(?:\\||['\"])|['\"]image\\|[^'\"]*['\"]|Rule::imageFile\\s*\\()/",
                'severity' => 'LOW',
                'description' => 'Laravel 12+ image validation rule excludes SVGs by default unless explicitly permitted.',
                'max_laravel' => 11,
            ],
            'deprecated_route_controller_string' => [
                'regex' => "/Route::(?:get|post|put|patch|delete|any)\([^,]+,\s*['\"][A-Za-z0-9_\\\\]+@[A-Za-z0-9_]+['\"]/",
                'severity' => 'MEDIUM',
                'description' => 'Legacy string controller syntax (Controller@method); modernize to [Controller::class, \'method\'].',
                'max_laravel' => null,
            ],
            'raw_env_outside_config' => [
                'regex' => "/(?<![->:\w])env\s*\(\s*['\"]/",
                'severity' => 'MEDIUM',
                'description' => 'Direct env() calls outside config/ return null when php artisan config:cache is active.',
                'max_laravel' => null,
            ],
        ];

        $results = [];
        foreach ($patterns as $key => $meta) {
            $results[$key] = [
                'count' => 0,
                'severity' => $meta['severity'],
                'description' => $meta['description'],
                'samples' => [],
            ];
        }

        $scanDirs = ['app', 'routes'];
        foreach ($scanDirs as $dir) {
            $fullDir = $root . '/' . $dir;
            if (!is_dir($fullDir)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fullDir));
            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if ($file->isLink() || !$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                $content = (string) file_get_contents($file->getPathname());
                $relPath = ltrim(str_replace($root, '', $file->getPathname()), '/\\');
                foreach ($patterns as $key => $meta) {
                    if ($meta['max_laravel'] !== null && $laravelMajor !== null) {
                        if ($key === 'carbon3_diff_in') {
                            if ($laravelMajor > $meta['max_laravel'] && ($carbonMajor === null || $carbonMajor >= 3)) {
                                continue;
                            }
                        } elseif ($laravelMajor > $meta['max_laravel']) {
                            continue;
                        }
                    }
                    $matches = preg_match_all($meta['regex'], $content);
                    if ($matches && $matches > 0) {
                        $results[$key]['count'] += $matches;
                        if (count($results[$key]['samples']) < 5) {
                            $results[$key]['samples'][] = $relPath;
                        }
                    }
                }
            }
        }

        return array_filter($results, static fn (array $r): bool => $r['count'] > 0);
    }

    /**
     * @return array{test_files: int, app_php_files: int, ratio_percent: float}
     */
    private function countTests(string $root): array
    {
        $testFiles = $this->countPhpFiles($root . '/tests');
        $appFiles = $this->countPhpFiles($root . '/app');
        $ratio = $appFiles > 0 ? round(($testFiles / $appFiles) * 100, 1) : 0.0;

        return [
            'test_files' => $testFiles,
            'app_php_files' => $appFiles,
            'ratio_percent' => $ratio,
        ];
    }

    private function countPhpFiles(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $count = 0;
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (!$file->isLink() && $file->isFile() && $file->getExtension() === 'php') {
                $count++;
            }
        }
        return $count;
    }

    /**
     * @param array<string, mixed> $phpEval
     * @param array<string, mixed> $laravelEval
     * @param array<string, mixed> $codeFindings
     * @param array{test_files: int, app_php_files: int, ratio_percent: float} $testStats
     */
    private function computeRiskScore(
        array $phpEval,
        bool $phpAllowsNewer,
        array $laravelEval,
        int $abandonedCount,
        int $riskPkgCount,
        array $codeFindings,
        array $testStats,
        bool $hasLegacyKernel
    ): int {
        $phpWeights = [
            'EOL_EXPIRED' => 30,
            'EOL_IMMINENT' => 22,
            'SECURITY_ONLY' => $phpAllowsNewer ? 0 : 8,
            'ACTIVE' => 0,
            'UNKNOWN' => 12,
        ];
        $larWeights = [
            'EOL_EXPIRED' => 32,
            'EOL_IMMINENT' => 20,
            'SECURITY_ONLY' => 8,
            'ACTIVE' => 0,
            'UNKNOWN' => 12,
        ];

        $score = ($phpWeights[$phpEval['status']] ?? 10) + ($larWeights[$laravelEval['status']] ?? 10);
        $score += min(20, $abandonedCount * 7);
        $score += min(12, $riskPkgCount * 3);
        $score += min(12, count($codeFindings) * 3);

        if ($testStats['app_php_files'] >= 10) {
            if ($testStats['test_files'] === 0) {
                $score += 10;
            } elseif ($testStats['ratio_percent'] < 10.0) {
                $score += 5;
            }
        } elseif ($testStats['test_files'] === 0 && $testStats['app_php_files'] > 0) {
            $score += 10;
        }

        if ($hasLegacyKernel) {
            $score += 4;
        }

        return min(100, $score);
    }

    private function scoreToGrade(int $riskScore): string
    {
        return match (true) {
            $riskScore >= 75 => 'F (Critical Compliance & Upgrade Risk)',
            $riskScore >= 55 => 'D (High Risk - Immediate Action Needed)',
            $riskScore >= 35 => 'C (Moderate Risk - Plan Q1 Upgrade)',
            $riskScore >= 15 => 'B (Low Risk - Routine Maintenance)',
            default => 'A (Healthy & Supported)',
        };
    }

    /**
     * @param array<string, mixed> $phpEval
     * @param array{test_files: int, app_php_files: int, ratio_percent: float} $testStats
     * @return array{major_hops: int, suggested_tier: string, estimated_days: string}
     */
    private function estimateEffort(?int $laravelMajor, array $phpEval, array $testStats): array
    {
        $targetMajor = 13;
        $current = $laravelMajor ?? 11;
        $hops = max(0, $targetMajor - $current);
        $phpNeedsUpgrade = in_array($phpEval['status'], ['EOL_EXPIRED', 'EOL_IMMINENT'], true);

        if ($hops === 0 && !$phpNeedsUpgrade) {
            return [
                'major_hops' => 0,
                'suggested_tier' => 'Already Current — Monthly Laravel Care Plan ($249-$399/mo)',
                'estimated_days' => '1 day CI setup',
            ];
        }
        if ($hops <= 1 && ($testStats['test_files'] >= 5 || $testStats['ratio_percent'] >= 25.0)) {
            return [
                'major_hops' => $hops,
                'suggested_tier' => 'Free Health Audit -> Fixed Single-Hop Upgrade ($950-$1,600 intro)',
                'estimated_days' => '3-5 business days',
            ];
        }

        return [
            'major_hops' => $hops,
            'suggested_tier' => 'Free Health Audit -> Multi-Hop Upgrade & Stabilization ($1,800-$3,200 intro)',
            'estimated_days' => '7-14 business days',
        ];
    }
}
