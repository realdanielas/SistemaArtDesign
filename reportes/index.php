<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesion no valida.');
}

$esAdmin = isAdmin();
$fechaDesdeDefault = date('Y-01-01');
$fechaHastaDefault = date('Y-m-d');
?>

<style>
    .chart-wrapper {
        position: relative;
        min-height: inherit;
    }
    .chart-empty-state {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 1rem;
        color: #6c757d;
        font-size: 0.9rem;
        background: #f8f9fa;
        border-radius: 0.375rem;
    }
    @media print {
        @page {
            margin: 1cm;
        }
        #panel-reportes .card {
            break-inside: avoid;
            box-shadow: none !important;
            border: 1px solid #dee2e6 !important;
        }
        #panel-reportes .row > [class*="col-"] {
            width: 100% !important;
            max-width: 100% !important;
            flex: 0 0 100% !important;
        }
        #panel-reportes .ratio,
        #panel-reportes .chart-wrapper {
            min-height: 260px !important;
        }
        #panel-reportes canvas {
            max-width: 100% !important;
        }
        .chart-empty-state {
            background: #fff;
            border: 1px dashed #ced4da;
        }
    }
</style>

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
            <div id="reportes-error" class="alert alert-danger d-none mb-3" role="alert"></div>

            <form id="filtros-reportes" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="reportes-desde" class="form-label small mb-1">Desde</label>
                    <input type="date" class="form-control form-control-sm" id="reportes-desde" name="desde" value="<?= e($fechaDesdeDefault); ?>" required>
                </div>
                <div class="col-md-3">
                    <label for="reportes-hasta" class="form-label small mb-1">Hasta</label>
                    <input type="date" class="form-control form-control-sm" id="reportes-hasta" name="hasta" value="<?= e($fechaHastaDefault); ?>" required>
                </div>
                <div class="col-md-6 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-funnel me-1"></i>Aplicar filtros
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-sm" id="btn-exportar-pdf">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Exportar a PDF
                    </button>
                    <button type="button" class="btn btn-outline-success btn-sm" id="btn-exportar-excel">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exportar a Excel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h6 mb-3">Pedidos por canal</h3>
                    <div class="ratio ratio-1x1 chart-wrapper">
                        <canvas id="chart-canal"></canvas>
                        <div id="chart-canal-empty" class="chart-empty-state d-none" aria-live="polite"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h6 mb-3">Ventas acumuladas por mes (periodo filtrado)</h3>
                    <div class="chart-wrapper" style="min-height: 280px;">
                        <canvas id="chart-ventas"></canvas>
                        <div id="chart-ventas-empty" class="chart-empty-state d-none" aria-live="polite"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h3 class="h6 mb-3">Tiempo de diseno vs ganancias por ordenes</h3>
            <p class="text-muted small mb-3">Comparacion mensual de horas de diseno acumuladas y total de ganancias en pedidos.</p>
            <div class="chart-wrapper" style="min-height: 320px;">
                <canvas id="chart-rentabilidad"></canvas>
                <div id="chart-rentabilidad-empty" class="chart-empty-state d-none" aria-live="polite"></div>
            </div>
        </div>
    </div>
</div>
