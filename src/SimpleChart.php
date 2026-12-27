<?php

declare(strict_types=1);

namespace ArielMejiaDev\LarapexCharts;

/**
 * One value per label: pie, donut, radial bar and polar area.
 */
final class SimpleChart extends Chart
{
    /**
     * Replaces the data of an earlier call.
     *
     * @param  array<array-key, int|float|numeric-string|null>  $data
     */
    public function addData(array $data): static
    {
        // ApexCharts draws nothing, without an error, when a value is a string, and throws on null.
        $this->options['series'] = array_map(fn (int|float|string|null $value): int|float => $value + 0, array_values($data));

        return $this;
    }

    /**
     * @param  array<array-key, string|int|float|null>  $labels
     */
    public function setLabels(array $labels): static
    {
        $this->options['labels'] = $this->listWithoutNulls($labels);

        return $this;
    }
}
