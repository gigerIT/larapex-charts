<script>
    (function() {
        var options = {!! \Illuminate\Support\Js::from($options) !!};
        var chart = new ApexCharts(
            document.getElementById({!! \Illuminate\Support\Js::from($id) !!}),
            options
        );

        chart.render();
    })();
</script>
