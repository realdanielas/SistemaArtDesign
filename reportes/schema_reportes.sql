-- Vistas de agregacion mensual para el modulo de reportes
-- Ejecutar en phpMyAdmin sobre la base de datos sistema_art_design
-- Reduce GROUP BY repetidos en consultas de estadisticas

USE sistema_art_design;

-- Ventas y conteo de pedidos agrupados por anio, mes y vendedor
CREATE OR REPLACE VIEW vw_pedidos_ventas_mensual AS
SELECT
    YEAR(fecha) AS anio,
    MONTH(fecha) AS mes,
    id_vendedor,
    COALESCE(SUM(total), 0) AS ventas,
    COUNT(*) AS total_pedidos
FROM pedidos
GROUP BY YEAR(fecha), MONTH(fecha), id_vendedor;

-- Segundos de diseno acumulados por ordenes finalizadas
CREATE OR REPLACE VIEW vw_ordenes_tiempo_mensual AS
SELECT
    YEAR(inicio) AS anio,
    MONTH(inicio) AS mes,
    id_vendedor,
    COALESCE(SUM(segundos_acumulados), 0) AS segundos_tiempo,
    COUNT(*) AS total_ordenes
FROM ordenes_en_tiempo_real
WHERE estado = 'finalizada'
GROUP BY YEAR(inicio), MONTH(inicio), id_vendedor;

-- Pedidos agrupados por canal (base para grafico de dona)
CREATE OR REPLACE VIEW vw_pedidos_por_canal AS
SELECT
    id_vendedor,
    canal,
    COUNT(*) AS total_pedidos
FROM pedidos
GROUP BY id_vendedor, canal;

-- Consolidado mensual: tiempo de diseno vs ganancias (grafico de rentabilidad)
CREATE OR REPLACE VIEW vw_reportes_rentabilidad_mensual AS
SELECT
    COALESCE(v.anio, t.anio) AS anio,
    COALESCE(v.mes, t.mes) AS mes,
    COALESCE(v.id_vendedor, t.id_vendedor) AS id_vendedor,
    COALESCE(v.ventas, 0) AS ganancias,
    COALESCE(t.segundos_tiempo, 0) AS segundos_tiempo
FROM vw_pedidos_ventas_mensual v
LEFT JOIN vw_ordenes_tiempo_mensual t
    ON v.anio = t.anio
    AND v.mes = t.mes
    AND v.id_vendedor = t.id_vendedor
UNION
SELECT
    t.anio,
    t.mes,
    t.id_vendedor,
    0 AS ganancias,
    t.segundos_tiempo
FROM vw_ordenes_tiempo_mensual t
LEFT JOIN vw_pedidos_ventas_mensual v
    ON v.anio = t.anio
    AND v.mes = t.mes
    AND v.id_vendedor = t.id_vendedor
WHERE v.anio IS NULL;
