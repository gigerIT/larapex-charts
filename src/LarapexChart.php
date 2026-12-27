<?php

declare(strict_types=1);

namespace ArielMejiaDev\LarapexCharts;

final class LarapexChart
{
    const string COLOR_OCEAN_BLUE = '#008FFB';

    const string COLOR_MINT_GREEN = '#00E396';

    const string COLOR_AMBER_ORANGE = '#feb019';

    const string COLOR_CORAL_RED = '#ff455f';

    const string COLOR_AMETHYST_PURPLE = '#775dd0';

    const string COLOR_CYAN_SKY = '#80effe';

    const string COLOR_NAVY_BLUE = '#0077B5';

    const string COLOR_ROSE_PINK = '#ff6384';

    const string COLOR_SILVER_GRAY = '#c9cbcf';

    const string COLOR_ROYAL_BLUE = '#0057ff';

    const string COLOR_AZURE_BLUE = '#00a9f4';

    const string COLOR_TEAL_TURQUOISE = '#2ccdc9';

    const string COLOR_PERIWINKLE_BLUE = '#5e72e4';

    const string STATE_DARKEN = 'darken';

    const string STATE_LIGHTEN = 'lighten';

    const string STATE_NONE = 'none';

    public static function pieChart(): SimpleChart
    {
        return new SimpleChart('pie');
    }

    public static function donutChart(): SimpleChart
    {
        return new SimpleChart('donut');
    }

    public static function radialChart(): SimpleChart
    {
        return new SimpleChart('radialBar');
    }

    public static function polarAreaChart(): SimpleChart
    {
        return new SimpleChart('polarArea');
    }

    public static function lineChart(): SeriesChart
    {
        return new SeriesChart('line');
    }

    public static function areaChart(): SeriesChart
    {
        return new SeriesChart('area');
    }

    public static function barChart(): SeriesChart
    {
        return new SeriesChart('bar');
    }

    public static function horizontalBarChart(): SeriesChart
    {
        return new SeriesChart('bar', horizontal: true);
    }

    public static function heatMapChart(): SeriesChart
    {
        return new SeriesChart('heatmap');
    }

    public static function radarChart(): SeriesChart
    {
        return new SeriesChart('radar');
    }
}
