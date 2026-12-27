---
name: larapex-charts-development
description: Use when working with Larapex Charts in Laravel apps, including chart builders, Blade rendering, JSON or Vue chart output, make:chart stubs, published assets, config, or upgrading to version 11 of gigerit/larapex-charts.
---

# Larapex Charts Development

## Core Rules

Larapex Charts is a Laravel wrapper around ApexCharts. It is installed as `gigerit/larapex-charts`; its PHP namespace is `ArielMejiaDev\LarapexCharts`.

- Import `ArielMejiaDev\LarapexCharts\LarapexChart` and start every chart with one of its static factories. There is no facade, alias or container binding.
- Ignore documentation of the original `arielmejiadev/larapex-charts`: version 11 removed its getters, `setDataset()`, `setMonochromeColor()`, `setHorizontal()` and per-type chart classes. The package README's upgrade guide maps old calls to new ones.
- Include ApexCharts once on pages that render Blade charts, either from `$chart->cdn()` (`Chart::cdn()` in a layout without a chart) or the published local asset.

## Creating Charts

```php
use ArielMejiaDev\LarapexCharts\LarapexChart;

$chart = LarapexChart::lineChart()
    ->setTitle('Monthly Signups')
    ->setSubtitle('Current year')
    ->setXAxis(['Jan', 'Feb', 'Mar'])
    ->addData([42, 58, 75], 'Users');
```

A `SimpleChart` takes one value per label:

```php
$chart = LarapexChart::donutChart()
    ->setTitle('Posts')
    ->setLabels(['Published', 'Draft'])
    ->addData([150, 40]);
```

A `SeriesChart` takes one or more named series:

```php
$chart = LarapexChart::barChart()
    ->setTitle('Revenue')
    ->setXAxis(['Q1', 'Q2', 'Q3'])
    ->addData([12000, 18000, 21000], 'Subscriptions')
    ->addData([3000, 5000, 6500], 'Services');
```

| Factories | Returns | Data |
| --- | --- | --- |
| `pieChart()`, `donutChart()`, `radialChart()`, `polarAreaChart()` | `SimpleChart` | one `addData([...])` plus `setLabels([...])`; a second `addData()` replaces the first |
| `lineChart()`, `areaChart()`, `barChart()`, `horizontalBarChart()`, `heatMapChart()`, `radarChart()` | `SeriesChart` | one `addData([...], 'Series name')` per series plus `setXAxis([...])` |

Query results and filtered collections can be passed as they are: numeric strings become numbers on simple charts, null is 0 there and a gap in a series, and array keys are dropped. When you filter data, filter its labels or categories the same way.

## Rendering

For Blade output, pass the chart to the view and render the container, ApexCharts script, and chart script:

```blade
{!! $chart->container() !!}

<script src="{{ $chart->cdn() }}"></script>
{!! $chart->script() !!}
```

Use `toJson()` when an endpoint should return ApexCharts options:

```php
return $chart->toJson();
```

Use `toVue()` when passing chart props to a Vue/ApexCharts component:

```php
$usersChart = $chart->toVue();
```

`toVue()` returns `height`, `width`, `type`, `options`, and `series`. A Vue component should pass all five to `vue3-apexcharts`/`apexchart` as props: `:height="chart.height"`, `:width="chart.width"`, `:type="chart.type"`, `:options="chart.options"`, and `:series="chart.series"`. The component's own `height` and `width` props take precedence over `options`, so leaving them unbound ignores `setHeight()`, `setWidth()`, and matching `setOptions()` overrides.

`toJson()` returns an `Illuminate\Http\JsonResponse` with `id` and `options`; `options` includes `series`. `options()` returns the same options as an array, for tests or further processing.

## Configuration and Publishing

Publish only what the application needs:

```bash
php artisan vendor:publish --tag=larapex-charts-config
php artisan vendor:publish --tag=larapex-charts-views
php artisan vendor:publish --tag=larapex-charts-apexcharts-script
php artisan vendor:publish --tag=larapex-charts-stubs
```

The config file controls default `font_family`, `font_color`, and chart colors. Prefer config defaults for app-wide styling and per-chart setters such as `setColors()`, `setFontFamily()`, and `setFontColor()` for chart-specific overrides.

Use hex strings or these `LarapexChart` constants for palettes: `COLOR_OCEAN_BLUE`, `COLOR_MINT_GREEN`, `COLOR_AMBER_ORANGE`, `COLOR_CORAL_RED`, `COLOR_AMETHYST_PURPLE`, `COLOR_CYAN_SKY`, `COLOR_NAVY_BLUE`, `COLOR_ROSE_PINK`, `COLOR_SILVER_GRAY`, `COLOR_ROYAL_BLUE`, `COLOR_AZURE_BLUE`, `COLOR_TEAL_TURQUOISE`, and `COLOR_PERIWINKLE_BLUE`.

To host ApexCharts locally instead of using the CDN, publish `larapex-charts-apexcharts-script` and reference `public/vendor/larapex-charts/apexcharts.js` from Blade:

```blade
<script src="{{ asset('vendor/larapex-charts/apexcharts.js') }}"></script>
```

`cdn()` loads the latest ApexCharts 8.x release, and the published local asset is ApexCharts 8.10.1. ApexCharts 5.2 and later use the ApexCharts License, which is free only for organizations under $2M USD in annual revenue, budget, or funding; tell the user about it when adding ApexCharts to an app. `https://cdn.jsdelivr.net/npm/apexcharts@4.7.0` is the last MIT-licensed release.

## Customization

Setters of both chart classes:

- `setTitle($title)` and `setSubtitle($subtitle, $position = 'left')`.
- `setHeight($height)` and `setWidth($width)`.
- `setColors([...])`; one color, as in `setColors([LarapexChart::COLOR_OCEAN_BLUE])`, gives a heatmap of one color in several intensities.
- `setDataLabels()` for visible values, `setSparkline()` for compact charts, `setShowLegend(false)`.
- `setYAxis($min, $max, $tickAmount = null, $show = true)`; ApexCharts chooses a null bound and an omitted `$tickAmount`. Among simple charts only polar area draws it.
- `setStroke($width, $colors = [], $curve = 'straight')`; without colors it is white on pie, donut and heatmap charts and follows the chart's colors elsewhere.
- `setToolbar($show, $zoom = true)`, `setTheme('light'|'dark'|null)`, `setFontFamily($family)` and `setFontColor($color)`.
- `setFontColor(null)` and `setTheme(null)`, or a `null` `font_color` config, omit `chart.foreColor` and `theme.mode` so apps that switch light and dark themes on the client can let the frontend decide.
- `setStatesHover(LarapexChart::STATE_*)` and `setStatesActive(LarapexChart::STATE_*, $allowMultipleDataPointsSelection)`; the constants are `STATE_DARKEN`, `STATE_LIGHTEN`, and `STATE_NONE`.
- `setOptions([...])` for ApexCharts options without a setter, such as tooltips, annotations, or axis formatting, and for mixed charts through `series` entries with a `type`. It merges over the generated options of Blade, JSON, and Vue output: nested objects key by key, lists and scalars replacing. Repeated calls accumulate.

Setters of `SeriesChart` only:

- `setXAxis($categories, $type = 'category')`; the type is `category`, `numeric`, or `datetime`.
- `setGrid($color = '#e5e5e5', $opacity = 0.1, $strokeDashArray = 5)`.
- `setMarkers($colors = [], $width = 4, $hoverSize = 7)`; without colors it follows the chart's colors.
- `setStacked()`, `setShowXAxisLabels(false)`, and `setShowYAxisLabels(false)`.

## Generated Chart Classes

Use the package command when the app should keep chart construction in `app/Charts`:

```bash
php artisan make:chart MonthlyUsersChart --type=lineChart
php artisan make:chart MonthlyUsersChart --type=lineChart --vue
php artisan make:chart MonthlyUsersChart --type=lineChart --json
```

`--type` is the `LarapexChart` factory to use; without it the command asks, which fails when non-interactive. `--vue` and `--json` are mutually exclusive. App stubs `stubs/charts/simple.stub` and `stubs/charts/series.stub`, published with `larapex-charts-stubs`, win over the package's. They use the placeholders `{{ namespace }}`, `{{ class }}`, `{{ returnType }}`, `{{ factory }}` and `{{ outputCall }}`. The command fails while the directories `Default`, `Json` or `Vue` from before version 11 exist in `stubs/charts`.

Generated chart classes live under `app/Charts` and can be injected into controllers:

```php
public function index(MonthlyUsersChart $chart)
{
    return view('users.index', ['chart' => $chart->build()]);
}
```

## Inertia and JavaScript Frontends

For Inertia with Vue 3, install `apexcharts` and `vue3-apexcharts`, register the plugin in the app bootstrap, generate charts with `--vue`, and return the built chart from the controller through `Inertia::render()`.

For non-Vue frontends, generate with `--json` or call `toJson()` from a route/controller. The client receives ApexCharts-compatible options and can instantiate ApexCharts directly.
