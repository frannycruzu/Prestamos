<?php

require_once __DIR__ . '/../config/auth.php';
requerirSesionAjax();
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../funciones.php';

if (isset($_POST['cargarResumenGeneral'])) {


    $con = new DB();
    actualizarMorasVencidas($con);
    $es_admin = (($_SESSION['rol'] ?? 'Cajero') === 'Administrador');

    // 1. KPIs Principales
    $kpi_cartera = $con->select("
        SELECT COUNT(*) AS total_activos, COALESCE(SUM(capital_pendiente), 0) AS cartera_activa
        FROM prestamos WHERE estado = 1
    ")[0];

    $kpi_hoy = $con->select("
        SELECT COUNT(*) AS recibos_hoy, COALESCE(SUM(monto_recibo), 0) AS recaudado_hoy
        FROM recibos WHERE fecha = CURDATE() AND estado = 1
    ")[0];

    $kpi_proyectado = $con->select("
        SELECT COUNT(*) AS cuotas_hoy, COALESCE(SUM(pc.balance), 0) AS proyectado_hoy
        FROM prestamos_cuotas pc
        INNER JOIN prestamos p ON pc.prestamos_id = p.id_prestamos
        WHERE p.estado = 1 AND pc.balance > 0 AND pc.fecha_pago = CURDATE()
    ")[0];

    $kpi_mora = $con->select("
        SELECT COUNT(*) AS cuotas_vencidas, COALESCE(SUM(pc.balance), 0) AS monto_vencido
        FROM prestamos_cuotas pc
        INNER JOIN prestamos p ON pc.prestamos_id = p.id_prestamos
        WHERE p.estado = 1 AND pc.balance > 0 AND (pc.estado = 'Vencida' OR pc.fecha_pago < CURDATE())
    ")[0];

    // 2. Tablas Operativas (Para ambos roles)
    $vencidas = $con->select("
        SELECT p.id_prestamos, p.numero_prestamo, pc.numero_cuota, pc.balance,
               DATEDIFF(CURDATE(), pc.fecha_pago) AS dias_atraso,
               CONCAT(c.nombres_cliente, ' ', c.apellidos_clientes) AS cliente,
               t.numero AS telefono
        FROM prestamos_cuotas pc
        INNER JOIN prestamos p ON pc.prestamos_id = p.id_prestamos
        INNER JOIN clientes c ON p.clientes_id = c.id_cliente
        LEFT JOIN clientes_telefonos t ON c.id_cliente = t.clientes_id AND t.principal = 1
        WHERE p.estado = 1 AND pc.balance > 0 AND (pc.estado = 'Vencida' OR pc.fecha_pago < CURDATE())
        ORDER BY dias_atraso DESC
        LIMIT 8
    ") ?? [];

    $proximos = $con->select("
        SELECT p.id_prestamos, p.numero_prestamo, pc.fecha_pago, pc.balance,
               CONCAT(c.nombres_cliente, ' ', c.apellidos_clientes) AS cliente
        FROM prestamos_cuotas pc
        INNER JOIN prestamos p ON pc.prestamos_id = p.id_prestamos
        INNER JOIN clientes c ON p.clientes_id = c.id_cliente
        WHERE p.estado = 1 AND pc.balance > 0
          AND pc.fecha_pago BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
        ORDER BY pc.fecha_pago ASC
        LIMIT 8
    ") ?? [];

    $respuesta = [
        'status'   => 'ok',
        'kpis'     => [
            'cartera_activa'    => (float)$kpi_cartera['cartera_activa'],
            'total_activos'     => (int)$kpi_cartera['total_activos'],
            'recaudado_hoy'     => (float)$kpi_hoy['recaudado_hoy'],
            'recibos_hoy'       => (int)$kpi_hoy['recibos_hoy'],
            'proyectado_hoy'    => (float)$kpi_proyectado['proyectado_hoy'],
            'cuotas_hoy'        => (int)$kpi_proyectado['cuotas_hoy'],
            'monto_vencido'     => (float)$kpi_mora['monto_vencido'],
            'cuotas_vencidas'   => (int)$kpi_mora['cuotas_vencidas']
        ],
        'vencidas' => $vencidas,
        'proximos' => $proximos
    ];

    // 3. Datos exclusivos del Administrador (Gráficos y Bitácora)
    if ($es_admin) {
        $estados_cuotas = $con->select("
            SELECT 
                SUM(CASE WHEN pc.estado IN ('Pagada', 'Saldada') THEN 1 ELSE 0 END) AS pagadas,
                SUM(CASE WHEN pc.balance > 0 AND (pc.estado = 'Vencida' OR pc.fecha_pago < CURDATE()) THEN 1 ELSE 0 END) AS vencidas,
                SUM(CASE WHEN pc.balance > 0 AND pc.estado = 'Pendiente' AND pc.fecha_pago >= CURDATE() THEN 1 ELSE 0 END) AS al_dia
            FROM prestamos_cuotas pc
            INNER JOIN prestamos p ON pc.prestamos_id = p.id_prestamos
            WHERE p.estado = 1
        ")[0];

        $flujo_mensual = $con->select("
            SELECT mes, SUM(desembolsos) AS total_desembolso, SUM(cobros) AS total_cobro
            FROM (
                SELECT DATE_FORMAT(fecha_apertura, '%Y-%m') AS mes, desembolso AS desembolsos, 0 AS cobros
                FROM prestamos WHERE fecha_apertura >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                UNION ALL
                SELECT DATE_FORMAT(fecha, '%Y-%m') AS mes, 0 AS desembolsos, monto_recibo AS cobros
                FROM recibos WHERE estado = 1 AND fecha >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            ) t
            GROUP BY mes
            ORDER BY mes ASC
        ") ?? [];

        $ultimos_recibos = $con->select("
            SELECT r.numero_recibo, r.fecha, r.tipo_pago, r.monto_recibo,
                   p.numero_prestamo, fp.descripcion AS forma_pago,
                   CONCAT(c.nombres_cliente, ' ', c.apellidos_clientes) AS cliente,
                   u.nombre_completo AS cajero
            FROM recibos r
            INNER JOIN prestamos p ON r.prestamos_id = p.id_prestamos
            INNER JOIN clientes c ON p.clientes_id = c.id_cliente
            INNER JOIN formas_pago fp ON r.formas_pago_id = fp.id_forma_pago
            INNER JOIN usuarios u ON r.usuario_creacion_id = u.id_usuario
            WHERE r.estado = 1
            ORDER BY r.id_recibo DESC
            LIMIT 6
        ") ?? [];

        $respuesta['admin'] = [
            'estados_cuotas'  => $estados_cuotas,
            'flujo_mensual'   => $flujo_mensual,
            'ultimos_recibos' => $ultimos_recibos
        ];
    }

    echo json_encode($respuesta);
    exit;
}
