(() => {
    'use strict';

    const CHART_IDS = ['chart-canal', 'chart-ventas', 'chart-rentabilidad'];
    const chartInstances = {};
    const EMPTY_MESSAGE = 'Sin datos disponibles para el periodo seleccionado';

    /** Ultima respuesta JSON del servidor; se reutiliza al exportar PDF. */
    let ultimosDatosReporte = null;

    const currencyFormatter = new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    function destroyChart(canvasId) {
        if (chartInstances[canvasId]) {
            chartInstances[canvasId].destroy();
            delete chartInstances[canvasId];
        }
    }

    function destroyAllCharts() {
        CHART_IDS.forEach(destroyChart);
    }

    function toggleEmptyState(canvasId, showEmpty, message) {
        const canvas = document.getElementById(canvasId);
        const emptyEl = document.getElementById(`${canvasId}-empty`);
        if (canvas) {
            canvas.classList.toggle('d-none', showEmpty);
        }
        if (emptyEl) {
            emptyEl.textContent = message || EMPTY_MESSAGE;
            emptyEl.classList.toggle('d-none', !showEmpty);
        }
    }

    function resetChartContainers() {
        CHART_IDS.forEach((id) => toggleEmptyState(id, false));
    }

    function showGlobalError(message) {
        const errorDiv = document.getElementById('reportes-error');
        if (!errorDiv) {
            return;
        }
        errorDiv.textContent = message;
        errorDiv.classList.remove('d-none');
    }

    function hideGlobalError() {
        const errorDiv = document.getElementById('reportes-error');
        if (!errorDiv) {
            return;
        }
        errorDiv.textContent = '';
        errorDiv.classList.add('d-none');
    }

    function hasCanalData(labels, data) {
        return Array.isArray(labels)
            && labels.length > 0
            && Array.isArray(data)
            && data.some((value) => Number(value) > 0);
    }

    function hasVentasData(data) {
        return Array.isArray(data) && data.some((value) => Number(value) > 0);
    }

    function hasRentabilidadData(tiempoHoras, ganancias) {
        const tieneTiempo = Array.isArray(tiempoHoras) && tiempoHoras.some((value) => Number(value) > 0);
        const tieneGanancias = Array.isArray(ganancias) && ganancias.some((value) => Number(value) > 0);
        return tieneTiempo || tieneGanancias;
    }

    function buildTooltipLabel(context) {
        const label = context.dataset.label || '';
        const parsed = context.parsed;
        const rawValue = parsed && parsed.y !== undefined ? parsed.y : context.raw;

        if (/ganancias|ventas|\(\$\)/i.test(label)) {
            return `${label}: ${currencyFormatter.format(Number(rawValue) || 0)}`;
        }
        if (/horas/i.test(label)) {
            return `${label}: ${rawValue} h`;
        }
        if (context.chart.config.type === 'doughnut') {
            return `${context.label}: ${rawValue}`;
        }
        return `${label}: ${rawValue}`;
    }

    function commonPluginsOptions() {
        return {
            legend: { position: 'bottom' },
            tooltip: {
                callbacks: {
                    label: buildTooltipLabel
                }
            }
        };
    }

    function createChart(canvasId, config) {
        destroyChart(canvasId);
        const canvas = document.getElementById(canvasId);
        if (!canvas) {
            return null;
        }
        chartInstances[canvasId] = new Chart(canvas.getContext('2d'), config);
        return chartInstances[canvasId];
    }

    /**
     * Lee el rango de fechas del formulario de filtros.
     * @returns {{desde: string, hasta: string}}
     */
    function obtenerFiltrosFecha() {
        const desde = document.getElementById('reportes-desde')?.value || '';
        const hasta = document.getElementById('reportes-hasta')?.value || '';
        return { desde, hasta };
    }

    /**
     * Solicita datos al backend y renderiza los graficos Chart.js del panel.
     */
    async function cargarDatosYRenderizar() {
        const ctxCanal = document.getElementById('chart-canal');
        const ctxVentas = document.getElementById('chart-ventas');
        const ctxRentabilidad = document.getElementById('chart-rentabilidad');

        if (!ctxCanal || !ctxVentas || !ctxRentabilidad) {
            return;
        }

        const { desde, hasta } = obtenerFiltrosFecha();
        if (!desde || !hasta) {
            showGlobalError('Seleccione fechas validas en los filtros.');
            return;
        }

        hideGlobalError();
        resetChartContainers();
        destroyAllCharts();

        const params = new URLSearchParams({ desde, hasta });

        try {
            const response = await fetch(`reportes/get_datos.php?${params.toString()}`, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error('Error en la comunicacion con el servidor');
            }

            const data = await response.json();

            if (!data.success) {
                showGlobalError(data.message || 'No se pudieron obtener los datos.');
                CHART_IDS.forEach((id) => toggleEmptyState(id, true));
                return;
            }

            ultimosDatosReporte = data;
            const charts = data.charts || {};

            if (hasCanalData(charts.canal?.labels, charts.canal?.data)) {
                createChart('chart-canal', {
                    type: 'doughnut',
                    data: {
                        labels: charts.canal.labels,
                        datasets: [{
                            data: charts.canal.data,
                            backgroundColor: ['#4CAF50', '#2196F3', '#9C27B0', '#FF5722'],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: commonPluginsOptions()
                    }
                });
            } else {
                toggleEmptyState('chart-canal', true);
            }

            const ventasData = charts.ventasMensuales?.data || [];
            if (hasVentasData(ventasData)) {
                createChart('chart-ventas', {
                    type: 'bar',
                    data: {
                        labels: charts.ventasMensuales.labels,
                        datasets: [{
                            label: 'Ventas ($)',
                            data: ventasData,
                            backgroundColor: 'rgba(33, 150, 243, 0.7)',
                            borderColor: '#2196F3',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: commonPluginsOptions(),
                        scales: {
                            x: {
                                ticks: {
                                    autoSkip: false,
                                    maxRotation: 45,
                                    minRotation: 0
                                }
                            },
                            y: {
                                ticks: {
                                    callback: (value) => currencyFormatter.format(Number(value))
                                }
                            }
                        }
                    }
                });
            } else {
                toggleEmptyState('chart-ventas', true);
            }

            const tiempoHoras = charts.rentabilidad?.tiempoHoras || [];
            const ganancias = charts.rentabilidad?.ganancias || [];
            if (hasRentabilidadData(tiempoHoras, ganancias)) {
                createChart('chart-rentabilidad', {
                    type: 'line',
                    data: {
                        labels: charts.rentabilidad.labels,
                        datasets: [
                            {
                                label: 'Horas de Diseno',
                                data: tiempoHoras,
                                borderColor: '#FF9800',
                                backgroundColor: 'rgba(255, 152, 0, 0.2)',
                                yAxisID: 'y'
                            },
                            {
                                label: 'Ganancias ($)',
                                data: ganancias,
                                borderColor: '#E91E63',
                                backgroundColor: 'rgba(233, 30, 99, 0.2)',
                                yAxisID: 'y1'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: commonPluginsOptions(),
                        scales: {
                            y: {
                                type: 'linear',
                                display: true,
                                position: 'left',
                                title: { display: true, text: 'Horas' }
                            },
                            y1: {
                                type: 'linear',
                                display: true,
                                position: 'right',
                                grid: { drawOnChartArea: false },
                                title: { display: true, text: 'Ganancias' },
                                ticks: {
                                    callback: (value) => currencyFormatter.format(Number(value))
                                }
                            }
                        }
                    }
                });
            } else {
                toggleEmptyState('chart-rentabilidad', true);
            }
        } catch (error) {
            console.error('Error al renderizar reportes:', error);
            showGlobalError('No se pudieron cargar los reportes. Intenta nuevamente.');
            CHART_IDS.forEach((id) => toggleEmptyState(id, true));
        }
    }

    function ensureChartJsLoaded(callback) {
        if (typeof Chart !== 'undefined') {
            callback();
            return;
        }

        const existingScript = document.querySelector('script[data-sad-chartjs="1"]');
        if (existingScript) {
            existingScript.addEventListener('load', callback, { once: true });
            return;
        }

        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/chart.js';
        script.dataset.sadChartjs = '1';
        script.onload = callback;
        document.head.appendChild(script);
    }

    /**
     * Genera PDF con resumen del periodo usando jsPDF + autoTable (datos tabulares del JSON).
     */
    function exportarReportePdf() {
        const { desde, hasta } = obtenerFiltrosFecha();
        if (!desde || !hasta) {
            showGlobalError('Seleccione fechas antes de exportar.');
            return;
        }

        if (typeof window.jspdf === 'undefined' || typeof window.jspdf.jsPDF === 'undefined') {
            showGlobalError('La libreria jsPDF no esta cargada.');
            return;
        }

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });

        doc.setFontSize(14);
        doc.text('Reporte de Estadisticas - Sistema Art Design', 14, 18);
        doc.setFontSize(10);
        doc.text(`Periodo: ${desde} al ${hasta}`, 14, 26);

        const charts = ultimosDatosReporte?.charts || {};

        if (typeof doc.autoTable === 'function' && charts.ventasMensuales?.labels?.length) {
            const filasVentas = charts.ventasMensuales.labels.map((label, index) => [
                label,
                currencyFormatter.format(Number(charts.ventasMensuales.data[index]) || 0)
            ]);
            doc.autoTable({
                startY: 32,
                head: [['Mes', 'Ventas']],
                body: filasVentas,
                theme: 'striped',
                headStyles: { fillColor: [33, 150, 243] }
            });
        }

        if (typeof doc.autoTable === 'function' && charts.canal?.labels?.length) {
            const startY = doc.lastAutoTable ? doc.lastAutoTable.finalY + 8 : 80;
            const filasCanal = charts.canal.labels.map((label, index) => [
                label,
                String(charts.canal.data[index] ?? 0)
            ]);
            doc.autoTable({
                startY,
                head: [['Canal', 'Pedidos']],
                body: filasCanal,
                theme: 'striped',
                headStyles: { fillColor: [76, 175, 80] }
            });
        }

        doc.save(`reporte_${desde}_${hasta}.pdf`);
    }

    /**
     * Descarga CSV generado en PHP con detalle de pedidos del rango seleccionado.
     */
    function exportarReporteExcel() {
        const { desde, hasta } = obtenerFiltrosFecha();
        if (!desde || !hasta) {
            showGlobalError('Seleccione fechas antes de exportar.');
            return;
        }

        const params = new URLSearchParams({ formato: 'csv', desde, hasta });
        window.location.href = `reportes/exportar.php?${params.toString()}`;
    }

    function initControlesReportes() {
        const formFiltros = document.getElementById('filtros-reportes');
        const btnPdf = document.getElementById('btn-exportar-pdf');
        const btnExcel = document.getElementById('btn-exportar-excel');

        if (formFiltros) {
            formFiltros.addEventListener('submit', (event) => {
                event.preventDefault();
                ensureChartJsLoaded(cargarDatosYRenderizar);
            });
        }

        if (btnPdf) {
            btnPdf.addEventListener('click', exportarReportePdf);
        }

        if (btnExcel) {
            btnExcel.addEventListener('click', exportarReporteExcel);
        }
    }

    function initReportesModule() {
        initControlesReportes();
        ensureChartJsLoaded(cargarDatosYRenderizar);
    }

    window.initReportesModule = initReportesModule;
    window.destruirReportesModule = destroyAllCharts;
})();
