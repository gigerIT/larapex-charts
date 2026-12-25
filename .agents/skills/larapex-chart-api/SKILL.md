---
name: larapex-chart-api
description: Use when adding or changing a chart setter, ApexCharts option, output (container/script/toJson/toVue), chart type, or make:chart stub in this package's source.
---

# Larapex Chart API

How setters become ApexCharts options, and every place a change must land. `resources/boost/skills/larapex-charts-development/SKILL.md` is the guide for apps that use the package: keep it in sync.

## State and outputs

- `Chart::$options` is the generated ApexCharts options array; its defaults are in `Chart::__construct()`, partly from `larapex-charts.*` config. A test that changes config must build its chart afterwards.
- `options()` adds `chart.id` from the public `$id` and merges `setOptions()` overrides last, so overrides win whatever the call order. `script()`, `toJson()` and `toVue()` all project `options()`.
- A setter replaces the option objects it owns, so an omitted argument drops the value of an earlier call. It keeps keys another setter owns, such as `yaxis.labels` in `setYAxis()`.
- ApexCharts fails silently or throws on input PHP code produces easily: strings or null as simple values, null labels, categories or names, arrays with gaps in their keys (JSON objects), and `[]` where it reads an object. Setters normalize these; give a new array parameter `array_values()`.
- Leave an option out when the caller gave no value for it, so ApexCharts chooses.
- Put a setter in `Chart` when a simple chart draws it, else in `SeriesChart`. PHPUnit does not run ApexCharts, so check in Chromium as `AGENTS.md` describes.

## Adding an option

1. A setter returning `static`, writing into `$this->options`; a default in `Chart::__construct()` when it must differ from ApexCharts'.
2. In `tests/ChartOutputTest.php`: chain it in `seriesChartThroughEverySetter()`, whose return type makes `composer test:types` catch a setter that widens the type, and extend `every_setter_reaches_the_options()`. A default also goes into `each_factory_returns_its_chart_class_with_default_options()`.
3. The setter list in the Boost skill; `README.md` only when it covers the topic.

## Adding a chart type

1. A static factory on `LarapexChart`, returning `SimpleChart` or `SeriesChart`.
2. Its name in `ChartMakeCommand::FACTORIES`, which selects `simple.stub` or `series.stub` from `src/stubs/charts/`.
3. A line in `ChartOutputTest::factories()`, which also drives the `make:chart` tests. That list is written by hand so it checks the command's list.
4. The factory lists in `README.md`, the Boost skill, the class docblock and the `AGENTS.md` diagram.
5. The generated class drawn in Chromium: PHPUnit passes even when the type needs other data than the stub's, such as treemap's `x`/`y` points.
