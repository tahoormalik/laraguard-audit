<?php

declare(strict_types=1);

namespace LaraGuard\Audit;

final class ReportRenderer
{
    /**
     * @param array<string, mixed> $report
     */
    public function toTerminal(array $report): string
    {
        $lines = [];
        $lines[] = str_repeat('=', 66);
        $lines[] = '  LARAGUARD AUDIT — PHP & LARAVEL EOL / UPGRADE RISK SNAPSHOT';
        $lines[] = str_repeat('=', 66);
        $lines[] = sprintf('  Project:    %s', $report['project_name']);
        $lines[] = sprintf('  Scan Date:  %s', $report['scanned_at']);
        $lines[] = sprintf('  Risk Score: %d / 100  |  Grade: %s', $report['risk_score'], $report['grade']);
        $lines[] = str_repeat('-', 66);

        $php = $report['php'];
        $lar = $report['laravel'];
        $lines[] = sprintf(
            '  PHP:        %s (detected %s) -> %s (Security EOL: %s, %s days)',
            $php['constraint'],
            $php['detected_minor'] ?? 'unknown',
            $php['lifecycle']['status'],
            $php['lifecycle']['security_until'] ?? 'n/a',
            $php['lifecycle']['days_remaining'] ?? 'n/a'
        );
        $lines[] = sprintf(
            '  Laravel:    %s (detected v%s) -> %s (Security EOL: %s, %s days)',
            $lar['constraint'],
            $lar['detected_major'] ?? 'unknown',
            $lar['lifecycle']['status'],
            $lar['lifecycle']['security_until'] ?? 'n/a',
            $lar['lifecycle']['days_remaining'] ?? 'n/a'
        );
        $lines[] = sprintf(
            '  Test Suite: %d test files / %d app PHP files (%.1f%% file ratio)',
            $report['tests']['test_files'],
            $report['tests']['app_php_files'],
            $report['tests']['ratio_percent']
        );
        $lines[] = str_repeat('-', 66);

        $lines[] = sprintf('  Abandoned Lock Packages: %d', count($report['abandoned_packages']));
        foreach ($report['abandoned_packages'] as $pkg) {
            $lines[] = sprintf('    - %s (%s) -> %s', $pkg['name'], $pkg['version'], $pkg['replacement']);
        }

        $lines[] = sprintf('  High-Friction Legacy Packages: %d', count($report['known_risk_packages']));
        foreach ($report['known_risk_packages'] as $pkg) {
            $lines[] = sprintf('    - %s (%s): %s', $pkg['package'], $pkg['version'], $pkg['note']);
        }

        $lines[] = sprintf('  Breaking-Change Code Patterns: %d categories', count($report['code_findings']));
        foreach ($report['code_findings'] as $key => $finding) {
            $lines[] = sprintf(
                '    - [%s] %s (%d hits): %s',
                $finding['severity'],
                $key,
                $finding['count'],
                $finding['description']
            );
        }

        $lines[] = str_repeat('-', 66);
        $lines[] = sprintf('  Recommended Path: %s', $report['upgrade_estimate']['suggested_tier']);
        $lines[] = sprintf('  Estimated Effort: %s', $report['upgrade_estimate']['estimated_days']);
        $lines[] = str_repeat('=', 66);
        $lines[] = '  Need a fixed-price zero-downtime upgrade or monthly Care Plan?';
        $lines[] = '  Run with --format=markdown to export a shareable executive brief.';
        $lines[] = '';

        return implode(PHP_EOL, $lines);
    }

    /**
     * @param array<string, mixed> $report
     */
    public function toMarkdown(array $report): string
    {
        $md = [];
        $md[] = "# LaraGuard Upgrade & EOL Risk Audit: `{$report['project_name']}`";
        $md[] = '';
        $md[] = "- **Audit Date:** {$report['scanned_at']}";
        $md[] = "- **Overall Risk Score:** **{$report['risk_score']} / 100** — **{$report['grade']}**";
        $md[] = "- **Recommended Next Step:** {$report['upgrade_estimate']['suggested_tier']} ({$report['upgrade_estimate']['estimated_days']})";
        $md[] = '';
        $md[] = '## 1. Runtime & Framework Compliance Status';
        $md[] = '| Layer | Constraint | Detected | Status | Security EOL | Days Remaining |';
        $md[] = '| :--- | :--- | :--- | :--- | :--- | :---: |';
        $md[] = sprintf(
            '| PHP | `%s` | `%s` | **%s** | %s | %s |',
            $report['php']['constraint'],
            $report['php']['detected_minor'] ?? 'unknown',
            $report['php']['lifecycle']['status'],
            $report['php']['lifecycle']['security_until'] ?? 'N/A',
            $report['php']['lifecycle']['days_remaining'] ?? 'N/A'
        );
        $md[] = sprintf(
            '| Laravel | `%s` | `v%s` | **%s** | %s | %s |',
            $report['laravel']['constraint'],
            $report['laravel']['detected_major'] ?? 'unknown',
            $report['laravel']['lifecycle']['status'],
            $report['laravel']['lifecycle']['security_until'] ?? 'N/A',
            $report['laravel']['lifecycle']['days_remaining'] ?? 'N/A'
        );
        $md[] = '';
        $md[] = '## 2. Dependency & Test Coverage Diagnostics';
        $md[] = sprintf(
            '- **Test Coverage Proxy:** %d test files vs. %d application PHP files (%.1f%% ratio).',
            $report['tests']['test_files'],
            $report['tests']['app_php_files'],
            $report['tests']['ratio_percent']
        );
        $md[] = sprintf(
            '- **Legacy `app/Http/Kernel.php`:** %s',
            $report['laravel']['has_legacy_http_kernel'] ? 'Present (requires Laravel 11+ streamlined bootstrap review)' : 'Not present'
        );
        $md[] = '';

        if (!empty($report['abandoned_packages'])) {
            $md[] = '### Abandoned Packages in `composer.lock`';
            foreach ($report['abandoned_packages'] as $pkg) {
                $md[] = "- `{$pkg['name']}` (`{$pkg['version']}`) — Replacement: {$pkg['replacement']}";
            }
            $md[] = '';
        }

        if (!empty($report['known_risk_packages'])) {
            $md[] = '### High-Friction Upgrade Dependencies';
            foreach ($report['known_risk_packages'] as $pkg) {
                $md[] = "- `{$pkg['package']}` (`{$pkg['version']}`): {$pkg['note']}";
            }
            $md[] = '';
        }

        if (!empty($report['code_findings'])) {
            $md[] = '## 3. Breaking-Change Code Patterns Detected';
            foreach ($report['code_findings'] as $key => $finding) {
                $samples = implode(', ', array_map(static fn (string $s): string => "`{$s}`", $finding['samples']));
                $md[] = "- **[{$finding['severity']}] `{$key}`** ({$finding['count']} occurrences): {$finding['description']} *(e.g. {$samples})*";
            }
            $md[] = '';
        }

        return implode(PHP_EOL, $md);
    }
}
