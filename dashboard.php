<?php
require_once __DIR__ . '/config/db.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$esAdmin = isAdmin();
$defaultUrl = $esAdmin ? 'pedidos/index.php' : 'pedidos/index.php';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SistemaArtDesign | Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; background-color: #f8f9fa; }
        .sidebar { width: 270px; background-color: #343a40; position: fixed; top: 0; left: 0; overflow-y: auto; min-height: 100vh; }
        .sidebar .brand { color: #fff; text-decoration: none; font-weight: 700; }
        .sidebar .menu-title { color: #adb5bd; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.08em; }
        .sidebar-link { display: block; color: #dee2e6; text-decoration: none; padding: 0.6rem 0.75rem; border-radius: 0.5rem; }
        .sidebar-link:hover, .sidebar-link.active { background-color: #495057; color: #fff; }
        .sidebar-logout:hover { background-color: rgba(220, 53, 69, 0.2); color: #f8d7da; }
        .sidebar-link .bi { width: 1rem; margin-right: 0.5rem; }
        .main-content { margin-left: 270px; min-height: 100vh; }
        @media (max-width: 991.98px) {
            .sidebar { position: static; width: 100%; min-height: auto; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <aside class="sidebar p-3">
        <a href="#" class="brand d-inline-block mb-4">SistemaArtDesign</a>

        <div class="mb-3">
            <span class="menu-title d-block mb-2">Reportes</span>
            <a href="#" class="sidebar-link" data-url="reportes/index.php"><i class="bi bi-bar-chart-line"></i>Estadisticas</a>
        </div>

        <div class="mb-3">
            <span class="menu-title d-block mb-2">Gestion de Pedidos</span>
            <?php if ($esAdmin): ?>
            <a href="#" class="sidebar-link" data-url="pedidos/index.php" data-default="true"><i class="bi bi-broadcast-pin"></i>Monitoreo</a>
            <?php else: ?>
            <a href="#" class="sidebar-link" data-url="pedidos/index.php" data-default="true"><i class="bi bi-clock-history"></i>Mis pedidos</a>
            <?php endif; ?>
            <a href="#" class="sidebar-link" data-url="ordenes/index.php"><i class="bi bi-plus-circle"></i>Nueva Orden</a>
        </div>

        <div class="mb-3">
            <span class="menu-title d-block mb-2">Inventario</span>
            <a href="#" class="sidebar-link" data-url="productos/index.php"><i class="bi bi-box-seam"></i>Productos</a>
            <a href="#" class="sidebar-link" data-url="categorias/index.php"><i class="bi bi-journal-text"></i>Categorias</a>
        </div>

        <div class="mb-3">
            <span class="menu-title d-block mb-2">Cuenta</span>
            <?php if ($esAdmin): ?>
            <a href="#" class="sidebar-link" data-url="usuarios/index.php"><i class="bi bi-people"></i>Usuarios</a>
            <?php else: ?>
            <a href="#" class="sidebar-link" data-url="usuarios/perfil.php"><i class="bi bi-person"></i>Mi perfil</a>
            <?php endif; ?>
            <a href="configurar_2fa.php" class="sidebar-link"><i class="bi bi-shield-lock"></i>Autenticacion 2FA</a>
        </div>

        <div class="mt-4 pt-3 border-top border-secondary-subtle">
            <span class="menu-title d-block mb-2">Sesion</span>
            <a href="#" class="sidebar-link sidebar-logout" data-bs-toggle="modal" data-bs-target="#logoutModal"><i class="bi bi-door-open"></i>Cerrar Sesion</a>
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
                        <p class="text-muted mb-0">Selecciona una opcion del menu.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmar cierre de sesion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">Deseas cerrar tu sesion actual?</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <a href="logout.php" class="btn btn-danger">Cerrar sesion</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.SAD_ROLE_ID = <?= json_encode(getRoleId(), JSON_THROW_ON_ERROR); ?>;
        window.SAD_USER_ID = <?= (int) getUserId(); ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/usuarios.js"></script>
    <script src="js/categorias.js"></script>
    <script src="js/productos.js"></script>
    <script src="js/pedidos.js"></script>
    <script src="js/reportes.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>
