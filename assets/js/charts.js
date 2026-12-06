/*
 * HireMind — assets/js/charts.js
 * Draws the manager charts with Chart.js 4 (loaded by head.php when $useCharts is true).
 * Data comes from the page as JSON in <script type="application/json" id="chart-data">, built by PHP
 * from sp_revenue_report, vw_category_report and the project status counts.
 * Colours are the approved theme tokens (D-023).
 * AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', function () {
    var source = document.getElementById('chart-data');
    if (!source || typeof Chart === 'undefined') return;
    var data = JSON.parse(source.textContent);
    var money = function (v) { return '$' + Number(v).toLocaleString('en-US'); };

    Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
    Chart.defaults.color = '#475569';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.animation = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : Chart.defaults.animation;
    var grid = { color: '#E2E8F0' };

    var revenue = document.getElementById('revenueChart');
    if (revenue && data.revenue) {
      new Chart(revenue, {
        data: {
          labels: data.revenue.labels,
          datasets: [
            { type: 'bar', label: 'Gross volume', data: data.revenue.gross, backgroundColor: '#99F6E4', borderRadius: 8, yAxisID: 'y' },
            { type: 'line', label: 'Platform revenue', data: data.revenue.fees, borderColor: '#0F766E', backgroundColor: '#0F766E', tension: 0.35, pointRadius: 4, yAxisID: 'y1' }
          ]
        },
        options: {
          maintainAspectRatio: false,
          plugins: { tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + money(c.parsed.y); } } } },
          scales: {
            y: { grid: grid, beginAtZero: true, ticks: { callback: money } },
            y1: { position: 'right', beginAtZero: true, grid: { display: false }, ticks: { callback: money } },
            x: { grid: { display: false } }
          }
        }
      });
    }

    var status = document.getElementById('statusChart');
    if (status && data.status) {
      new Chart(status, {
        type: 'doughnut',
        data: { labels: data.status.labels, datasets: [{ data: data.status.values, backgroundColor: ['#5EEAD4', '#3B82F6', '#0F766E', '#CBD5E1'], borderWidth: 0 }] },
        options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
      });
    }

    var category = document.getElementById('categoryChart');
    if (category && data.category) {
      new Chart(category, {
        type: 'bar',
        data: { labels: data.category.labels, datasets: [{ label: 'Projects', data: data.category.values, backgroundColor: '#0F766E', borderRadius: 6 }] },
        options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } },
                   scales: { x: { grid: grid, beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } } }
      });
    }
  });
})();
