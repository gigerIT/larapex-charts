<?php

declare(strict_types=1);

namespace ArielMejiaDev\LarapexCharts;

use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

/**
 * Setters write ApexCharts options straight into $options. Every output is a projection of options().
 */
abstract class Chart
{
    public string $id;

    /** @var array<string, array<array-key, mixed>> */
    protected array $options;

    /** @var list<array<string, mixed>> */
    private array $overrides = [];

    /**
     * @internal Use the LarapexChart factories.
     */
    public function __construct(string $type, bool $horizontal = false)
    {
        $this->id = 'larapex'.Str::random(20);
        $this->options = [
            'chart' => [
                'type' => $type,
                'height' => 500,
                'width' => '100%',
                'toolbar' => ['show' => false],
                'zoom' => ['enabled' => true],
                'fontFamily' => config('larapex-charts.font_family'),
                'sparkline' => ['enabled' => false],
                'stacked' => false,
            ],
            'plotOptions' => ['bar' => ['horizontal' => $horizontal]],
            'colors' => config('larapex-charts.colors'),
            'series' => [],
            'dataLabels' => ['enabled' => false],
            'theme' => ['mode' => 'light'],
            'title' => ['text' => ''],
            'subtitle' => ['text' => '', 'align' => 'left'],
            'xaxis' => ['type' => 'category', 'categories' => [], 'labels' => ['show' => true]],
            'yaxis' => ['labels' => ['show' => true]],
            'grid' => ['show' => false],
            'markers' => ['show' => false],
            'legend' => ['show' => true],
        ];
        $this->setFontColor(config('larapex-charts.font_color'));
        $this->setStatesHover();
        $this->setStatesActive();
    }

    public function setFontFamily(string $fontFamily): static
    {
        $this->options['chart']['fontFamily'] = $fontFamily;

        return $this;
    }

    /**
     * Pass null to leave chart.foreColor unset so ApexCharts or the frontend theme decides.
     */
    public function setFontColor(?string $fontColor): static
    {
        unset($this->options['chart']['foreColor']);

        if ($fontColor !== null) {
            $this->options['chart']['foreColor'] = $fontColor;
        }

        return $this;
    }

    public function setHeight(int $height): static
    {
        $this->options['chart']['height'] = $height;

        return $this;
    }

    public function setWidth(int|string $width): static
    {
        $this->options['chart']['width'] = (string) $width;

        return $this;
    }

    /**
     * @param  array<array-key, string>  $colors
     */
    public function setColors(array $colors): static
    {
        $this->options['colors'] = array_values($colors);

        return $this;
    }

    public function setTitle(string $title): static
    {
        $this->options['title']['text'] = $title;

        return $this;
    }

    /**
     * @param  'left'|'center'|'right'  $position
     */
    public function setSubtitle(string $subtitle, string $position = 'left'): static
    {
        $this->options['subtitle'] = ['text' => $subtitle, 'align' => $position];

        return $this;
    }

    /**
     * On simple charts only polar area draws a y-axis: its rings.
     * ApexCharts chooses a null bound and an omitted tick amount.
     */
    public function setYAxis(int|float|null $min, int|float|null $max, ?int $tickAmount = null, bool $show = true): static
    {
        $this->options['yaxis'] = [
            'min' => $min,
            'max' => $max,
            'show' => $show,
            'labels' => $this->options['yaxis']['labels'],
            ...($tickAmount === null ? [] : ['tickAmount' => $tickAmount]),
        ];

        return $this;
    }

    /**
     * @param  array<array-key, string>  $colors  Empty for white on pie, donut and heatmap, and the chart colors elsewhere
     */
    public function setStroke(int $width, array $colors = [], string $curve = 'straight'): static
    {
        $this->options['stroke'] = [
            'show' => true,
            'width' => $width,
            'curve' => $curve,
            ...($colors === [] ? [] : ['colors' => array_values($colors)]),
        ];

        return $this;
    }

    public function setToolbar(bool $show, bool $zoom = true): static
    {
        $this->options['chart']['toolbar'] = ['show' => $show];
        $this->options['chart']['zoom'] = ['enabled' => $zoom];

        return $this;
    }

    public function setDataLabels(bool $enabled = true): static
    {
        $this->options['dataLabels'] = ['enabled' => $enabled];

        return $this;
    }

    /**
     * Pass null to leave theme.mode unset so the frontend can choose light or dark.
     *
     * @param  'light'|'dark'|null  $theme
     */
    public function setTheme(?string $theme): static
    {
        unset($this->options['theme']);

        if ($theme !== null) {
            $this->options['theme'] = ['mode' => $theme];
        }

        return $this;
    }

    public function setSparkline(bool $enabled = true): static
    {
        $this->options['chart']['sparkline'] = ['enabled' => $enabled];

        return $this;
    }

    public function setShowLegend(bool $showLegend = true): static
    {
        $this->options['legend'] = ['show' => $showLegend];

        return $this;
    }

    /**
     * @param  LarapexChart::STATE_*  $type
     */
    public function setStatesHover(string $type = LarapexChart::STATE_LIGHTEN): static
    {
        $this->options['states']['hover'] = ['filter' => ['type' => $type]];

        return $this;
    }

    /**
     * @param  LarapexChart::STATE_*  $type
     */
    public function setStatesActive(string $type = LarapexChart::STATE_DARKEN, bool $allowMultipleDataPointsSelection = false): static
    {
        $this->options['states']['active'] = [
            'allowMultipleDataPointsSelection' => $allowMultipleDataPointsSelection,
            'filter' => ['type' => $type],
        ];

        return $this;
    }

    /**
     * Merge raw ApexCharts options over the generated ones, whatever the setter order.
     * Nested option objects merge key by key; lists and scalars replace. Repeated calls accumulate.
     *
     * @param  array<string, mixed>  $options
     */
    public function setOptions(array $options): static
    {
        $this->overrides[] = $options;

        return $this;
    }

    /**
     * The ApexCharts options every output carries, with setOptions() overrides applied.
     *
     * @return array<string, mixed>
     */
    public function options(): array
    {
        $options = $this->options;
        $options['chart']['id'] = $this->id;

        return array_reduce($this->overrides, $this->mergeOptions(...), $options);
    }

    public function container(): ViewContract
    {
        return View::make('larapex-charts::chart.container', ['id' => $this->id]);
    }

    public function script(): ViewContract
    {
        return View::make('larapex-charts::chart.script', ['id' => $this->id, 'options' => $this->options()]);
    }

    /**
     * Pinned to the ApexCharts major of the bundled stubs/public/apexcharts.js;
     * upgrade both together.
     */
    public static function cdn(): string
    {
        return 'https://cdn.jsdelivr.net/npm/apexcharts@8';
    }

    public function toJson(): JsonResponse
    {
        return new JsonResponse(['id' => $this->id, 'options' => $this->options()], options: JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * The props of vue3-apexcharts. Height, width, type and series take precedence there
     * over the same keys in options, so they are read after setOptions() is applied.
     *
     * @return array{height: int|string, width: int|string, type: string, options: array<string, mixed>, series: mixed}
     */
    public function toVue(): array
    {
        $options = $this->options();
        $series = $options['series'];
        unset($options['series']);

        return [
            'height' => $options['chart']['height'],
            'width' => $options['chart']['width'],
            'type' => $options['chart']['type'],
            'options' => $options,
            'series' => $series,
        ];
    }

    /**
     * ApexCharts throws on null labels and categories, and reads an array with gaps as an object.
     *
     * @param  array<array-key, string|int|float|null>  $values
     * @return list<mixed>
     */
    protected function listWithoutNulls(array $values): array
    {
        // Charts can have thousands of categories: the native scan is far faster than mapping every value.
        foreach (array_keys($values, null, true) as $key) {
            $values[$key] = '';
        }

        return array_values($values);
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function mergeOptions(array $options, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            $current = $options[$key] ?? null;

            if ($this->isAssociativeArray($value)) {
                $value = $this->mergeOptions($this->isAssociativeArray($current) ? $current : [], $value);
            }

            // PHP cannot tell an empty object from an empty list, and ApexCharts crashes on a list where it reads an object.
            if ($value === [] && ($current === null || $this->isAssociativeArray($current))) {
                continue;
            }

            $options[$key] = $value;
        }

        return $options;
    }

    /**
     * @phpstan-assert-if-true array<string, mixed> $value
     */
    private function isAssociativeArray(mixed $value): bool
    {
        return is_array($value) && ! array_is_list($value);
    }
}
