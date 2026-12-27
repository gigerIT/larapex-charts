<?php

declare(strict_types=1);

namespace ArielMejiaDev\LarapexCharts;

/**
 * Named series over an x-axis: line, area, bar, horizontal bar, heatmap and radar.
 */
final class SeriesChart extends Chart
{
    /**
     * Appends one series.
     *
     * @param  array<array-key, mixed>  $data  Numbers, null for a gap, or ApexCharts points such as ['x' => ..., 'y' => ...]
     */
    public function addData(array $data, ?string $name = ''): static
    {
        $this->options['series'][] = ['name' => (string) $name, 'data' => array_values($data)];

        return $this;
    }

    /**
     * @param  array<array-key, string|int|float|null>  $categories
     * @param  'category'|'datetime'|'numeric'  $type
     */
    public function setXAxis(array $categories, string $type = 'category'): static
    {
        $this->options['xaxis']['type'] = $type;
        $this->options['xaxis']['categories'] = $this->listWithoutNulls($categories);

        return $this;
    }

    public function setGrid(string $color = '#e5e5e5', int|float $opacity = 0.1, int $strokeDashArray = 5): static
    {
        $this->options['grid'] = [
            'show' => true,
            'strokeDashArray' => $strokeDashArray,
            'row' => ['colors' => [$color, 'transparent'], 'opacity' => $opacity],
        ];

        return $this;
    }

    /**
     * @param  array<array-key, string>  $colors  Empty to use the chart colors
     */
    public function setMarkers(array $colors = [], int|float $width = 4, int|float $hoverSize = 7): static
    {
        $this->options['markers'] = [
            'size' => $width,
            'strokeColors' => '#fff',
            'strokeWidth' => $width / 2,
            'hover' => ['size' => $hoverSize],
            ...($colors === [] ? [] : ['colors' => array_values($colors)]),
        ];

        return $this;
    }

    public function setStacked(bool $stacked = true): static
    {
        $this->options['chart']['stacked'] = $stacked;

        return $this;
    }

    public function setShowXAxisLabels(bool $showXAxisLabels = true): static
    {
        $this->options['xaxis']['labels'] = ['show' => $showXAxisLabels];

        return $this;
    }

    public function setShowYAxisLabels(bool $showYAxisLabels = true): static
    {
        $this->options['yaxis']['labels'] = ['show' => $showYAxisLabels];

        return $this;
    }
}
