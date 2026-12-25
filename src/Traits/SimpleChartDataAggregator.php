<?php

namespace ArielMejiaDev\LarapexCharts\Traits;

trait SimpleChartDataAggregator
{
    /**
     * @param  array<int, mixed>  $data
     */
    public function addData(array $data): static
    {
        // ApexCharts draws nothing, without an error, when a slice is a string, and throws on null.
        $this->dataset = array_map(fn (mixed $value): mixed => is_numeric($value) ? $value + 0 : ($value ?? 0), array_values($data));

        return $this;
    }
}
