<?php

declare(strict_types=1);

namespace LaraGuard\Audit;

final class ConsoleApplication
{
    /**
     * @param array<int, string> $argv
     */
    public function run(array $argv): int
    {
        $path = getcwd() ?: '.';
        $format = 'terminal';

        foreach (array_slice($argv, 1) as $arg) {
            if ($arg === '--help' || $arg === '-h') {
                echo "Usage: laraguard-audit [project-path] [--format=terminal|markdown|json]\n";
                return 0;
            }
            if (str_starts_with($arg, '--format=')) {
                $format = substr($arg, 9);
            } elseif (!str_starts_with($arg, '-')) {
                $path = $arg;
            }
        }

        try {
            $scanner = new Scanner();
            $report = $scanner->scan($path);
            $renderer = new ReportRenderer();

            if ($format === 'json') {
                echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
            } elseif ($format === 'markdown') {
                echo $renderer->toMarkdown($report) . PHP_EOL;
            } else {
                echo $renderer->toTerminal($report);
            }

            return $report['risk_score'] >= 75 ? 2 : 0;
        } catch (\Throwable $e) {
            fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
            return 1;
        }
    }
}
