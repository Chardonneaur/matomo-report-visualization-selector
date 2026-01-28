/*!
 * ReportVisualizationSelector - Matomo Plugin
 * Select visualization types per-report in scheduled email reports
 */
(function webpackUniversalModuleDefinition(root, factory) {
  if (typeof exports === 'object' && typeof module === 'object')
    module.exports = factory(require("CoreHome"));
  else if (typeof define === 'function' && define.amd)
    define(["CoreHome"], factory);
  else if (typeof exports === 'object')
    exports["ReportVisualizationSelector"] = factory(require("CoreHome"));
  else
    root["ReportVisualizationSelector"] = factory(root["CoreHome"]);
})(typeof self !== 'undefined' ? self : this, function(__WEBPACK_EXTERNAL_MODULE_CoreHome__) {
  return (function() {
    "use strict";
    var __webpack_modules__ = {
      "CoreHome": function(module) {
        module.exports = __WEBPACK_EXTERNAL_MODULE_CoreHome__;
      }
    };
    var __webpack_module_cache__ = {};
    function __webpack_require__(moduleId) {
      var cachedModule = __webpack_module_cache__[moduleId];
      if (cachedModule !== undefined) {
        return cachedModule.exports;
      }
      var module = __webpack_module_cache__[moduleId] = { exports: {} };
      __webpack_modules__[moduleId](module, module.exports, __webpack_require__);
      return module.exports;
    }
    var __webpack_exports__ = {};

    // ReportVisualizationSelector Component
    var CoreHome = __webpack_require__("CoreHome");
    var translate = CoreHome.translate;
    var Matomo = CoreHome.Matomo;

    var ReportVisualizationSelector = {
      name: 'ReportVisualizationSelector',
      props: {
        visualizationTypes: {
          type: Object,
          required: true
        },
        // These props are passed by Matomo's vue-entry system
        report: {
          type: Object,
          default: function() { return null; }
        },
        onChange: {
          type: Function,
          default: function() { return function() {}; }
        }
      },
      data: function() {
        return {
          selectedReportsList: []
        };
      },
      computed: {
        showComponent: function() {
          return this.report && this.report.type === 'email' && this.selectedReportsList.length > 0;
        },
        showEmptyMessage: function() {
          return this.report && this.report.type === 'email' && this.selectedReportsList.length === 0;
        }
      },
      methods: {
        translate: translate,
        decode: function(name) {
          if (!name) return '';
          return Matomo.helper.htmlDecode(name);
        },
        getVisualization: function(reportId) {
          if (!this.report || !this.report.reportVisualizations) {
            return 'default';
          }
          return this.report.reportVisualizations[reportId] || 'default';
        },
        setVisualization: function(reportId, value) {
          if (!this.report) return;
          if (!this.report.reportVisualizations) {
            this.report.reportVisualizations = {};
          }
          this.report.reportVisualizations[reportId] = value;
          // Trigger change event for parent
          if (this.onChange) {
            this.onChange('reportVisualizations', Object.assign({}, this.report.reportVisualizations));
          }
        },
        getAvailableReports: function() {
          // Try to get from cached global first
          if (window._reportVisualizationSelectorReports) {
            return window._reportVisualizationSelectorReports;
          }
          // Try to read from DOM attribute
          var manageReportEl = document.querySelector('[vue-entry="ScheduledReports.ManageScheduledReport"]');
          if (manageReportEl) {
            var reportsData = manageReportEl.getAttribute('reports-by-category-by-report-type');
            if (reportsData) {
              try {
                window._reportVisualizationSelectorReports = JSON.parse(reportsData);
                return window._reportVisualizationSelectorReports;
              } catch (e) {
                console.warn('ReportVisualizationSelector: Failed to parse reports data', e);
              }
            }
          }
          return {};
        },
        updateSelectedReportsList: function() {
          var self = this;
          var list = [];
          if (!this.report || !this.report.reports || !Array.isArray(this.report.reports)) {
            this.selectedReportsList = list;
            return;
          }
          var availableReports = this.getAvailableReports();
          var reportType = this.report.type || 'email';
          var reportsByCategory = availableReports[reportType] || {};

          // Build lookup from available reports
          var lookup = {};
          Object.keys(reportsByCategory).forEach(function(category) {
            var reports = reportsByCategory[category];
            if (Array.isArray(reports)) {
              reports.forEach(function(r) {
                lookup[r.uniqueId] = r;
              });
            }
          });

          // Return reports in order, with metadata
          this.report.reports.forEach(function(uniqueId) {
            if (lookup[uniqueId]) {
              list.push(lookup[uniqueId]);
            }
          });

          this.selectedReportsList = list;
        }
      },
      watch: {
        'report.reports': {
          handler: function() {
            this.updateSelectedReportsList();
          },
          deep: true,
          immediate: true
        },
        report: {
          handler: function(newVal) {
            if (newVal) {
              this.updateSelectedReportsList();
            }
          },
          immediate: true
        }
      },
      mounted: function() {
        var self = this;
        var reportType = 'email';

        // Initial update
        this.updateSelectedReportsList();

        // Register parameter functions for ScheduledReports integration
        if (window.resetReportParametersFunctions) {
          var prevReset = window.resetReportParametersFunctions[reportType];
          window.resetReportParametersFunctions[reportType] = function(theReport) {
            if (prevReset) prevReset(theReport);
            theReport.reportVisualizations = {};
          };
        }

        if (window.updateReportParametersFunctions) {
          var prevUpdate = window.updateReportParametersFunctions[reportType];
          window.updateReportParametersFunctions[reportType] = function(theReport) {
            if (prevUpdate) prevUpdate(theReport);
            if (theReport && theReport.parameters && theReport.parameters.reportVisualizations) {
              theReport.reportVisualizations = theReport.parameters.reportVisualizations;
            } else if (theReport) {
              theReport.reportVisualizations = {};
            }
          };
        }

        if (window.getReportParametersFunctions) {
          var prevGet = window.getReportParametersFunctions[reportType];
          window.getReportParametersFunctions[reportType] = function(theReport) {
            var params = prevGet ? prevGet(theReport) : {};
            params.reportVisualizations = theReport.reportVisualizations || {};
            return params;
          };
        }
      },
      template: '\
        <div class="reportVisualizationSelector" v-if="showComponent">\
          <h3>{{ translate("ReportVisualizationSelector_PerReportVisualization") }}</h3>\
          <p class="visualization-help">{{ translate("ReportVisualizationSelector_SelectVisualizationHelp") }}</p>\
          <ul class="visualization-list">\
            <li v-for="selectedReport in selectedReportsList" :key="selectedReport.uniqueId" class="visualization-row">\
              <span class="report-name" :title="decode(selectedReport.name)">{{ decode(selectedReport.name) }}</span>\
              <div class="visualization-select">\
                <select :value="getVisualization(selectedReport.uniqueId)" @change="setVisualization(selectedReport.uniqueId, $event.target.value)">\
                  <option v-for="(label, key) in visualizationTypes" :key="key" :value="key">{{ label }}</option>\
                </select>\
              </div>\
            </li>\
          </ul>\
        </div>\
        <div class="reportVisualizationSelector" v-else-if="showEmptyMessage">\
          <h3>{{ translate("ReportVisualizationSelector_PerReportVisualization") }}</h3>\
          <p class="no-reports-selected">{{ translate("ReportVisualizationSelector_NoReportSelected") }}</p>\
        </div>\
      '
    };

    __webpack_exports__.ReportVisualizationSelector = ReportVisualizationSelector;
    return __webpack_exports__;
  })();
});
