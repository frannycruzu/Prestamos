<?php
/**
 * Renovaciones: préstamos activos que se pueden renovar, liquidación de cada uno
 * e historial de renovaciones hechas.
 */
require_once __DIR__ . '/../config/auth.php';
requerirSesionAjax();
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../funciones.php';

header('Content-Type: application/json; charset=utf-8');

function responderRenovacion(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $con = new DB();
    $accion = (string) ($_GET['accion'] ?? $_POST['accion'] ?? '');
    $hoy = date('Y-m-d');

    switch ($accion) {
        // Préstamos activos con su avance, atraso y saldo para renovar
        case 'elegibles':
            actualizarMorasVencidas($con, null, $hoy);
            $filas = $con->execute("
                SELECT p.id_prestamos, p.numero_prestamo, p.monto, p.capital_pendiente, p.tasa, p.plazos,
                       p.fecha_apertura, p.clientes_id,
                       CONCAT(c.nombres_cliente, ' ', c.apellidos_clientes) AS cliente,
                       c.numero_documento, tp.nombre_tipo AS tipo_prestamo,
                       COALESCE(q.total_cuotas, 0) AS total_cuotas,
                       COALESCE(q.cuotas_pagadas, 0) AS cuotas_pagadas,
                       COALESCE(q.cuotas_vencidas, 0) AS cuotas_vencidas,
                       q.proximo_pago,
                       COALESCE(q.saldo_renovar, 0) AS saldo_renovar
                FROM prestamos p
                INNER JOIN clientes c ON c.id_cliente = p.clientes_id
                LEFT JOIN tipos_prestamos tp ON tp.id_tipos_prestamos = p.tipos_prestamos_id
                LEFT JOIN (
                    SELECT pc.prestamos_id,
                           COUNT(*) AS total_cuotas,
                           SUM(CASE WHEN pc.balance <= 0 THEN 1 ELSE 0 END) AS cuotas_pagadas,
                           SUM(CASE WHEN pc.balance > 0 AND pc.fecha_pago < ? THEN 1 ELSE 0 END) AS cuotas_vencidas,
                           MIN(CASE WHEN pc.balance > 0 THEN pc.fecha_pago END) AS proximo_pago,
                           ROUND(SUM(CASE WHEN pc.balance > 0 THEN
                                 GREATEST(pc.capital - pc.capital_pagado, 0)
                               + GREATEST(pc.gasto_cierre - pc.gasto_cierre_pagado, 0)
                               + GREATEST(pc.mora_acumulada - pc.mora_pagada, 0)
                               + CASE WHEN pc.fecha_pago <= ? THEN
                                     GREATEST(pc.interes - pc.interes_pagado, 0) + GREATEST(pc.seguro - pc.seguro_pagado, 0)
                                 ELSE 0 END
                             ELSE 0 END), 2) AS saldo_renovar
                    FROM prestamos_cuotas pc
                    GROUP BY pc.prestamos_id
                ) q ON q.prestamos_id = p.id_prestamos
                WHERE p.estado = 1
                ORDER BY cliente
            ", 'ss', [$hoy, $hoy]);
            responderRenovacion(['estatus' => 1, 'data' => $filas]);

        // Préstamos renovados y el préstamo nuevo que los sustituyó
        case 'historial':
            $tieneEnlace = $con->execute("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos' AND COLUMN_NAME = 'prestamo_renovado_id'");
            if (!$tieneEnlace) {
                responderRenovacion(['estatus' => 1, 'data' => []]);
            }
            $filas = $con->execute("
                SELECT n.id_prestamos AS id_nuevo, n.numero_prestamo AS numero_nuevo, n.monto AS monto_nuevo,
                       n.fecha_apertura, n.monto_renovado, n.desembolso, n.estado AS estado_nuevo,
                       v.id_prestamos AS id_anterior, v.numero_prestamo AS numero_anterior, v.monto AS monto_anterior,
                       CONCAT(c.nombres_cliente, ' ', c.apellidos_clientes) AS cliente, c.numero_documento,
                       u.nombre_completo AS usuario
                FROM prestamos n
                INNER JOIN prestamos v ON v.id_prestamos = n.prestamo_renovado_id
                INNER JOIN clientes c ON c.id_cliente = n.clientes_id
                LEFT JOIN usuarios u ON u.id_usuario = n.usuario_creacion_id
                ORDER BY n.fecha_apertura DESC, n.id_prestamos DESC
            ");
            responderRenovacion(['estatus' => 1, 'data' => $filas]);

        // Liquidación detallada + datos para llenar el formulario de renovación
        case 'liquidacion':
            $id = (int) ($_GET['id'] ?? 0);
            $fecha = (string) ($_GET['fecha'] ?? $hoy);
            $d = DateTime::createFromFormat('!Y-m-d', $fecha);
            if (!$d || $d->format('Y-m-d') !== $fecha) {
                $fecha = $hoy;
            }
            $liq = liquidacionPrestamo($con, $id, $fecha);
            if (!$liq) {
                responderRenovacion(['estatus' => 0, 'mensaje' => 'El préstamo no existe o ya no está activo.']);
            }
            $p = $liq['prestamo'];
            $cliente = $con->execute("
                SELECT c.id_cliente, c.numero_documento, c.nombres_cliente, c.apellidos_clientes, c.limite_credito,
                       (SELECT t.numero FROM clientes_telefonos t WHERE t.clientes_id = c.id_cliente ORDER BY t.principal DESC LIMIT 1) AS numero,
                       (SELECT COUNT(*) FROM prestamos x WHERE x.clientes_id = c.id_cliente AND x.estado = 1) AS prestamos_activos,
                       (SELECT COALESCE(SUM(x.capital_pendiente), 0) FROM prestamos x WHERE x.clientes_id = c.id_cliente AND x.estado = 1) AS capital_adeudado
                FROM clientes c WHERE c.id_cliente = ?
            ", 'i', [(int) $p['clientes_id']]);
            if (!$cliente) {
                responderRenovacion(['estatus' => 0, 'mensaje' => 'No se encontró el cliente del préstamo.']);
            }
            $cliente = $cliente[0];
            // Para la renovación, el capital del préstamo que se salda vuelve a estar disponible
            $cliente['limite_disponible'] = $cliente['limite_credito'] === null ? null
                : round((float) $cliente['limite_credito'] - (float) $cliente['capital_adeudado'] + (float) $p['capital_pendiente'], 2);

            unset($liq['prestamo']);
            responderRenovacion([
                'estatus'     => 1,
                'liquidacion' => $liq,
                'cliente'     => $cliente,
                'prestamo'    => [
                    'id_prestamos'           => (int) $p['id_prestamos'],
                    'numero_prestamo'        => $p['numero_prestamo'] ?? $p['id_prestamos'],
                    'monto'                  => $p['monto'],
                    'capital_pendiente'      => $p['capital_pendiente'],
                    'fecha_apertura'         => $p['fecha_apertura'],
                    'tipos_prestamos_id'     => $p['tipos_prestamos_id'],
                    'tipos_amortizacion_id'  => $p['tipos_amortizacion_id'],
                    'tipos_cuotas_id'        => $p['tipos_cuotas_id'],
                    'tasa'                   => $p['tasa'],
                    'plazos'                 => $p['plazos'],
                    'gasto_cierre'           => $p['gasto_cierre'],
                    'gasto_cierre_financiado' => $p['gasto_cierre_financiado'],
                    'seguro'                 => $p['seguro'],
                    'valor_seguro'           => $p['valor_seguro'],
                    'mora'                   => $p['mora'],
                    'valor_mora'             => $p['valor_mora'],
                    'incluye_sabado'         => $p['incluye_sabado'],
                    'incluye_domingo'        => $p['incluye_domingo'],
                ],
            ]);

        default:
            responderRenovacion(['estatus' => 0, 'mensaje' => 'Acción no válida.'], 400);
    }
} catch (Throwable $e) {
    error_log('Renovaciones.php: ' . $e->getMessage());
    responderRenovacion(['estatus' => 0, 'mensaje' => 'Ocurrió un error al consultar las renovaciones.'], 500);
}
