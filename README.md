# LaraGuard Audit (`laraguard/audit`)

Zero-dependency PHP CLI tool that scans any Laravel repository in seconds for:
- **Official PHP End-of-Life (EOL) status** (e.g., PHP 8.2 security support ends **December 31, 2026**)
- **Official Laravel EOL status** (Laravel 10 & 11 EOL; Laravel 12 security support ends **February 24, 2027**)
- **Abandoned `composer.lock` dependencies** & high-friction legacy packages
- **Breaking-change upgrade patterns** (Carbon 3 `diffIn*` signed floats, Laravel 12+ `HasUuids` UUIDv7 defaults, SVG image validation changes, legacy `Http/Kernel.php`, `env()` outside `config/`)
- **Test-suite safety ratio** & **0–100 Upgrade Risk Score (Grade A–F)**

## Install (Zero Dependencies, PHP 8.1+)

```bash
composer global require laraguard/audit
# or run inside a project:
composer require --dev laraguard/audit
```

## Usage

```bash
# Terminal summary
vendor/bin/laraguard-audit .

# Executive Markdown brief (share with CTO / client / agency)
vendor/bin/laraguard-audit . --format=markdown > upgrade-audit.md

# Machine-readable JSON for CI pipelines
vendor/bin/laraguard-audit . --format=json
```

Exit codes:
- `0` — Risk score below critical threshold (<75)
- `2` — Critical EOL/upgrade risk (>=75) — ideal for CI compliance gates
- `1` — Execution/path error

## Need a Fixed-Scope Zero-Downtime Upgrade or Monthly Care Plan?
LaraGuard offers fixed-price Laravel 10/11/12 → Laravel 13 & PHP 8.3/8.4 upgrade sprints, automated monthly Care Plans, and silent white-label partnerships for US/UK digital agencies.

MIT License.
