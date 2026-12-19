import {
  Chart,
  BarController,
  DoughnutController,
  BarElement,
  ArcElement,
  CategoryScale,
  LinearScale,
  Tooltip,
  Legend,
  Filler,
} from 'chart.js';

Chart.register(
  BarController,
  DoughnutController,
  BarElement,
  ArcElement,
  CategoryScale,
  LinearScale,
  Tooltip,
  Legend,
  Filler,
);

const colors = {
  green: '#22946f',
  blue: '#2150a8',
  amber: '#c58a16',
  coral: '#d97777',
  gray: '#8a9690',
  text: '#5f6b65',
  grid: 'rgba(95, 107, 101, .12)',
};
const palette = [colors.green, colors.amber, colors.blue, colors.coral, colors.gray];
const formatter = new Intl.NumberFormat('es-MX');
const format = (value) => formatter.format(Number(value) || 0);
const instances = new Map();

const centerTotal = {
  id: 'centerTotal',
  afterDraw(chart, _args, options) {
    if (!options?.total || !chart.chartArea) return;
    const { ctx, chartArea } = chart;
    const x = (chartArea.left + chartArea.right) / 2;
    const y = (chartArea.top + chartArea.bottom) / 2;
    ctx.save();
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = colors.text;
    ctx.font = '700 20px "Plus Jakarta Sans", sans-serif';
    ctx.fillText(format(options.total), x, y - 7);
    ctx.font = '400 12px "Plus Jakarta Sans", sans-serif';
    ctx.fillText('Total', x, y + 15);
    ctx.restore();
  },
};
Chart.register(centerTotal);

Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = colors.text;
Chart.defaults.responsive = true;
Chart.defaults.maintainAspectRatio = false;
Chart.defaults.animation = { duration: 400 };
Chart.defaults.plugins.tooltip.backgroundColor = '#1d2420';
Chart.defaults.plugins.tooltip.titleColor = '#ffffff';
Chart.defaults.plugins.tooltip.bodyColor = '#ffffff';
Chart.defaults.plugins.tooltip.cornerRadius = 8;
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.callbacks.label = (context) => {
  const value = typeof context.parsed === 'object' ? (context.parsed.y ?? context.parsed.x) : context.parsed;
  return `${context.dataset.label ? `${context.dataset.label}: ` : ''}${format(value)}`;
};

function hasValues(values) {
  return Array.isArray(values) && values.some((value) => Number(value) > 0);
}

function showEmpty(canvasId) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return false;
  const box = canvas.closest('.chart-box');
  box.replaceChildren();
  const message = document.createElement('div');
  message.className = 'dashboard-chart-empty';
  message.textContent = 'Aún no hay datos para mostrar';
  box.append(message);
  return false;
}

function showError(canvasId) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;
  const box = canvas.closest('.chart-box');
  if (!box) return;
  box.replaceChildren();
  const message = document.createElement('div');
  message.className = 'dashboard-chart-empty';
  message.textContent = 'No se pudo cargar esta gráfica';
  box.append(message);
}

function createChart(canvasId, config) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;
  try {
    if (instances.has(canvasId)) instances.get(canvasId).destroy();
    instances.set(canvasId, new Chart(canvas, config));
  } catch (_error) {
    showError(canvasId);
  }
}

function suggestedMax(values) {
  const max = Math.max(0, ...values.map((value) => Number(value) || 0));
  if (max === 0) return 1;
  const raw = max * 1.15;
  const magnitude = 10 ** Math.floor(Math.log10(raw));
  return Math.ceil(raw / magnitude) * magnitude;
}

function scaleOptions(values) {
  return {
    beginAtZero: true,
    suggestedMax: suggestedMax(values),
    ticks: { precision: 0, maxTicksLimit: 6 },
  };
}

function addLegend(elementId, labels, values, legendColors) {
  const element = document.getElementById(elementId);
  if (!element) return;
  element.replaceChildren();
  labels.forEach((label, index) => {
    const item = document.createElement('span');
    item.className = 'dashboard-chart-legend-item';
    const marker = document.createElement('span');
    marker.className = 'dashboard-chart-legend-marker';
    marker.style.backgroundColor = legendColors[index];
    item.append(marker, document.createTextNode(`${label} (${format(values[index])})`));
    element.append(item);
  });
}

function initialize() {
  const node = document.getElementById('dashboard-data');
  if (!node) return;
  let data;
  try {
    data = JSON.parse(node.textContent);
  } catch (_error) {
    document.querySelectorAll('.chart-box').forEach((box) => {
      box.innerHTML = '<div class="dashboard-chart-empty">No se pudo cargar esta gráfica</div>';
    });
    return;
  }

  const commonPlugins = {
    legend: { display: false },
  };

  if (hasValues(data.articulosPorMes)) {
    createChart('chartBarMeses', {
      type: 'bar',
      data: {
        labels: data.meses,
        datasets: [{
          label: 'Artículos recibidos',
          data: data.articulosPorMes,
          backgroundColor: data.meses.map((_, index) => index === new Date().getMonth() ? colors.green : 'rgba(34, 148, 111, .24)'),
          borderRadius: 6,
          borderSkipped: false,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 400 },
        plugins: {
          ...commonPlugins,
          tooltip: { callbacks: { label: (context) => `Artículos: ${format(context.parsed.y)}` } },
        },
        scales: {
          x: { grid: { display: false }, border: { display: false } },
          y: { ...scaleOptions(data.articulosPorMes), grid: { color: colors.grid }, border: { display: false } },
        },
      },
    });
  } else showEmpty('chartBarMeses');

  if (hasValues(data.estadosDonacion)) {
    const labels = ['Verificada', 'Recibida', 'Pendiente', 'Rechazada'];
    const legendColors = [colors.green, colors.blue, colors.amber, colors.coral];
    const total = data.estadosDonacion.reduce((sum, value) => sum + Number(value), 0);
    createChart('chartPieEstados', {
      type: 'doughnut',
      data: { labels, datasets: [{ data: data.estadosDonacion, backgroundColor: legendColors, borderWidth: 2, borderColor: '#fff' }] },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        animation: { duration: 400 },
        plugins: {
          legend: { display: false },
          centerTotal: { total },
          tooltip: { callbacks: { label: (context) => {
            const value = Number(context.raw) || 0;
            const percent = total ? Math.round(value / total * 100) : 0;
            return `${context.label}: ${format(value)} (${percent}%)`;
          } } },
        },
      },
    });
    addLegend('leyenda-estados', labels, data.estadosDonacion, legendColors);
  } else showEmpty('chartPieEstados');

  if (hasValues(data.productosData)) {
    const rows = data.productosLabels.map((label, index) => ({ label, value: Number(data.productosData[index]) || 0 })).sort((a, b) => b.value - a.value);
    createChart('chartProductos', horizontalConfig(rows, 'Artículos', colors.green));
  } else showEmpty('chartProductos');

  if (hasValues(data.estadosBeneficiario)) {
    const labels = ['Activo', 'En espera', 'Inactivo'];
    const legendColors = [colors.green, colors.amber, colors.gray];
    const total = data.estadosBeneficiario.reduce((sum, value) => sum + Number(value), 0);
    createChart('chartDonutBenef', {
      type: 'doughnut',
      data: { labels, datasets: [{ data: data.estadosBeneficiario, backgroundColor: legendColors, borderWidth: 2, borderColor: '#fff' }] },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        animation: { duration: 400 },
        plugins: {
          legend: { display: false },
          centerTotal: { total },
          tooltip: { callbacks: { label: (context) => `${context.label}: ${format(context.raw)}` } },
        },
      },
    });
    addLegend('leyenda-beneficiarios', labels, data.estadosBeneficiario, legendColors);
  } else showEmpty('chartDonutBenef');

  if (hasValues(data.tiposDonador)) {
    const labels = ['Anónimo', 'Persona', 'Grupo', 'Organización'];
    const rows = labels.map((label, index) => ({ label, value: Number(data.tiposDonador[index]) || 0 })).sort((a, b) => b.value - a.value);
    createChart('chartDonadorTipo', horizontalConfig(rows, 'Donadores', colors.green));
  } else showEmpty('chartDonadorTipo');

  if (hasValues(data.rolesData)) {
    const rows = data.rolesLabels.map((label, index) => ({ label, value: Number(data.rolesData[index]) || 0 })).sort((a, b) => b.value - a.value);
    createChart('chartRolUsuarios', horizontalConfig(rows, 'Usuarios', colors.blue));
  } else showEmpty('chartRolUsuarios');
}

function horizontalConfig(rows, datasetLabel, backgroundColor) {
  const values = rows.map((row) => row.value);
  return {
    type: 'bar',
    data: {
      labels: rows.map((row) => row.label),
      datasets: [{ label: datasetLabel, data: values, backgroundColor, borderRadius: 6, borderSkipped: false }],
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      animation: { duration: 400 },
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: (context) => `${datasetLabel}: ${format(context.parsed.x)}` } },
      },
      scales: {
        x: { ...scaleOptions(values), grid: { color: colors.grid }, border: { display: false } },
        y: {
          grid: { display: false },
          border: { display: false },
          ticks: {
            autoSkip: false,
            callback(value) {
              const label = this.getLabelForValue(value);
              return label.length > 18 ? `${label.slice(0, 17).trimEnd()}…` : label;
            },
          },
        },
      },
    },
  };
}

if (document.fonts?.ready) document.fonts.ready.then(initialize);
else initialize();

const resizeObserver = new ResizeObserver((entries) => {
  window.clearTimeout(window.__dashboardResizeTimer);
  window.__dashboardResizeTimer = window.setTimeout(() => {
    instances.forEach((chart) => {
      chart.options.animation = false;
      chart.resize();
    });
  }, 150);
});
document.querySelectorAll('.chart-box').forEach((box) => resizeObserver.observe(box));
