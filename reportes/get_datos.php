<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesion no valida.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido.']);
    exit;
}

$esVendedor = isEmployee();
$idVendedor = getUserId();
$anioActual = (int) date('Y');

$mesesEtiquetas = [
    1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
    5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
    9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
];

try {
    if ($esVendedor) {
        $sqlCanal = 'SELECT canal, COUNT(*) AS total
                     FROM pedidos
                     WHERE id_vendedor = ?
                     GROUP BY canal';
        $stmtCanal = $conn->prepare($sqlCanal);
        $stmtCanal->bind_param('i', $idVendedor);
    } else {
        $sqlCanal = 'SELECT canal, COUNT(*) AS total
                     FROM pedidos
                     GROUP BY canal';
        $stmtCanal = $conn->prepare($sqlCanal);
    }

    $stmtCanal->execute();
    $resultCanal = $stmtCanal->get_result();
    $canalLabels = [];
    $canalData = [];
    while ($row = $resultCanal->fetch_assoc()) {
        $canalKey = (string) $row['canal'];
        $canalLabels[] = $canalKey === 'en_linea' ? 'En linea' : 'Presencial';
        $canalData[] = (int) $row['total'];
    }
    $stmtCanal->close();

    if ($esVendedor) {
        $sqlVentas = 'SELECT MONTH(fecha) AS mes, COALESCE(SUM(total), 0) AS ventas
                      FROM pedidos
                      WHERE YEAR(fecha) = ? AND id_vendedor = ?
                      GROUP BY MONTH(fecha)
                      ORDER BY mes ASC';
        $stmtVentas = $conn->prepare($sqlVentas);
        $stmtVentas->bind_param('ii', $anioActual, $idVendedor);
    } else {
        $sqlVentas = 'SELECT MONTH(fecha) AS mes, COALESCE(SUM(total), 0) AS ventas
                      FROM pedidos
                      WHERE YEAR(fecha) = ?
                      GROUP BY MONTH(fecha)
                      ORDER BY mes ASC';
        $stmtVentas = $conn->prepare($sqlVentas);
        $stmtVentas->bind_param('i', $anioActual);
    }

    $stmtVentas->execute();
    $resultVentas = $stmtVentas->get_result();
    $ventasPorMes = array_fill(1, 12, 0.0);
    while ($row = $resultVentas->fetch_assoc()) {
        $mes = (int) $row['mes'];
        if ($mes >= 1 && $mes <= 12) {
            $ventasPorMes[$mes] = (float) $row['ventas'];
        }
    }
    $stmtVentas->close();

    $ventasLabels = [];
    $ventasData = [];
    for ($m = 1; $m <= 12; $m++) {
        $ventasLabels[] = $mesesEtiquetas[$m];
        $ventasData[] = round($ventasPorMes[$m], 2);
    }

    if ($esVendedor) {
        $sqlTiempo = 'SELECT MONTH(inicio) AS mes,
                             COALESCE(SUM(segundos_acumulados), 0) AS segundos_tiempo
                      FROM ordenes_en_tiempo_real
                      WHERE YEAR(inicio) = ? AND id_vendedor = ? AND estado = "finalizada"
                      GROUP BY MONTH(inicio)
                      ORDER BY mes ASC';
        $stmtTiempo = $conn->prepare($sqlTiempo);
        $stmtTiempo->bind_param('ii', $anioActual, $idVendedor);

        $sqlGananciasMes = 'SELECT MONTH(fecha) AS mes,
                                   COALESCE(SUM(total), 0) AS ganancias
                            FROM pedidos
                            WHERE YEAR(fecha) = ? AND id_vendedor = ?
                            GROUP BY MONTH(fecha)
                            ORDER BY mes ASC';
        $stmtGananciasMes = $conn->prepare($sqlGananciasMes);
        $stmtGananciasMes->bind_param('ii', $anioActual, $idVendedor);
    } else {
        $sqlTiempo = 'SELECT MONTH(inicio) AS mes,
                             COALESCE(SUM(segundos_acumulados), 0) AS segundos_tiempo
                      FROM ordenes_en_tiempo_real
                      WHERE YEAR(inicio) = ? AND estado = "finalizada"
                      GROUP BY MONTH(inicio)
                      ORDER BY mes ASC';
        $stmtTiempo = $conn->prepare($sqlTiempo);
        $stmtTiempo->bind_param('i', $anioActual);

        $sqlGananciasMes = 'SELECT MONTH(fecha) AS mes,
                                   COALESCE(SUM(total), 0) AS ganancias
                            FROM pedidos
                            WHERE YEAR(fecha) = ?
                            GROUP BY MONTH(fecha)
                            ORDER BY mes ASC';
        $stmtGananciasMes = $conn->prepare($sqlGananciasMes);
        $stmtGananciasMes->bind_param('i', $anioActual);
    }

    $stmtTiempo->execute();
    $resultTiempo = $stmtTiempo->get_result();
    $tiempoPorMes = array_fill(1, 12, 0);
    while ($row = $resultTiempo->fetch_assoc()) {
        $mes = (int) $row['mes'];
        if ($mes >= 1 && $mes <= 12) {
            $tiempoPorMes[$mes] = (int) $row['segundos_tiempo'];
        }
    }
    $stmtTiempo->close();

    $stmtGananciasMes->execute();
    $resultGananciasMes = $stmtGananciasMes->get_result();
    $gananciasPorMes = array_fill(1, 12, 0.0);
    while ($row = $resultGananciasMes->fetch_assoc()) {
        $mes = (int) $row['mes'];
        if ($mes >= 1 && $mes <= 12) {
            $gananciasPorMes[$mes] = (float) $row['ganancias'];
        }
    }
    $stmtGananciasMes->close();

    $rentabilidadLabels = [];
    $tiempoHoras = [];
    $gananciasLinea = [];
    $puntosDispersion = [];

    for ($m = 1; $m <= 12; $m++) {
        $rentabilidadLabels[] = $mesesEtiquetas[$m];
        $horas = round($tiempoPorMes[$m] / 3600, 2);
        $ganancia = round($gananciasPorMes[$m], 2);
        $tiempoHoras[] = $horas;
        $gananciasLinea[] = $ganancia;
        if ($tiempoPorMes[$m] > 0 || $ganancia > 0) {
            $puntosDispersion[] = ['x' => $horas, 'y' => $ganancia];
        }
    }

    echo json_encode([
        'success' => true,
        'scope' => $esVendedor ? 'personal' : 'global',
        'anio' => $anioActual,
        'charts' => [
            'canal' => [
                'labels' => $canalLabels,
                'data' => $canalData,
            ],
            'ventasMensuales' => [
                'labels' => $ventasLabels,
                'data' => $ventasData,
            ],
            'rentabilidad' => [
                'labels' => $rentabilidadLabels,
                'tiempoHoras' => $tiempoHoras,
                'ganancias' => $gananciasLinea,
                'dispersion' => $puntosDispersion,
            ],
        ],
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudieron obtener los datos de reportes.']);
}
