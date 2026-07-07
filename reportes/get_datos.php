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

$desde = trim((string) ($_GET['desde'] ?? date('Y-01-01')));
$hasta = trim((string) ($_GET['hasta'] ?? date('Y-m-d')));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Formato de fecha invalido.']);
    exit;
}

if ($desde > $hasta) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'La fecha desde no puede ser mayor que hasta.']);
    exit;
}

$mesesEtiquetas = [
    1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
    5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
    9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
];

try {
    if ($esVendedor) {
        $sqlCanal = 'SELECT canal, COUNT(*) AS total
                     FROM pedidos
                     WHERE id_vendedor = ? AND DATE(fecha) BETWEEN ? AND ?
                     GROUP BY canal';
        $stmtCanal = $conn->prepare($sqlCanal);
        $stmtCanal->bind_param('iss', $idVendedor, $desde, $hasta);
    } else {
        $sqlCanal = 'SELECT canal, COUNT(*) AS total
                     FROM pedidos
                     WHERE DATE(fecha) BETWEEN ? AND ?
                     GROUP BY canal';
        $stmtCanal = $conn->prepare($sqlCanal);
        $stmtCanal->bind_param('ss', $desde, $hasta);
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
        $sqlVentas = 'SELECT YEAR(fecha) AS anio, MONTH(fecha) AS mes, COALESCE(SUM(total), 0) AS ventas
                      FROM pedidos
                      WHERE id_vendedor = ? AND DATE(fecha) BETWEEN ? AND ?
                      GROUP BY YEAR(fecha), MONTH(fecha)
                      ORDER BY anio ASC, mes ASC';
        $stmtVentas = $conn->prepare($sqlVentas);
        $stmtVentas->bind_param('iss', $idVendedor, $desde, $hasta);
    } else {
        $sqlVentas = 'SELECT YEAR(fecha) AS anio, MONTH(fecha) AS mes, COALESCE(SUM(total), 0) AS ventas
                      FROM pedidos
                      WHERE DATE(fecha) BETWEEN ? AND ?
                      GROUP BY YEAR(fecha), MONTH(fecha)
                      ORDER BY anio ASC, mes ASC';
        $stmtVentas = $conn->prepare($sqlVentas);
        $stmtVentas->bind_param('ss', $desde, $hasta);
    }

    $stmtVentas->execute();
    $resultVentas = $stmtVentas->get_result();
    $ventasLabels = [];
    $ventasData = [];
    while ($row = $resultVentas->fetch_assoc()) {
        $anio = (int) $row['anio'];
        $mes = (int) $row['mes'];
        $ventasLabels[] = $mesesEtiquetas[$mes] . ' ' . $anio;
        $ventasData[] = round((float) $row['ventas'], 2);
    }
    $stmtVentas->close();

    if ($esVendedor) {
        $sqlTiempo = 'SELECT YEAR(inicio) AS anio, MONTH(inicio) AS mes,
                             COALESCE(SUM(segundos_acumulados), 0) AS segundos_tiempo
                      FROM ordenes_en_tiempo_real
                      WHERE id_vendedor = ? AND estado = "finalizada"
                        AND DATE(inicio) BETWEEN ? AND ?
                      GROUP BY YEAR(inicio), MONTH(inicio)
                      ORDER BY anio ASC, mes ASC';
        $stmtTiempo = $conn->prepare($sqlTiempo);
        $stmtTiempo->bind_param('iss', $idVendedor, $desde, $hasta);

        $sqlGananciasMes = 'SELECT YEAR(fecha) AS anio, MONTH(fecha) AS mes,
                                   COALESCE(SUM(total), 0) AS ganancias
                            FROM pedidos
                            WHERE id_vendedor = ? AND DATE(fecha) BETWEEN ? AND ?
                            GROUP BY YEAR(fecha), MONTH(fecha)
                            ORDER BY anio ASC, mes ASC';
        $stmtGananciasMes = $conn->prepare($sqlGananciasMes);
        $stmtGananciasMes->bind_param('iss', $idVendedor, $desde, $hasta);
    } else {
        $sqlTiempo = 'SELECT YEAR(inicio) AS anio, MONTH(inicio) AS mes,
                             COALESCE(SUM(segundos_acumulados), 0) AS segundos_tiempo
                      FROM ordenes_en_tiempo_real
                      WHERE estado = "finalizada" AND DATE(inicio) BETWEEN ? AND ?
                      GROUP BY YEAR(inicio), MONTH(inicio)
                      ORDER BY anio ASC, mes ASC';
        $stmtTiempo = $conn->prepare($sqlTiempo);
        $stmtTiempo->bind_param('ss', $desde, $hasta);

        $sqlGananciasMes = 'SELECT YEAR(fecha) AS anio, MONTH(fecha) AS mes,
                                   COALESCE(SUM(total), 0) AS ganancias
                            FROM pedidos
                            WHERE DATE(fecha) BETWEEN ? AND ?
                            GROUP BY YEAR(fecha), MONTH(fecha)
                            ORDER BY anio ASC, mes ASC';
        $stmtGananciasMes = $conn->prepare($sqlGananciasMes);
        $stmtGananciasMes->bind_param('ss', $desde, $hasta);
    }

    $stmtTiempo->execute();
    $resultTiempo = $stmtTiempo->get_result();
    $tiempoPorClave = [];
    while ($row = $resultTiempo->fetch_assoc()) {
        $clave = (int) $row['anio'] . '-' . (int) $row['mes'];
        $tiempoPorClave[$clave] = (int) $row['segundos_tiempo'];
    }
    $stmtTiempo->close();

    $stmtGananciasMes->execute();
    $resultGananciasMes = $stmtGananciasMes->get_result();
    $gananciasPorClave = [];
    while ($row = $resultGananciasMes->fetch_assoc()) {
        $clave = (int) $row['anio'] . '-' . (int) $row['mes'];
        $gananciasPorClave[$clave] = (float) $row['ganancias'];
    }
    $stmtGananciasMes->close();

    $clavesUnificadas = array_unique(array_merge(array_keys($tiempoPorClave), array_keys($gananciasPorClave)));
    sort($clavesUnificadas, SORT_STRING);

    $rentabilidadLabels = [];
    $tiempoHoras = [];
    $gananciasLinea = [];
    $puntosDispersion = [];

    foreach ($clavesUnificadas as $clave) {
        [$anioStr, $mesStr] = explode('-', (string) $clave);
        $mes = (int) $mesStr;
        $anio = (int) $anioStr;
        $segundos = $tiempoPorClave[$clave] ?? 0;
        $ganancia = round($gananciasPorClave[$clave] ?? 0.0, 2);
        $horas = round($segundos / 3600, 2);

        $rentabilidadLabels[] = ($mesesEtiquetas[$mes] ?? (string) $mes) . ' ' . $anio;
        $tiempoHoras[] = $horas;
        $gananciasLinea[] = $ganancia;

        if ($segundos > 0 || $ganancia > 0) {
            $puntosDispersion[] = ['x' => $horas, 'y' => $ganancia];
        }
    }

    echo json_encode([
        'success' => true,
        'scope' => $esVendedor ? 'personal' : 'global',
        'periodo' => ['desde' => $desde, 'hasta' => $hasta],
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
