# Project Overview

Larapex Charts is a PHP library for Laravel apps. It wraps ApexCharts with a
fluent chart builder, publishable config/views/assets, and a `make:chart`
command for Blade, JSON, and Vue output.

Developed only by agents: optimize for searchable names, strict types, one way
to do each thing, few layers and speed, not for human readability.

## Repository Structure

- `.agents/skills/` repo-owned agent skills; `.claude/skills` and `CLAUDE.md`
  are symlinks to `.agents/skills/` and `AGENTS.md`, so edit the targets.
- `.github/` CI, Release Please, and Dependabot configuration.
- `config/` publishable `larapex-charts.php` config.
- `docs/adr/` architecture decision records; check them before proposing a
  structural refactor.
- `resources/boost/` Laravel Boost resources, including the distributed
  consumer skill.
- `src/` package source: factory, chart classes, provider, command, and
  `make:chart` stubs.
- `stubs/` publishable ApexCharts asset and Blade views.
- `tests/` PHPUnit/Testbench tests.

## Build & Development Commands

Run `composer install` once. The full local gate mirrors CI order and changes no
files:

```bash
vendor/bin/rector process --dry-run && composer lint:test && composer test:types && composer test
```

Other `composer.json` scripts: `lint` (Pint, rewrites files), `refactor`
(Rector, rewrites files), and `test-coverage` (HTML report in `coverage/`).
Before dependency metadata changes, run
`composer validate --no-check-publish --strict`.

Run a local CI-matrix slice. The first command edits `composer.json`, so restore
it before committing:

```bash
composer require \
  "laravel/framework:<version>" \
  "orchestra/testbench:<version>" \
  --no-interaction \
  --no-update
composer update --prefer-lowest --prefer-dist --no-interaction
composer update --prefer-stable --prefer-dist --no-interaction
vendor/bin/phpunit
```

> TODO: No dev server, debug command, or deploy command is configured.

## Code Style & Conventions

- PHP namespace stays `ArielMejiaDev\LarapexCharts\` for source and public API.
- Composer package is `gigerit/larapex-charts`; do not rename PHP imports to
  `Gigerit\...`.
- Fluent setters write ApexCharts options into `Chart::$options` and return
  `static`, so chains keep the `SimpleChart` or `SeriesChart` type.
- Preserve public names and return shapes for `container()`, `script()`,
  `options()`, `toJson()`, and `toVue()` unless the task explicitly changes API
  behavior.
- Commit messages follow Conventional Commits (`feat:`, `fix:`, `docs:`, `ci:`,
  `chore:`). Release Please derives versions and `CHANGELOG.md` from them, so
  `CHANGELOG.md` and `.release-please-manifest.json` change only in release PRs.

## Architecture Notes

```mermaid
flowchart LR
    Factory[LarapexChart static factories] --> Simple[SimpleChart: pie, donut, radial, polar area]
    Factory --> Series[SeriesChart: line, area, bar, horizontal bar, heatmap, radar]
    Simple --> Options[Chart::options]
    Series --> Options
    Options --> Output[script, toJson, toVue]
    Command[make:chart] --> Stub[app stubs/charts, then src/stubs/charts]
```

`Chart` holds the shared setters, defaults and outputs. Before changing a
setter, output, chart type, or stub, read
`.agents/skills/larapex-chart-api/SKILL.md`.

`src/stubs/charts/simple.stub` and `series.stub` are the only `make:chart`
stubs. The `larapex-charts-stubs` tag publishes them to an app's `stubs/charts`,
whose copies take precedence.

## Testing Strategy

- Tests use PHPUnit with Orchestra Testbench and `vendor/autoload.php`.
- PHPStan is configured at level 8 in `phpstan.neon.dist`; run it with
  `composer test:types`.
- `tests/ChartOutputTest.php` pins the full options of every factory and setter,
  input normalization, and each output.
- `tests/PublishAndMakeChartTest.php` publishes every resource and runs every
  class `make:chart` generates.
- Testbench's app directory persists in `vendor/` between tests;
  `tests/TestCase.php` deletes published copies that would shadow package files.
- `phpunit.xml.dist` randomizes order and fails on warnings, risky tests, and
  empty suites.
- CI checks Rector and Pint without changing source, then PHPStan, then PHPUnit
  in five jobs at the edges of the supported range: PHP 8.3 `prefer-lowest` and
  PHP 8.5 `prefer-stable`, each on Laravel 12 and 13, and one Windows job. Pull
  requests and pushes to `master` run CI; release automation runs only on
  default-branch pushes.
- No end-to-end/browser suite is configured.

## Security & Compliance

- MIT license; see `LICENSE.md`. The bundled `stubs/public/apexcharts.js` is
  npm `apexcharts` `dist/apexcharts.min.js` (version in its header) under the
  non-MIT ApexCharts License. When updating it, verify the tarball against the
  registry integrity hash, keep the `cdn()` major pin in step, and update the
  version in `README.md` and the Boost skill. PHPUnit never runs ApexCharts, so
  for a new major render every chart type's `script()` output on the old and
  new asset in headless Chromium (`--headless=new --dump-dom
  --virtual-time-budget=15000 --allow-file-access-from-files`) and compare JS
  errors and drawn SVG.
- No secrets or `.env` files are required for normal package work.
- Do not commit credentials, tokens, private registry auth, or local `.env`.
- `composer.lock` is ignored; CI resolves dependencies for the selected matrix.
- If blocked by a bug/gap in a dependency owned by `gigerit` (`gigerit/*`,
  `@gigerit/*`, or author/provider/creator starts with `gigerit`), do not patch
  around it here. Stop and report package, version, blocker, expected/actual,
  repro/code path, and suggested dependency fix. Continue only after dependency
  fix or explicit user workaround approval.

## Agent Guardrails

- Shared worktree: do not revert, clean, stage, move, delete, or reformat
  unrelated user/agent changes. If overlap exists, preserve other work and make
  the smallest compatible edit.
- Keep repo clean: no temporary files, dead code, dead files, or needless dirs.
- Do not run destructive git commands unless explicitly requested.
- Keep changes compatible with Composer constraints: PHP `^8.3`,
  `illuminate/support` `^12.0|^13.0`, Testbench `^10.0|^11.1`,
  PHPUnit `^11.5.50|^12.5.8|^13.0.3`, PHPStan `^2.1`.
- Chart API or output-builder changes need tests for affected Blade, JSON, and
  Vue surfaces.
- Do not add tooling, generated files, or broad refactors unless requested.
- User-facing behavior changes update the distributed consumer skill
  `resources/boost/skills/larapex-charts-development/SKILL.md`, and `README.md`
  where it covers the topic.

## Extensibility Hooks

- Laravel auto-discovers the provider through `composer.json`.
- Laravel Boost can discover
  `resources/boost/skills/larapex-charts-development/SKILL.md` in consuming apps
  that install this package and `laravel/boost`.
- Consumers can publish config, views, local ApexCharts asset, and
  stubs through service-provider publish tags.
- Config controls default font family, font color, and palette.
- `make:chart` takes the factory name as `--type`, and `--vue` or `--json`,
  never both.
- Default CDN helper returns `https://cdn.jsdelivr.net/npm/apexcharts@8`,
  pinned to the bundled asset's ApexCharts major.

> TODO: No feature flags or package-specific environment variables were found.

## Further Reading

- `README.md` install, usage examples, and roadmap.
- `composer.json` metadata, autoloading, scripts, and Laravel auto-discovery.
- `phpstan.neon.dist` PHPStan level and analysis paths.
- `phpunit.xml.dist` PHPUnit configuration.
- `.github/workflows/ci.yml` CI matrix and Release Please workflow.
- `release-please-config.json` and `.release-please-manifest.json` release setup.
- `config/larapex-charts.php` configurable defaults.
- `src/Chart.php` shared setters, defaults, options merge, and outputs.
- `src/LarapexChartsServiceProvider.php` config, publish tags, and views.
- `src/Console/ChartMakeCommand.php` generated chart behavior.
