<?php

declare(strict_types=1);

namespace ArielMejiaDev\LarapexCharts\Console;

use ArielMejiaDev\LarapexCharts\SeriesChart;
use ArielMejiaDev\LarapexCharts\SimpleChart;
use Illuminate\Console\GeneratorCommand;
use Illuminate\Http\JsonResponse;
use Symfony\Component\Console\Input\InputOption;

class ChartMakeCommand extends GeneratorCommand
{
    /** LarapexChart factory => the chart class it returns. */
    private const array FACTORIES = [
        'pieChart' => SimpleChart::class,
        'donutChart' => SimpleChart::class,
        'radialChart' => SimpleChart::class,
        'polarAreaChart' => SimpleChart::class,
        'lineChart' => SeriesChart::class,
        'areaChart' => SeriesChart::class,
        'barChart' => SeriesChart::class,
        'horizontalBarChart' => SeriesChart::class,
        'heatMapChart' => SeriesChart::class,
        'radarChart' => SeriesChart::class,
    ];

    /** @var string */
    protected $name = 'make:chart';

    /** @var string */
    protected $description = 'Creates a chart class';

    /** @var string */
    protected $type = 'Chart class';

    /** @var key-of<self::FACTORIES> */
    private string $factory;

    #[\Override]
    public function handle(): ?bool
    {
        if ($this->option('vue') && $this->option('json')) {
            $this->fail('The --vue and --json options cannot be combined.');
        }

        foreach (['Default', 'Json', 'Vue'] as $directory) {
            if (is_dir(base_path('stubs/charts/'.$directory))) {
                $this->fail(sprintf('stubs/charts/%s is no longer used. Move its customizations to stubs/charts/simple.stub and series.stub (vendor:publish --tag=larapex-charts-stubs), then delete it.', $directory));
            }
        }

        $factory = $this->option('type');

        if ($factory === null && $this->input->isInteractive()) {
            $factory = $this->choice('Select a chart type', array_keys(self::FACTORIES));
        }

        if (! is_string($factory) || ! array_key_exists($factory, self::FACTORIES)) {
            $this->fail('Pass --type with one of: '.implode(', ', array_keys(self::FACTORIES)).'.');
        }

        $this->factory = $factory;

        return parent::handle();
    }

    protected function getStub(): string
    {
        $stub = self::FACTORIES[$this->factory] === SimpleChart::class ? 'simple.stub' : 'series.stub';
        $published = base_path('stubs/charts/'.$stub);

        return file_exists($published) ? $published : __DIR__.'/../stubs/charts/'.$stub;
    }

    #[\Override]
    protected function buildClass($name): string
    {
        [$returnType, $outputCall] = match (true) {
            $this->option('json') => ['\\'.JsonResponse::class, "\n            ->toJson()"],
            $this->option('vue') => ['array', "\n            ->toVue()"],
            default => ['\\'.self::FACTORIES[$this->factory], ''],
        };

        return strtr(parent::buildClass($name), [
            '{{ factory }}' => $this->factory,
            '{{ returnType }}' => $returnType,
            '{{ outputCall }}' => $outputCall,
        ]);
    }

    #[\Override]
    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Charts';
    }

    /**
     * @return list<array{string, null, int, string}>
     */
    #[\Override]
    protected function getOptions(): array
    {
        return [
            ['type', null, InputOption::VALUE_REQUIRED, 'The LarapexChart factory to use, such as lineChart. Asked for when omitted.'],
            ['vue', null, InputOption::VALUE_NONE, 'Creates a chart class for a vue component.'],
            ['json', null, InputOption::VALUE_NONE, 'Creates a chart class for a json API response.'],
        ];
    }
}
