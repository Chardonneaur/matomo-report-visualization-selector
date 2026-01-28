<!--
  Matomo - free/libre analytics platform

  @link    https://matomo.org
  @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
-->

<template>
  <div
    class="reportVisualizationSelector"
    v-if="report && report.type === 'email' && selectedReportsList.length > 0"
  >
    <h3>{{ translate('ReportVisualizationSelector_PerReportVisualization') }}</h3>
    <p class="visualization-help">
      {{ translate('ReportVisualizationSelector_SelectVisualizationHelp') }}
    </p>
    <ul class="visualization-list">
      <li
        v-for="selectedReport in selectedReportsList"
        :key="selectedReport.uniqueId"
        class="visualization-row"
      >
        <span class="report-name" :title="decode(selectedReport.name)">
          {{ decode(selectedReport.name) }}
        </span>
        <div class="visualization-select">
          <select
            :value="getVisualization(selectedReport.uniqueId)"
            @change="setVisualization(selectedReport.uniqueId, ($event.target as HTMLSelectElement).value)"
          >
            <option
              v-for="(label, key) in visualizationTypes"
              :key="key"
              :value="key"
            >
              {{ label }}
            </option>
          </select>
        </div>
      </li>
    </ul>
  </div>
  <div
    class="reportVisualizationSelector"
    v-else-if="report && report.type === 'email'"
  >
    <h3>{{ translate('ReportVisualizationSelector_PerReportVisualization') }}</h3>
    <p class="no-reports-selected">
      {{ translate('ReportVisualizationSelector_NoReportSelected') }}
    </p>
  </div>
</template>

<script lang="ts">
import { defineComponent, computed, watch, onMounted } from 'vue';
import { Matomo, translate } from 'CoreHome';

interface VisualizationTypes {
  [key: string]: string;
}

interface ReportMetadata {
  uniqueId: string;
  name: string;
}

interface Report {
  type?: string;
  reports?: string[];
  reportVisualizations?: Record<string, string>;
  parameters?: {
    reportVisualizations?: Record<string, string>;
  };
}

// Extend window for Matomo's parameter functions
declare global {
  interface Window {
    resetReportParametersFunctions: Record<string, (report: Report) => void>;
    updateReportParametersFunctions: Record<string, (report: Report) => void>;
    getReportParametersFunctions: Record<string, (report: Report) => Record<string, unknown>>;
    availableReports?: Record<string, Record<string, ReportMetadata[]>>;
  }
}

export default defineComponent({
  props: {
    visualizationTypes: {
      type: Object as () => VisualizationTypes,
      required: true,
    },
  },
  setup(props) {
    // Get report from parent via Matomo's vue-entry system
    const getReport = (): Report | null => {
      const vueAppInstance = (window as any).$(document).find('[vue-entry="ReportVisualizationSelector.ReportVisualizationSelector"]').data('vueAppInstance');
      return vueAppInstance?.report_ || null;
    };

    // Computed report reference that updates
    const report = computed(() => getReport());

    // Get selected reports with their metadata
    const selectedReportsList = computed((): ReportMetadata[] => {
      const currentReport = getReport();
      if (!currentReport?.reports || !Array.isArray(currentReport.reports)) {
        return [];
      }

      const availableReports = window.availableReports || {};
      const reportType = currentReport.type || 'email';
      const reportsByCategory = availableReports[reportType] || {};

      // Build lookup from available reports
      const lookup: Record<string, ReportMetadata> = {};
      Object.values(reportsByCategory).forEach((reports: ReportMetadata[]) => {
        reports.forEach((r) => {
          lookup[r.uniqueId] = r;
        });
      });

      // Return reports in order, with metadata
      return currentReport.reports
        .map((uniqueId: string) => lookup[uniqueId])
        .filter((r): r is ReportMetadata => !!r);
    });

    const decode = (name: string): string => {
      return Matomo.helper.htmlDecode(name);
    };

    const getVisualization = (reportId: string): string => {
      const currentReport = getReport();
      return currentReport?.reportVisualizations?.[reportId] || 'default';
    };

    const setVisualization = (reportId: string, value: string): void => {
      const currentReport = getReport();
      if (!currentReport) return;

      if (!currentReport.reportVisualizations) {
        currentReport.reportVisualizations = {};
      }

      currentReport.reportVisualizations[reportId] = value;

      // Trigger Vue reactivity on parent
      const vueAppInstance = (window as any).$(document).find('[vue-entry="ReportVisualizationSelector.ReportVisualizationSelector"]').data('vueAppInstance');
      if (vueAppInstance?.onChange) {
        vueAppInstance.onChange('reportVisualizations', { ...currentReport.reportVisualizations });
      }
    };

    // Register parameter functions for ScheduledReports integration
    onMounted(() => {
      const reportType = 'email';

      // Store original functions
      const originalReset = window.resetReportParametersFunctions?.[reportType];
      const originalUpdate = window.updateReportParametersFunctions?.[reportType];
      const originalGet = window.getReportParametersFunctions?.[reportType];

      // Extend reset function
      if (window.resetReportParametersFunctions) {
        const prevReset = window.resetReportParametersFunctions[reportType];
        window.resetReportParametersFunctions[reportType] = (theReport: Report) => {
          if (prevReset) prevReset(theReport);
          theReport.reportVisualizations = {};
        };
      }

      // Extend update function
      if (window.updateReportParametersFunctions) {
        const prevUpdate = window.updateReportParametersFunctions[reportType];
        window.updateReportParametersFunctions[reportType] = (theReport: Report) => {
          if (prevUpdate) prevUpdate(theReport);
          if (theReport?.parameters?.reportVisualizations) {
            theReport.reportVisualizations = theReport.parameters.reportVisualizations;
          } else {
            theReport.reportVisualizations = {};
          }
        };
      }

      // Extend get function
      if (window.getReportParametersFunctions) {
        const prevGet = window.getReportParametersFunctions[reportType];
        window.getReportParametersFunctions[reportType] = (theReport: Report) => {
          const params = prevGet ? prevGet(theReport) : {};
          params.reportVisualizations = theReport.reportVisualizations || {};
          return params;
        };
      }
    });

    return {
      report,
      selectedReportsList,
      translate,
      decode,
      getVisualization,
      setVisualization,
    };
  },
});
</script>
