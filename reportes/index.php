<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesion no valida.');
}

$esAdmin = isAdmin();
?>

<img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" 
     style="display:none;" 
     onerror="
        (function() {
            function cargarGraficos() {
                // Verificar si la lógica de reportes existe en el archivo js/reportes.js
                if (typeof inicializarReportes === 'function') {
                    inicializarReportes();
                } else if (typeof cargarReportes === 'function') {
                    cargarReportes();
                } else {
                    // Si el script js/reportes.js se ejecutó directo en la raíz, 
                    // forzamos su recarga manual ahora que los canvas existen en pantalla
                    const viejoScript = document.querySelector('script[src=\'js/reportes.js\']');
                    if (viejoScript) viejoScript.remove();
                    const nuevoScript = document.createElement('script');
                    nuevoScript.src = 'js/reportes.js?v=' + Date.now();
                    document.body.appendChild(nuevoScript);
                }
            }

            // Si Chart.js no se ha cargado en el dashboard, lo inyectamos en caliente
            if (typeof Chart === 'undefined') {
                const scriptChart = document.createElement('script');
                scriptChart.src = 'https://cdn.jsdelivr.net/npm/chart.js';
                scriptChart.onload = cargarGraficos;
                document.head.appendChild(scriptChart);
            } else {
                // Si ya existía globalmente, cargamos directo los datos
                cargarGraficos();
            }
        })();
     ">

<div class="vstack gap-3" id="panel-reportes">
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-1">Reportes visuales</h2>
                    <p class="text-muted mb-0 small">
                        <?= $esAdmin
                            ? 'Vista consolidada global de la empresa.'
                            : 'Metricas filtradas a tus pedidos y ordenes.'; ?>
                    </p>
                </div>
                <span class="badge <?= $esAdmin ? 'text-bg-primary' : 'text-bg-secondary'; ?>">
                    <?= $esAdmin ? 'Administrador' : 'Vendedor'; ?>
                </span>
            </div>
            <div id="reportes-error" class="alert alert-danger d-none mb-0" role="alert"></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h6 mb-3">Pedidos por canal</h3>
                    <div class="ratio ratio-1x1">
                        <canvas id="chart-canal"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h6 mb-3">Ventas acumuladas por mes (<?= (int) date('Y'); ?>)</h3>
                    <div style="min-height: 280px;">
                        <canvas id="chart-ventas"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h3 class="h6 mb-3">Tiempo de diseno vs ganancias por ordenes</h3>
            <p class="text-muted small mb-3">Comparacion mensual de horas de diseno acumuladas y total de ganancias en pedidos.</p>
            <div style="min-height: 320px;">
                <canvas id="chart-rentabilidad"></canvas>
            </div>
        </div>
    </div>
</div>