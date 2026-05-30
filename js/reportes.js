/**
 * Lógica Analítica de Reportes con Soporte Perimetral para Arquitecturas SPA
 */
(function() {
    // Función contenedora que procesa los gráficos una vez que la librería está lista
    function renderizarPaneles() {
        // 1. Verificación Crítica: Si Chart.js no se ha inicializado en la ventana, esperar un momento
        if (typeof Chart === 'undefined') {
            setTimeout(renderizarPaneles, 200); // Reintentar en 200 milisegundos
            return;
        }

        // 2. Localización de los Canvas inyectados por el SPA
        const ctxCanal = document.getElementById('chart-canal');
        const ctxVentas = document.getElementById('chart-ventas');
        const ctxRentabilidad = document.getElementById('chart-rentabilidad');

        // Control de Seguridad: Si los elementos no existen en el DOM, abortar ejecución
        if (!ctxCanal || !ctxVentas || !ctxRentabilidad) {
            return;
        }

        // 3. Consumo Seguro de la API de Datos en el Backend
        fetch('reportes/get_datos.php')
            .then(response => {
                if (!response.ok) throw new Error('Error en la comunicación con el servidor');
                return response.json();
            })
            .then(data => {
                if (!data.success) {
                    const errorDiv = document.getElementById('reportes-error');
                    if (errorDiv) {
                        errorDiv.textContent = data.message;
                        errorDiv.classList.remove('d-none');
                    }
                    return;
                }

                // =========================================================
                // GRÁFICO 1: PEDIDOS POR CANAL (DONA)
                // =========================================================
                new Chart(ctxCanal.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: data.charts.canal.labels,
                        datasets: [{
                            data: data.charts.canal.data,
                            backgroundColor: ['#4CAF50', '#2196F3'],
                            borderWidth: 1
                        }]
                    },
                    options: { responsive: true, maintainAspectRatio: false }
                });

                // =========================================================
                // GRÁFICO 2: VENTAS ACUMULADAS POR MES (BARRAS)
                // =========================================================
                new Chart(ctxVentas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: data.charts.ventasMensuales.labels,
                        datasets: [{
                            label: 'Ventas ($)',
                            data: data.charts.ventasMensuales.data,
                            backgroundColor: 'rgba(33, 150, 243, 0.7)',
                            borderColor: '#2196F3',
                            borderWidth: 1
                        }]
                    },
                    options: { responsive: true, maintainAspectRatio: false }
                });

                // =========================================================
                // GRÁFICO 3: TIEMPO DE DISEÑO VS GANANCIAS (DOBLE EJE)
                // =========================================================
                new Chart(ctxRentabilidad.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: data.charts.rentabilidad.labels,
                        datasets: [
                            {
                                label: 'Horas de Diseño',
                                data: data.charts.rentabilidad.tiempoHoras,
                                borderColor: '#FF9800',
                                backgroundColor: 'rgba(255, 152, 0, 0.2)',
                                yAxisID: 'y'
                            },
                            {
                                label: 'Ganancias ($)',
                                data: data.charts.rentabilidad.ganancias,
                                borderColor: '#E91E63',
                                backgroundColor: 'rgba(233, 30, 99, 0.2)',
                                yAxisID: 'y1'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { type: 'linear', display: true, position: 'left' },
                            y1: { type: 'linear', display: true, position: 'right', grid: { drawOnChartArea: false } }
                        }
                    }
                });
            })
            .catch(error => console.error('Error al renderizar reportes:', error));
    }

    // Inicializar el bucle de renderizado seguro
    renderizarPaneles();
})();