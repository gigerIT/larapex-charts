# Larapex Charts

<p align="center"><a href="https://packagist.org/packages/gigerit/larapex-charts"><img src="https://img.shields.io/packagist/v/gigerit/larapex-charts?style=for-the-badge" alt="Latest Stable Version"></a> <a href="https://packagist.org/packages/gigerit/larapex-charts"><img src="https://img.shields.io/packagist/dt/gigerit/larapex-charts?style=for-the-badge" alt="Total Downloads"></a> <a href="https://github.com/gigerit/larapex-charts/actions/workflows/ci.yml"><img src="https://img.shields.io/github/actions/workflow/status/gigerit/larapex-charts/ci.yml?style=for-the-badge" alt="GitHub Actions"></a> <a href="https://packagist.org/packages/gigerit/larapex-charts"><img src="https://img.shields.io/packagist/l/gigerit/larapex-charts?style=for-the-badge" alt="License"></a></p>

Larapex Charts is a Laravel wrapper for the ApexCharts JavaScript charting
library.

This package is the gigerIT-maintained fork of
`arielmejiadev/larapex-charts`. It continues the original package with ongoing
maintenance, compatibility updates, code cleanups, optimizations, and support
for current Laravel versions, including Laravel 13.

Version 11 has a smaller, stricter API than the original package; see
[Upgrading to version 11](#upgrading-to-version-11).

## Requirements

PHP 8.3 or later and Laravel 12 or 13 are required. Laravel 11 is no longer
supported; upgrade your application before installing this version.

## Installation

Install the maintained fork with Composer:

```bash
composer require gigerit/larapex-charts
```

The PHP namespace is `ArielMejiaDev\LarapexCharts`. The package conflicts with
`arielmejiadev/larapex-charts`, which uses the same namespace, so remove that
first.

## Upgrading to version 11

Charts are built the same way, but there is one import path, two chart classes
and one options array:

| Before | Version 11 |
| --- | --- |
| `use ArielMejiaDev\LarapexCharts\Facades\LarapexChart;`, the global `\LarapexChart` alias, `app('larapex-chart')` | `use ArielMejiaDev\LarapexCharts\LarapexChart;` |
| `(new LarapexChart)->lineChart()` and injected `LarapexChart $chart` | still work; prefer `LarapexChart::lineChart()` |
| Setters on `new LarapexChart` without a factory | start with a factory; the default was `donutChart()` |
| Types `PieChart`, `DonutChart`, `RadialChart`, `PolarAreaChart`, `MustAddSimpleData` | `SimpleChart` |
| Types `LineChart`, `AreaChart`, `BarChart`, `HorizontalBar`, `HeatMapChart`, `RadarChart`, `MustAddComplexData` | `SeriesChart` |
| A chart typed or checked (`instanceof`) as `LarapexChart` | `Chart` |
| `setDataset($data)` | `addData($data)`, once per series on series charts, or `setOptions(['series' => $series])` |
| `setMonochromeColor($color)` | `setColors([$color])` |
| `barChart()->setHorizontal(true)` | `horizontalBarChart()` |
| `setLabels()` on series charts | `setXAxis()` |
| `setXAxis()`, `setGrid()`, `setMarkers()`, `setStacked()`, `setShowXAxisLabels()`, `setShowYAxisLabels()` on simple charts | remove; they drew nothing there, though with a sparkline they shifted the chart by a few pixels |
| `setGrid(true)`, `setGrid(false)` | `setGrid()`, or no call |
| `toScriptOptions()`, `getOptions()` and the getters, such as `title()` or `colors()` | `options()`, such as `options()['title']['text']` |
| `id()` | the `id` property |
| `transformLabels()` | none |
| `LarapexChart::cdn()` without a chart | `Chart::cdn()`; `$chart->cdn()` still works |
| A class that extends `LarapexChart` or a chart type | a class that builds and returns a chart, as `make:chart` generates |

`make:chart` takes `--type`, and its 30 stubs became `simple.stub` and
`series.stub`. If your app has `stubs/charts/Default`, `Json` or `Vue`, move
your customizations to the new stubs and delete those directories; the command
fails until you do. If you published the views, republish them with
`php artisan vendor:publish --tag=larapex-charts-views --force`.

These results change without a code change:

- `setYAxis($min, $max)` without a tick count lets ApexCharts choose the ticks
  instead of drawing `$max` of them, which froze the browser on large values.
- `setMarkers()` and `setStroke()` without colors follow the chart's colors;
  strokes on pie, donut and heatmap charts are white.
- Repeated `setOptions()` calls accumulate, and an empty array in them no longer
  replaces an option object.
- Simple charts turn numeric strings into numbers and null into 0, and throw an
  error for other text. Lists lose gaps in their keys.
- A chart without data sends an empty `series` instead of null.

## ApexCharts version and license

`$chart->cdn()` returns `https://cdn.jsdelivr.net/npm/apexcharts@8`, which
serves the latest ApexCharts 8.x release. The local copy published with the
`larapex-charts-apexcharts-script` tag is ApexCharts 8.10.1; the version is in
the file header. Moving to a new ApexCharts major is a package change.

ApexCharts 5.2 and later are not MIT licensed. They are distributed under the
[ApexCharts License](https://apexcharts.com/license), which is free for
organizations under $2M USD in annual revenue, budget, or funding; larger
organizations need a commercial license. Check that your use complies before
loading either file. To load a specific version instead, replace
`$chart->cdn()` with your own script tag, such as
`https://cdn.jsdelivr.net/npm/apexcharts@4.7.0`, the last MIT-licensed release.

## Usage

### Basic example

In your controller add:

```php
use ArielMejiaDev\LarapexCharts\LarapexChart;

$chart = LarapexChart::donutChart()
    ->setTitle('Posts')
    ->addData([150, 120])
    ->setLabels(['Published', 'No Published']);
```

Then in your view (Blade file) add:

```php
 <!doctype html>
 <html lang="en">
 <head>
     <meta charset="UTF-8">
     <meta name="viewport"
           content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
     <meta http-equiv="X-UA-Compatible" content="ie=edge">
     <title>Chart Sample</title>
 </head>
 <body>
 
     {!! $chart->container() !!}
 
     <script src="{{ $chart->cdn() }}"></script>
 
     {{ $chart->script() }}
 </body>
 </html>
```

### More complex example

```php
$chart = LarapexChart::areaChart()
    ->setTitle('Total Users Monthly')
    ->setSubtitle('From January to March')
    ->setXAxis(['Jan', 'Feb', 'Mar'])
    ->addData([250, 700, 1200], 'Active Users')
    ->addData([100, 300, 650], 'New Users');
```

`pieChart()`, `donutChart()`, `radialChart()` and `polarAreaChart()` return a
`SimpleChart`, which takes one `addData([...])` call plus `setLabels([...])`.
`lineChart()`, `areaChart()`, `barChart()`, `horizontalBarChart()`,
`heatMapChart()` and `radarChart()` return a `SeriesChart`, which takes one
`addData([...], 'Series name')` call per series plus `setXAxis([...])`.

### Generated chart classes

```bash
php artisan make:chart MonthlyUsersChart --type=lineChart
```

`--type` is the factory name; the command asks when it is missing. Add `--vue`
or `--json` for a class that returns `toVue()` or `toJson()`. Publish the
`larapex-charts-stubs` tag to customize the templates.

### Custom ApexCharts options

Use `setOptions()` for ApexCharts options without a dedicated setter. They merge
over the generated options of Blade, JSON, and Vue output: nested objects merge
key by key, while lists and scalar values replace the generated ones.

```php
$chart = LarapexChart::areaChart()
    ->addData([250, 700, 1200], 'Active Users')
    ->setXAxis(['Jan', 'Feb', 'Mar'])
    ->setOptions([
        'tooltip' => ['enabled' => false],
        'xaxis' => ['labels' => ['rotate' => -45]],
    ]);
```

### Light and dark frontend themes

Every chart sends `chart.foreColor` from the `font_color` config and
`theme.mode` `light` by default. When the frontend switches between light and
dark themes, leave them unset so ApexCharts' or your app's theme colors apply:
set `font_color` to `null` in `config/larapex-charts.php`, or call
`setFontColor(null)` and `setTheme(null)` on a chart.

## Laravel Boost

This package ships a Laravel Boost skill for AI-assisted development. When an
application has both `gigerit/larapex-charts` and `laravel/boost` installed,
Boost can discover the package skill from
`resources/boost/skills/larapex-charts-development/SKILL.md` and install it for
supported agents during `php artisan boost:install` or
`php artisan boost:update --discover`.

## Contributing

This fork is maintained by gigerIT. Contributions that improve compatibility,
reliability, tests, documentation, or package hygiene are welcome.

Before submitting changes, run the test suite and static analysis:

```bash
composer test
composer test:types
```

The package was originally created by Ariel Mejia Dev.

## License

Larapex Charts is [MIT](./LICENSE.md) licensed. The bundled
`stubs/public/apexcharts.js` is ApexCharts, distributed under the
[ApexCharts License](https://apexcharts.com/license); see
[ApexCharts version and license](#apexcharts-version-and-license).

## Roadmap for future versions

- [ ] Add blade directive `@apexchartscdn`
- [ ] Add blade directive `@script($chart)`
- [ ] Expand `setOptions()` documentation with advanced ApexCharts examples
- [ ] Add ReactJS + Inertia Support
- [ ] Add More complex charts
- [ ] Add More complex boilerplate code using Laravel/Prompts
- [ ] Add more complex boilerplate code examples using Laravel Trends Package
