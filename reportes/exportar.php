<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesion no valida.');
}

$formato = strtolower(trim((string) ($_GET['formato'] ?? 'csv')));
$desde = trim((string) ($_GET['desde'] ?? ''));
$hasta = trim((string) ($_GET['hasta'] ?? ''));

if ($desde === '' || $hasta === '') {
    http_response_code(422);
    exit('Debe indicar rango de fechas (desde y hasta).');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    http_response_code(422);
    exit('Formato de fecha invalido. Use YYYY-MM-DD.');
}

if ($desde > $hasta) {
    http_response_code(422);
    exit('La fecha "desde" no puede ser mayor que "hasta".');
}

$esVendedor = isEmployee();
$idVendedor = getUserId();

try {
    if ($esVendedor) {
        $sql = 'SELECT p.id, p.fecha, p.total, p.canal, p.estado_pago, p.estado_entrega, u.nombre AS vendedor
                FROM pedidos p
                INNER JOIN usuarios u ON u.id = p.id_vendedor
                WHERE p.id_vendedor = ? AND DATE(p.fecha) BETWEEN ? AND ?
                ORDER BY p.fecha ASC';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iss', $idVendedor, $desde, $hasta);
    } else {
        $sql = 'SELECT p.id, p.fecha, p.total, p.canal, p.estado_pago, p.estado_entrega, u.nombre AS vendedor
                FROM pedidos p
                INNER JOIN usuarios u ON u.id = p.id_vendedor
                WHERE DATE(p.fecha) BETWEEN ? AND ?
                ORDER BY p.fecha ASC';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $desde, $hasta);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $filas = [];
    $totalVentas = 0.0;

    while ($row = $result->fetch_assoc()) {
        $totalVentas += (float) $row['total'];
        $filas[] = $row;
    }
    $stmt->close();

    if ($formato !== 'csv') {
        http_response_code(400);
        exit('Formato no soportado.');
    }

    $nombreArchivo = sprintf('reporte_%s_%s.csv', $desde, $hasta);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    $salida = fopen('php://output', 'w');
    if ($salida === false) {
        throw new RuntimeException('No se pudo generar el archivo.');
    }

    fprintf($salida, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($salida, ['Reporte de pedidos - Sistema Art Design']);
    fputcsv($salida, ['Periodo', $desde . ' a ' . $hasta]);
    fputcsv($salida, ['Alcance', $esVendedor ? 'Personal (vendedor)' : 'Global (administrador)']);
    fputcsv($salida, ['Total ventas periodo', number_format($totalVentas, 2, '.', '')]);
    fputcsv($salida, []);

    $encabezados = ['ID', 'Fecha', 'Vendedor', 'Canal', 'Total', 'Estado pago', 'Estado entrega'];
    fputcsv($salida, $encabezados);

    foreach ($filas as $pedido) {
        fputcsv($salida, [
            (int) $pedido['id'],
            (string) $pedido['fecha'],
            (string) $pedido['vendedor'],
            (string) $pedido['canal'],
            number_format((float) $pedido['total'], 2, '.', ''),
            (string) $pedido['estado_pago'],
            (string) $pedido['estado_entrega'],
        ]);
    }

    fclose($salida);
} catch (Throwable $e) {
    http_response_code(500);
    exit('No se pudo exportar el reporte.');
}
