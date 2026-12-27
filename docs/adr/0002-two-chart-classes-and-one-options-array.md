# Two chart classes and one options array

Version 11 broke the API inherited from `arielmejiadev/larapex-charts` to remove structure that served only compatibility. `LarapexChart` is a static factory, `SimpleChart` and `SeriesChart` differ by data shape, and their setters write straight into one ApexCharts options array.

## Considered Options

- **One class per chart type, two contracts, two traits, a facade and a container binding.** We had this and dropped it: the ten classes differed by a type string, and nothing used the rest as types.
- **A property, setter and JSON getter per option.** We had this and dropped it: every option existed four times, and the getters served only script views published from old releases.
- **One stub per chart type and output, 30 files.** We had this and dropped it: they differed in sample data, the return type and the last call.
- **Emitting only options that differ from ApexCharts' defaults.** Rejected: a Vue update merges options, so an omitted one could keep its old value.
- **Printing the script options as a JavaScript literal instead of `Js::from()`.** Rejected: with 5,000 points it saves about 0.05 ms of PHP and costs about 0.5 ms in the browser, which parses `JSON.parse('...')` faster.
