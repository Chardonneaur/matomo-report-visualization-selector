<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\ReportVisualizationSelector;

use Piwik\Piwik;
use Piwik\View;
use Piwik\Plugin\Manager as PluginManager;
use Piwik\Plugins\ScheduledReports\ScheduledReports;

class ReportVisualizationSelector extends \Piwik\Plugin
{
    public const REPORT_VISUALIZATIONS_PARAMETER = 'reportVisualizations';

    // Visualization type constants - basic types
    public const VIS_DEFAULT = 'default';
    public const VIS_TABLE = 'table';
    public const VIS_TABLE_AND_GRAPH = 'tableAndGraph';

    // Graph types supported by ImageGraph
    public const VIS_VERTICAL_BAR = 'verticalBar';
    public const VIS_HORIZONTAL_BAR = 'horizontalBar';
    public const VIS_PIE = 'pie';
    public const VIS_3D_PIE = '3dPie';
    public const VIS_EVOLUTION = 'evolution';

    /**
     * @see \Piwik\Plugin::registerEvents
     */
    public function registerEvents()
    {
        return [
            'ScheduledReports.getReportParameters'      => 'getReportParameters',
            'ScheduledReports.validateReportParameters' => 'validateReportParameters',
            'ScheduledReports.processReports'           => 'processReports',
            'Template.reportParametersScheduledReports' => 'templateReportParametersScheduledReports',
            'Translate.getClientSideTranslationKeys'    => 'getClientSideTranslationKeys',
            'AssetManager.getJavaScriptFiles'           => 'getJsFiles',
            'AssetManager.getStylesheetFiles'           => 'getStylesheetFiles',
        ];
    }

    /**
     * Register our custom parameter for scheduled reports
     */
    public function getReportParameters(&$availableParameters, $reportType)
    {
        if ($reportType === ScheduledReports::EMAIL_TYPE) {
            $availableParameters[self::REPORT_VISUALIZATIONS_PARAMETER] = false;
        }
    }

    /**
     * Validate the visualization selections
     */
    public function validateReportParameters(&$parameters, $reportType)
    {
        if ($reportType !== ScheduledReports::EMAIL_TYPE) {
            return;
        }

        if (!isset($parameters[self::REPORT_VISUALIZATIONS_PARAMETER])) {
            $parameters[self::REPORT_VISUALIZATIONS_PARAMETER] = [];
            return;
        }

        $validTypes = self::getAvailableVisualizationTypes();
        $visualizations = $parameters[self::REPORT_VISUALIZATIONS_PARAMETER];

        if (!is_array($visualizations)) {
            $parameters[self::REPORT_VISUALIZATIONS_PARAMETER] = [];
            return;
        }

        foreach ($visualizations as $reportId => $visType) {
            if (!in_array($visType, $validTypes, true)) {
                $visualizations[$reportId] = self::VIS_DEFAULT;
            }
        }

        $parameters[self::REPORT_VISUALIZATIONS_PARAMETER] = $visualizations;
    }

    /**
     * Apply per-report visualization during report generation
     */
    public function processReports(&$processedReports, $reportType, $outputType, $report)
    {
        if ($reportType !== ScheduledReports::EMAIL_TYPE) {
            return;
        }

        $parameters = $report['parameters'] ?? [];
        $reportVisualizations = $parameters[self::REPORT_VISUALIZATIONS_PARAMETER] ?? [];

        if (empty($reportVisualizations)) {
            return;
        }

        $canShowGraphs = \Piwik\SettingsServer::isGdExtensionEnabled()
            && PluginManager::getInstance()->isPluginActivated('ImageGraph');

        $graphTypes = self::getGraphTypes();

        foreach ($processedReports as &$processedReport) {
            $metadata = $processedReport['metadata'];
            $reportUniqueId = $metadata['uniqueId'];

            $visualization = $reportVisualizations[$reportUniqueId] ?? self::VIS_DEFAULT;

            if ($visualization === self::VIS_DEFAULT) {
                continue;
            }

            $hasImageGraph = !empty($metadata['imageGraphUrl']);
            $canShowGraph = $canShowGraphs && $hasImageGraph;

            // Check if it's a graph type
            if (in_array($visualization, $graphTypes, true)) {
                $processedReport['displayTable'] = false;
                $processedReport['displayGraph'] = $canShowGraph;

                if ($canShowGraph && !empty($metadata['imageGraphUrl'])) {
                    $url = $metadata['imageGraphUrl'];
                    $url = preg_replace('/&graphType=[^&]*/', '', $url);
                    $url .= '&graphType=' . $visualization;
                    $processedReport['metadata']['imageGraphUrl'] = $url;
                }
            } elseif ($visualization === self::VIS_TABLE) {
                $processedReport['displayTable'] = true;
                $processedReport['displayGraph'] = false;
            } elseif ($visualization === self::VIS_TABLE_AND_GRAPH) {
                $processedReport['displayTable'] = true;
                $processedReport['displayGraph'] = $canShowGraph;
            }
        }
    }

    /**
     * Inject our Vue component into the scheduled reports form
     */
    public function templateReportParametersScheduledReports(&$out)
    {
        $view = new View('@ReportVisualizationSelector/reportVisualizationSelector');
        $view->visualizationTypes = self::getVisualizationLabels();
        $out .= $view->render();
    }

    /**
     * Add translation keys for client-side use
     */
    public function getClientSideTranslationKeys(&$translationKeys)
    {
        $translationKeys[] = 'ReportVisualizationSelector_PerReportVisualization';
        $translationKeys[] = 'ReportVisualizationSelector_VisualizationType';
        $translationKeys[] = 'ReportVisualizationSelector_UseGlobalSetting';
        $translationKeys[] = 'ReportVisualizationSelector_TableOnly';
        $translationKeys[] = 'ReportVisualizationSelector_VerticalBarChart';
        $translationKeys[] = 'ReportVisualizationSelector_HorizontalBarChart';
        $translationKeys[] = 'ReportVisualizationSelector_PieChart';
        $translationKeys[] = 'ReportVisualizationSelector_Pie3DChart';
        $translationKeys[] = 'ReportVisualizationSelector_EvolutionGraph';
        $translationKeys[] = 'ReportVisualizationSelector_TableAndGraph';
        $translationKeys[] = 'ReportVisualizationSelector_SelectVisualizationHelp';
        $translationKeys[] = 'ReportVisualizationSelector_NoReportSelected';
    }

    public function getJsFiles(&$jsFiles)
    {
        $jsFiles[] = 'plugins/ReportVisualizationSelector/vue/dist/ReportVisualizationSelector.umd.min.js';
    }

    public function getStylesheetFiles(&$stylesheets)
    {
        $stylesheets[] = 'plugins/ReportVisualizationSelector/stylesheets/reportVisualizationSelector.less';
    }

    /**
     * Get graph types supported by ImageGraph for static rendering
     */
    public static function getGraphTypes(): array
    {
        $types = [
            self::VIS_VERTICAL_BAR,
            self::VIS_HORIZONTAL_BAR,
            self::VIS_PIE,
            self::VIS_3D_PIE,
            self::VIS_EVOLUTION,
        ];

        // Allow plugins to add custom graph types
        Piwik::postEvent('ReportVisualizationSelector.addGraphTypes', [&$types]);

        return $types;
    }

    /**
     * Get all valid visualization type IDs
     */
    public static function getAvailableVisualizationTypes(): array
    {
        $types = [
            self::VIS_DEFAULT,
            self::VIS_TABLE,
            self::VIS_TABLE_AND_GRAPH,
        ];

        // Add graph types
        $types = array_merge($types, self::getGraphTypes());

        // Allow plugins to add custom visualization types
        Piwik::postEvent('ReportVisualizationSelector.addVisualizationTypes', [&$types]);

        return $types;
    }

    /**
     * Get visualization types with their translated labels
     */
    public static function getVisualizationLabels(): array
    {
        $labels = [
            self::VIS_DEFAULT         => Piwik::translate('ReportVisualizationSelector_UseGlobalSetting'),
            self::VIS_TABLE           => Piwik::translate('ReportVisualizationSelector_TableOnly'),
            self::VIS_VERTICAL_BAR    => Piwik::translate('ReportVisualizationSelector_VerticalBarChart'),
            self::VIS_HORIZONTAL_BAR  => Piwik::translate('ReportVisualizationSelector_HorizontalBarChart'),
            self::VIS_PIE             => Piwik::translate('ReportVisualizationSelector_PieChart'),
            self::VIS_3D_PIE          => Piwik::translate('ReportVisualizationSelector_Pie3DChart'),
            self::VIS_EVOLUTION       => Piwik::translate('ReportVisualizationSelector_EvolutionGraph'),
            self::VIS_TABLE_AND_GRAPH => Piwik::translate('ReportVisualizationSelector_TableAndGraph'),
        ];

        // Allow plugins to add custom labels
        Piwik::postEvent('ReportVisualizationSelector.addVisualizationLabels', [&$labels]);

        return $labels;
    }
}
