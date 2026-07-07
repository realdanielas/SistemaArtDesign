<?php
require_once __DIR__ . '/config/db.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$esAdmin = isAdmin();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistema Art Design | Dashboard</title>
    <script>
        (function () {
            var theme = localStorage.getItem('sad_theme');
            document.documentElement.setAttribute('data-bs-theme', theme === 'dark' ? 'dark' : 'light');
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        :root {
            --sad-sidebar-bg: #212529;
            --sad-dark: #292929;
            --sad-teal: #07bbab;
            --sad-teal-dark: #508479;
            --sad-red: #f70506;
            --sad-red-dark: #ad3d38;
            --bs-primary: #07bbab;
            --bs-primary-rgb: 7, 187, 171;
            --bs-danger: #f70506;
            --bs-danger-rgb: 247, 5, 6;
            --bs-body-color: #292929;
        }

        body {
            min-height: 100vh;
            background-color: #f4f6f5;
            color: var(--sad-dark);
        }

        [data-bs-theme="dark"] {
            --bs-body-color: #dee2e6;
            --bs-body-bg: #1a1a1a;
            --bs-secondary-color: #adb5bd;
            --bs-tertiary-color: #868e96;
            --bs-emphasis-color: #f8f9fa;
            --bs-heading-color: #f8f9fa;
        }

        [data-bs-theme="dark"] body {
            background-color: var(--bs-body-bg);
            color: var(--bs-body-color);
        }

        [data-bs-theme="dark"] .main-content,
        [data-bs-theme="dark"] #contenido-dinamico {
            color: var(--bs-body-color);
        }

        [data-bs-theme="dark"] .main-content h1,
        [data-bs-theme="dark"] .main-content h2,
        [data-bs-theme="dark"] .main-content h3,
        [data-bs-theme="dark"] .main-content h4,
        [data-bs-theme="dark"] .main-content h5,
        [data-bs-theme="dark"] .main-content h6,
        [data-bs-theme="dark"] #contenido-dinamico .h5,
        [data-bs-theme="dark"] #contenido-dinamico .h6 {
            color: var(--bs-heading-color);
        }

        [data-bs-theme="dark"] .text-muted {
            color: var(--bs-secondary-color) !important;
        }

        [data-bs-theme="dark"] .text-dark {
            color: var(--bs-body-color) !important;
        }

        [data-bs-theme="dark"] .card {
            background-color: #2b3035;
            color: var(--bs-body-color);
        }

        [data-bs-theme="dark"] #contenido-dinamico .card.bg-light,
        [data-bs-theme="dark"] #contenido-dinamico .monitoreo-kpi-card {
            background-color: #2b3035 !important;
            color: #dee2e6;
            border: 1px solid rgba(248, 249, 250, 0.35) !important;
        }

        [data-bs-theme="dark"] #contenido-dinamico .card.bg-light .text-muted,
        [data-bs-theme="dark"] #contenido-dinamico .monitoreo-kpi-card .text-muted {
            color: #adb5bd !important;
        }

        [data-bs-theme="dark"] #contenido-dinamico .card.bg-light .h4,
        [data-bs-theme="dark"] #contenido-dinamico .card.bg-light .h5,
        [data-bs-theme="dark"] #contenido-dinamico .monitoreo-kpi-card .h4,
        [data-bs-theme="dark"] #contenido-dinamico .monitoreo-kpi-card .h5 {
            color: #f8f9fa;
        }

        [data-bs-theme="dark"] .card-body,
        [data-bs-theme="dark"] .modal-content {
            color: var(--bs-body-color);
        }

        [data-bs-theme="dark"] .form-label,
        [data-bs-theme="dark"] .form-text,
        [data-bs-theme="dark"] legend,
        [data-bs-theme="dark"] .table td,
        [data-bs-theme="dark"] .table tbody th {
            color: var(--bs-body-color);
        }

        [data-bs-theme="dark"] .table {
            --bs-table-color: #dee2e6;
            --bs-table-bg: transparent;
            --bs-table-hover-color: #f8f9fa;
        }

        [data-bs-theme="dark"] .table-light,
        [data-bs-theme="dark"] .table thead th {
            background-color: #1a1d20 !important;
            color: #f8f9fa !important;
            border-color: #373b3e !important;
        }

        [data-bs-theme="dark"] .border,
        [data-bs-theme="dark"] .border-top,
        [data-bs-theme="dark"] fieldset {
            border-color: #495057 !important;
        }

        [data-bs-theme="dark"] .alert-warning {
            color: #664d03;
        }

        .sidebar {
            width: 270px;
            background-color: var(--sad-sidebar-bg);
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .sidebar .brand {
            color: #fff;
            text-decoration: none;
            font-weight: 700;
        }

        .sidebar .brand-logo {
            max-height: 52px;
            width: auto;
            object-fit: contain;
        }

        .sidebar .brand-title {
            font-size: 0.95rem;
            letter-spacing: 0.04em;
            line-height: 1.3;
        }

        .sidebar .menu-title {
            color: rgba(255, 255, 255, 0.55);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .sidebar-link {
            display: block;
            color: #dee2e6;
            text-decoration: none;
            padding: 0.6rem 0.75rem;
            border-radius: 0.5rem;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .sidebar-link:hover {
            background-color: var(--sad-teal-dark);
            color: #fff;
        }

        .sidebar-link.active {
            background-color: var(--sad-teal);
            color: #fff;
        }

        .sidebar-logout:hover {
            background-color: rgba(247, 5, 6, 0.18);
            color: #ffb4b4;
        }

        .sidebar-link .bi {
            width: 1rem;
            margin-right: 0.5rem;
        }

        .sidebar-theme-switch {
            margin-top: auto;
            width: 100%;
        }

        .sidebar-theme-switch .theme-switch-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            width: 100%;
        }

        .sidebar-theme-switch .form-check-label {
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.9rem;
            flex: 1;
            margin-bottom: 0;
        }

        .sidebar-theme-switch .form-check.form-switch {
            margin-bottom: 0;
            padding-left: 0;
            min-height: auto;
        }

        .sidebar-theme-switch .form-check-input {
            cursor: pointer;
            margin-left: 0;
            float: none;
        }

        .main-content {
            margin-left: 270px;
            min-height: 100vh;
        }

        .btn-primary {
            --bs-btn-bg: var(--sad-teal);
            --bs-btn-border-color: var(--sad-teal);
            --bs-btn-hover-bg: var(--sad-teal-dark);
            --bs-btn-hover-border-color: var(--sad-teal-dark);
            --bs-btn-active-bg: var(--sad-teal-dark);
            --bs-btn-active-border-color: var(--sad-teal-dark);
            --bs-btn-focus-shadow-rgb: 7, 187, 171;
        }

        .btn-outline-primary {
            --bs-btn-color: var(--sad-teal);
            --bs-btn-border-color: var(--sad-teal);
            --bs-btn-hover-bg: var(--sad-teal);
            --bs-btn-hover-border-color: var(--sad-teal);
            --bs-btn-active-bg: var(--sad-teal-dark);
            --bs-btn-active-border-color: var(--sad-teal-dark);
        }

        .btn-danger {
            --bs-btn-bg: var(--sad-red);
            --bs-btn-border-color: var(--sad-red);
            --bs-btn-hover-bg: var(--sad-red-dark);
            --bs-btn-hover-border-color: var(--sad-red-dark);
            --bs-btn-active-bg: var(--sad-red-dark);
            --bs-btn-active-border-color: var(--sad-red-dark);
        }

        .text-primary { color: var(--sad-teal) !important; }
        .bg-primary { background-color: var(--sad-teal) !important; }
        .border-primary { border-color: var(--sad-teal) !important; }

        .form-check-input:checked {
            background-color: var(--sad-teal);
            border-color: var(--sad-teal);
        }

        .pagination .page-link { color: var(--sad-teal-dark); }
        .pagination .page-item.active .page-link {
            background-color: var(--sad-teal);
            border-color: var(--sad-teal);
        }

        .btn-pausar-orden {
            --bs-btn-bg: #fd7e14;
            --bs-btn-border-color: #fd7e14;
            --bs-btn-color: #fff;
            --bs-btn-hover-bg: #e96b0a;
            --bs-btn-hover-border-color: #dc6509;
            --bs-btn-active-bg: #dc6509;
            --bs-btn-active-border-color: #ca5d08;
        }

        .btn-guardar-pedido {
            --bs-btn-bg: #1cc1b0;
            --bs-btn-border-color: #1cc1b0;
            --bs-btn-color: #fff;
            --bs-btn-hover-bg: #18a89a;
            --bs-btn-hover-border-color: #159688;
            --bs-btn-active-bg: #159688;
            --bs-btn-active-border-color: #12857a;
        }

        @media (max-width: 991.98px) {
            .sidebar { position: static; width: 100%; min-height: auto; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <aside class="sidebar p-3">
        <a href="#" class="brand d-flex flex-column align-items-center text-center mb-4 w-100">
            <img src="img/logo_ad.png" alt="Logo Art Design" class="brand-logo mb-2" onerror="this.style.display='none';">
            <span class="brand-title">Sistema Art Design</span>
        </a>

        <?php if ($esAdmin): ?>
        <div class="mb-3">
            <span class="menu-title d-block mb-2">Reportes</span>
            <a href="#" class="sidebar-link" data-url="reportes/index.php"><i class="bi bi-bar-chart-line"></i>Estadísticas</a>
        </div>
        <?php endif; ?>

        <div class="mb-3">
            <span class="menu-title d-block mb-2">Gestión de Pedidos</span>
            <?php if ($esAdmin): ?>
            <a href="#" class="sidebar-link" data-url="pedidos/index.php" data-default="true"><i class="bi bi-broadcast-pin"></i>Monitoreo</a>
            <?php else: ?>
            <a href="#" class="sidebar-link" data-url="pedidos/index.php" data-default="true"><i class="bi bi-clock-history"></i>Mis pedidos</a>
            <?php endif; ?>
            <a href="#" class="sidebar-link" data-url="ordenes/index.php"><i class="bi bi-plus-circle"></i>Nueva Orden</a>
        </div>

        <div class="mb-3">
            <span class="menu-title d-block mb-2">Facturación</span>
            <a href="#" class="sidebar-link" data-url="clientes/index.php"><i class="bi bi-person-vcard"></i>Clientes</a>
        </div>

        <div class="mb-3">
            <span class="menu-title d-block mb-2">Inventario</span>
            <a href="#" class="sidebar-link" data-url="productos/index.php"><i class="bi bi-box-seam"></i>Productos</a>
            <a href="#" class="sidebar-link" data-url="categorias/index.php"><i class="bi bi-journal-text"></i>Categorías</a>
        </div>

        <div class="mb-3">
            <span class="menu-title d-block mb-2">Cuenta</span>
            <?php if ($esAdmin): ?>
            <a href="#" class="sidebar-link" data-url="usuarios/index.php"><i class="bi bi-people"></i>Usuarios</a>
            <?php else: ?>
            <a href="#" class="sidebar-link" data-url="usuarios/perfil.php"><i class="bi bi-person"></i>Mi perfil</a>
            <?php endif; ?>
            <a href="configurar_2fa.php" class="sidebar-link"><i class="bi bi-shield-lock"></i>Autenticación 2FA</a>
        </div>

        <div class="sidebar-theme-switch pt-3 border-top border-secondary-subtle">
            <div class="theme-switch-row px-1">
                <label class="form-check-label" for="switch-modo-oscuro">Modo Oscuro</label>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="switch-modo-oscuro" aria-label="Activar modo oscuro">
                </div>
            </div>
        </div>

        <div class="mt-3 pt-3 border-top border-secondary-subtle">
            <span class="menu-title d-block mb-2">Sesión</span>
            <a href="#" class="sidebar-link sidebar-logout" data-bs-toggle="modal" data-bs-target="#logoutModal"><i class="bi bi-door-open"></i>Cerrar Sesión</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="container-fluid p-4 p-md-5">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h1 class="h4 mb-1">Dashboard Profesional</h1>
                    <p class="text-muted mb-0">Bienvenido, <?= e((string) $user['nombre']); ?> (<?= e((string) $user['tipo_usuario']); ?>)</p>
                </div>
            </div>
            <div id="contenido-dinamico" class="vstack gap-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-2">Cargando panel...</h2>
                        <p class="text-muted mb-0">Selecciona una opción del menú.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmar cierre de sesión</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">¿Deseas cerrar tu sesión actual?</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <a href="logout.php" class="btn btn-danger">Cerrar sesión</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.SAD_ROLE_ID = <?= json_encode(getRoleId(), JSON_THROW_ON_ERROR); ?>;
        window.SAD_USER_ID = <?= (int) getUserId(); ?>;
    </script>
    <script src="js/theme.js?v=9"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <script src="js/listado-tabla.js?v=9"></script>
    <script src="js/usuarios.js?v=9"></script>
    <script src="js/categorias.js?v=9"></script>
    <script src="js/productos.js?v=9"></script>
    <script src="js/clientes.js?v=9"></script>
    <script src="js/pedidos.js?v=9"></script>
    <script src="js/reportes.js?v=9"></script>
    <script src="js/scripts.js?v=9"></script>
</body>
</html>
