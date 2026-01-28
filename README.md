# Report Visualization Selector for Matomo

A Matomo plugin that allows you to select different visualization types for each individual report when configuring scheduled email reports.

## Features

- **Per-report visualization selection**: Choose how each report should be displayed in scheduled email reports
- **Multiple visualization options**:
  - Use Global Setting (default)
  - Table Only
  - Vertical Bar Chart
  - Horizontal Bar Chart
  - Pie Chart
  - 3D Pie Chart
  - Evolution Graph (Line)
  - Table + Graph
- **Extensible**: Other plugins can add custom visualization types via events

## Requirements

- Matomo 5.0 or higher
- PHP 8.0 or higher

## Installation

### From GitHub

1. Download the latest release
2. Extract to your Matomo `plugins/` directory as `ReportVisualizationSelector`
3. Activate the plugin in Matomo Admin > Plugins

### Manual Installation

```bash
cd /path/to/matomo/plugins
git clone https://github.com/Chardonneaur/matomo-report-visualization-selector.git ReportVisualizationSelector
```

Then activate the plugin in Matomo Admin > Plugins.

## Usage

1. Go to **Personal > Scheduled Reports**
2. Create a new report or edit an existing one
3. Select the reports you want to include
4. In the **Per-Report Visualization** section, choose a visualization type for each report
5. Save the report

When the scheduled email is sent, each report will be rendered with its selected visualization type.

## Available Visualizations

| Visualization | Description |
|---------------|-------------|
| Use Global Setting | Uses the default format specified in the report settings |
| Table Only | Displays data as an HTML table without any graph |
| Vertical Bar Chart | Standard vertical bar chart |
| Horizontal Bar Chart | Horizontal bar chart |
| Pie Chart | 2D pie chart |
| 3D Pie Chart | 3D pie chart |
| Evolution Graph | Time-series line graph showing trends |
| Table + Graph | Both table and the default graph |

## Extensibility

Other plugins can extend the available visualization types by listening to these events:

```php
// Add custom graph types
Piwik::addAction('ReportVisualizationSelector.addGraphTypes', function (&$types) {
    $types[] = 'myCustomGraphType';
});

// Add custom visualization types
Piwik::addAction('ReportVisualizationSelector.addVisualizationTypes', function (&$types) {
    $types[] = 'myCustomVisualization';
});

// Add labels for custom types
Piwik::addAction('ReportVisualizationSelector.addVisualizationLabels', function (&$labels) {
    $labels['myCustomVisualization'] = 'My Custom Visualization';
});
```

## Limitations

Web-only visualizations (Treemap, Donut, Sunburst, Bubble Charts, etc.) cannot be used in email reports because:
- These visualizations require JavaScript/SVG rendering in a browser
- Email reports generate static images using Matomo's ImageGraph plugin
- ImageGraph only supports: evolution, verticalBar, horizontalBar, pie, 3dPie

## License

GPL v3 or later

## Support

For bug reports and feature requests, please use the [GitHub issue tracker](https://github.com/Chardonneaur/matomo-report-visualization-selector/issues).
