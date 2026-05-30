<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesion no valida.');
}

if (isEmployee()) {
    require __DIR__ . '/historial_vendedor.php';
    return;
}

require __DIR__ . '/admin.php';
