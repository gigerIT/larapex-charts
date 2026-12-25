<?php

namespace ArielMejiaDev\LarapexCharts\Traits;

trait ComplexChartDataAggregator
{
    /**
     * @param  array<int, mixed>  $data
     */
    public function addData(array $data, ?string $name = ''): static
    {
        $this->dataset[] = [
            'name' => (string) $name,
            'data' => array_values($data),
        ];

        return $this;
    }
}
