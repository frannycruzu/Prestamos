<?php
require_once __DIR__ . '/../config/auth.php';
requerirSesionAjax();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../funciones.php';


$con = new DB();
$usuario_id = (int)($_SESSION['id_usuario'] ?? 0);

// 1. BUSCAR PRÉSTAMOS ACTIVOS
if (isset($_POST['buscarPrestamosActivos'])) {
    $qRaw = trim($_POST['q'] ?? '');
    $q = '%' . $qRaw . '%';
    $limite = ($qRaw === '') ? "" : "LIMIT 25";

    $lista = $con->select("
        SELECT p.id_prestamos, p.numero_prestamo, p.monto, p.capital_pendiente, p.fecha_apertura,
               c.numero_documento, CONCAT(c.nombres_cliente, ' ', c.apellidos_clientes) AS cliente,
               c.correo,
               (SELECT COUNT(*) FROM prestamos_cuotas pc 
                WHERE pc.prestamos_id = p.id_prestamos AND pc.balance > 0 
                AND (pc.estado = 'Vencida' OR pc.fecha_pago < CURDATE())) AS cuotas_vencidas
        FROM prestamos p
        INNER JOIN clientes c ON p.clientes_id = c.id_cliente
        WHERE p.estado = 1
          AND (p.numero_prestamo LIKE ? OR c.numero_documento LIKE ? OR CONCAT(c.nombres_cliente, ' ', c.apellidos_clientes) LIKE ?)
        ORDER BY p.id_prestamos DESC
        $limite
    ", "sss", [$q, $q, $q]) ?? [];

    echo json_encode(['status' => 'ok', 'data' => $lista]);
    exit;
}

// 2. OBTENER DETALLE DE PRÉSTAMO, ACTUALIZAR MORA AL DÍA Y TRAER CUOTAS
if (isset($_POST['obtenerPrestamoCobro'])) {
    $id_prestamo = (int)$_POST['id_prestamo'];
    $fecha_corte = $_POST['fecha'] ?? date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$fecha_corte)) {
        $fecha_corte = date('Y-m-d');
    }

    // Actualizar moras vencidas justo antes de consultar el préstamo
    actualizarMorasVencidas($con, $id_prestamo, $fecha_corte);

    $prestamo = $con->select("
        SELECT p.*, c.numero_documento, c.correo,
               CONCAT(c.nombres_cliente, ' ', c.apellidos_clientes) AS cliente,
               tc.descripcion AS frecuencia, tc.dias AS dias_periodo,
               ta.nombre_amortizacion AS tipo_amortizacion
        FROM prestamos p
        INNER JOIN clientes c ON p.clientes_id = c.id_cliente
        INNER JOIN tipos_cuotas tc ON p.tipos_cuotas_id = tc.id_tipo_cuota
        INNER JOIN tipos_amortizacion ta ON p.tipos_amortizacion_id = ta.id_tipo_amortizacion
        WHERE p.id_prestamos = ? AND p.estado = 1
    ", "i", [$id_prestamo]);

    if (empty($prestamo)) {
        echo json_encode(['status' => 'error', 'message' => 'El préstamo no existe o no está activo.']);
        exit;
    }

    $cuotas = $con->select("
        SELECT * FROM prestamos_cuotas
        WHERE prestamos_id = ?
        ORDER BY numero_cuota ASC
    ", "i", [$id_prestamo]) ?? [];

    $historial = $con->select("
        SELECT r.*, fp.descripcion AS forma_pago, u.nombre_completo AS cajero
        FROM recibos r
        INNER JOIN formas_pago fp ON r.formas_pago_id = fp.id_forma_pago
        INNER JOIN usuarios u ON r.usuario_creacion_id = u.id_usuario
        WHERE r.prestamos_id = ? AND r.estado = 1
        ORDER BY r.id_recibo DESC
    ", "i", [$id_prestamo]) ?? [];

    echo json_encode([
        'status'    => 'ok',
        'prestamo'  => $prestamo[0],
        'cuotas'    => $cuotas,
        'historial' => $historial
    ]);
    exit;
}

// 3. PROCESAR COBRO EN TRANSACCIÓN ATÓMICA
if (isset($_POST['procesarCobro'])) {
    $prestamo_id     = (int)$_POST['prestamos_id'];
    $tipos_pagos_id  = (int)($_POST['tipos_pagos_id'] ?? 1); // 1=Pago Normal, 2=Abono a Capital, 3=Gestión de Mora
    $monto_recibido  = round((float)$_POST['monto_recibo'], 2);
    $formas_pago_id  = (int)$_POST['formas_pago_id'];
    $fecha_recibo    = $_POST['fecha'] ?? date('Y-m-d');
    $formato_impreso = ($_POST['formato_impreso'] ?? '') === 'A4' ? 'A4' : 'POS 80mm';

    $fechaObj = DateTime::createFromFormat('!Y-m-d', (string)$fecha_recibo);
    if (!$fechaObj || $fechaObj->format('Y-m-d') !== $fecha_recibo) {
        echo json_encode(['status' => 'error', 'message' => 'La fecha del recibo no es válida.']);
        exit;
    }
    if ($formas_pago_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Seleccione una forma de pago.']);
        exit;
    }

    $mapaTipos = [
        1 => 'Pago Normal',
        2 => 'Abono a Capital',
        3 => 'Gestión de Mora',
        4 => 'Saldado Total'
    ];
    $tipo_pago_texto = $mapaTipos[$tipos_pagos_id] ?? 'Pago Normal';

    if ($prestamo_id <= 0 || $monto_recibido <= 0 || !isset($mapaTipos[$tipos_pagos_id]) || $tipos_pagos_id === 4) {
        echo json_encode(['status' => 'error', 'message' => 'Datos de cobro inválidos.']);
        exit;
    }

    // Asegurar moras calculadas a la fecha del recibo antes de iniciar la transacción
    actualizarMorasVencidas($con, $prestamo_id, $fecha_recibo);

    $con->beginTransaction();

    try {
        $resPrestamo = $con->select("
            SELECT p.*, tc.dias AS dias_periodo, ta.nombre_amortizacion
            FROM prestamos p
            INNER JOIN tipos_cuotas tc ON p.tipos_cuotas_id = tc.id_tipo_cuota
            INNER JOIN tipos_amortizacion ta ON p.tipos_amortizacion_id = ta.id_tipo_amortizacion
            WHERE p.id_prestamos = ? AND p.estado = 1
        ", "i", [$prestamo_id]);

        if (empty($resPrestamo)) {
            throw new Exception("El préstamo no está disponible o ya fue cerrado.");
        }
        $prestamo = $resPrestamo[0];

        $cuotasPendientes = $con->select("
            SELECT * FROM prestamos_cuotas
            WHERE prestamos_id = ? AND balance > 0 AND estado IN ('Pendiente', 'Parcial', 'Vencida')
            ORDER BY numero_cuota ASC
        ", "i", [$prestamo_id]) ?? [];

        if (empty($cuotasPendientes)) {
            throw new Exception("Este préstamo no tiene cuotas pendientes.");
        }

        $total_seguro       = 0.00;
        $total_gasto_cierre = 0.00;
        $total_mora         = 0.00;
        $total_interes      = 0.00;
        $total_capital      = 0.00;
        $detalles_recibo    = [];
        $remanente          = $monto_recibido;

        // OPCIÓN 1: PAGO NORMAL (Seguro -> Gasto Cierre -> Mora -> Interés -> Capital)
        if ($tipos_pagos_id === 1) {
            foreach ($cuotasPendientes as $c) {
                if ($remanente <= 0) break;

                $pend_seguro  = round((float)$c['seguro'] - (float)$c['seguro_pagado'], 2);
                $pend_gc      = round((float)$c['gasto_cierre'] - (float)$c['gasto_cierre_pagado'], 2);
                $pend_mora    = round((float)$c['mora_acumulada'] - (float)$c['mora_pagada'], 2);
                $pend_interes = round((float)$c['interes'] - (float)$c['interes_pagado'], 2);
                $pend_capital = round((float)$c['capital'] - (float)$c['capital_pagado'], 2);

                // 1. Seguro
                $ap_seguro = min($remanente, max(0, $pend_seguro));
                $remanente = round($remanente - $ap_seguro, 2);

                // 2. Gasto de cierre financiado
                $ap_gc     = min($remanente, max(0, $pend_gc));
                $remanente = round($remanente - $ap_gc, 2);

                // 3. Mora
                $ap_mora   = min($remanente, max(0, $pend_mora));
                $remanente = round($remanente - $ap_mora, 2);

                // 4. Interés
                $ap_interes = min($remanente, max(0, $pend_interes));
                $remanente  = round($remanente - $ap_interes, 2);

                // 5. Capital
                $ap_capital = min($remanente, max(0, $pend_capital));
                $remanente  = round($remanente - $ap_capital, 2);

                $aplicado_cuota = round($ap_seguro + $ap_gc + $ap_mora + $ap_interes + $ap_capital, 2);
                if ($aplicado_cuota <= 0) continue;

                $nuevo_seguro_pag  = round((float)$c['seguro_pagado'] + $ap_seguro, 2);
                $nuevo_gc_pag      = round((float)$c['gasto_cierre_pagado'] + $ap_gc, 2);
                $nueva_mora_pag    = round((float)$c['mora_pagada'] + $ap_mora, 2);
                $nuevo_interes_pag = round((float)$c['interes_pagado'] + $ap_interes, 2);
                $nuevo_capital_pag = round((float)$c['capital_pagado'] + $ap_capital, 2);
                $nuevo_balance     = round((float)$c['balance'] - $aplicado_cuota, 2);
                if ($nuevo_balance < 0.01) $nuevo_balance = 0.00;

                $nuevo_estado = ($nuevo_balance == 0.00) ? 'Pagada' : 'Parcial';

                $con->update("
                    UPDATE prestamos_cuotas
                    SET seguro_pagado = ?, gasto_cierre_pagado = ?, mora_pagada = ?, interes_pagado = ?, capital_pagado = ?,
                        balance = ?, estado = ?
                    WHERE id_prestamo_cuota = ?
                ", "ddddddsi", [
                    $nuevo_seguro_pag,
                    $nuevo_gc_pag,
                    $nueva_mora_pag,
                    $nuevo_interes_pag,
                    $nuevo_capital_pag,
                    $nuevo_balance,
                    $nuevo_estado,
                    $c['id_prestamo_cuota']
                ]);

                $total_seguro       = round($total_seguro + $ap_seguro, 2);
                $total_gasto_cierre = round($total_gasto_cierre + $ap_gc, 2);
                $total_mora         = round($total_mora + $ap_mora, 2);
                $total_interes      = round($total_interes + $ap_interes, 2);
                $total_capital      = round($total_capital + $ap_capital, 2);

                $detalles_recibo[] = [
                    'prestamos_cuotas_id'   => $c['id_prestamo_cuota'],
                    'seguro_aplicado'       => $ap_seguro,
                    'gasto_cierre_aplicado' => $ap_gc,
                    'mora_aplicada'         => $ap_mora,
                    'interes_aplicado'      => $ap_interes,
                    'capital_aplicado'      => $ap_capital
                ];
            }

            if ($remanente > 0) {
                throw new Exception("El monto recibido excede el balance total pendiente de las cuotas en RD$ " . number_format($remanente, 2));
            }
        }

         // OPCIÓN 3: GESTIÓN DE MORA (Solo mora_acumulada)
        elseif ($tipos_pagos_id === 3) {
            foreach ($cuotasPendientes as $c) {
                if ($remanente <= 0) break;
                $pend_mora = round((float)$c['mora_acumulada'] - (float)$c['mora_pagada'], 2);
                if ($pend_mora <= 0) continue;

                $ap_mora   = min($remanente, $pend_mora);
                $remanente = round($remanente - $ap_mora, 2);

                $nueva_mora_pag = round((float)$c['mora_pagada'] + $ap_mora, 2);
                $nuevo_balance  = round((float)$c['balance'] - $ap_mora, 2);
                if ($nuevo_balance < 0.01) $nuevo_balance = 0.00;
                $estado_cuota   = ($nuevo_balance == 0.00) ? 'Pagada' : $c['estado'];

                $con->update(
                    "UPDATE prestamos_cuotas SET mora_pagada = ?, balance = ?, estado = ? WHERE id_prestamo_cuota = ?",
                    "ddsi",
                    [$nueva_mora_pag, $nuevo_balance, $estado_cuota, $c['id_prestamo_cuota']]
                );

                $total_mora = round($total_mora + $ap_mora, 2);
                $detalles_recibo[] = [
                    'prestamos_cuotas_id' => $c['id_prestamo_cuota'],
                    'seguro_aplicado'     => 0,
                    'gasto_cierre_aplicado' => 0,
                    'mora_aplicada'       => $ap_mora,
                    'interes_aplicado'    => 0,
                    'capital_aplicado'    => 0
                ];
            }

            if ($total_mora <= 0 || $remanente > 0) {
                throw new Exception("El monto ingresado excede la mora pendiente o el préstamo no tiene mora acumulada.");
            }
        }

        // OPCIÓN 2: ABONO A CAPITAL (Recalcula cuotas futuras no vencidas)
        elseif ($tipos_pagos_id === 2) {
            $cap_pendiente = (float)$prestamo['capital_pendiente'];
            if ($monto_recibido > $cap_pendiente) {
                throw new Exception("El abono no puede superar el capital pendiente (RD$ " . number_format($cap_pendiente, 2) . ").");
            }

            $cuotasFuturas = [];
            foreach ($cuotasPendientes as $c) {
                $pend_mora = round((float)$c['mora_acumulada'] - (float)$c['mora_pagada'], 2);
                if ($pend_mora > 0 || $c['estado'] === 'Vencida' || $c['fecha_pago'] < $fecha_recibo) {
                    throw new Exception("No se puede aplicar abono a capital mientras existan cuotas vencidas o mora pendiente.");
                }
                if ($c['estado'] === 'Parcial') {
                    throw new Exception("Complete primero la cuota #" . $c['numero_cuota'] . " con pago parcial antes de abonar a capital.");
                }
                $cuotasFuturas[] = $c;
            }

            $nuevo_capital_total = round($cap_pendiente - $monto_recibido, 2);
            $total_capital = $monto_recibido;
            $n_futuras = count($cuotasFuturas);

            if ($nuevo_capital_total <= 0) {
                // Se saldó todo el capital: las cuotas futuras quedan solo con seguro y gasto de cierre
                foreach ($cuotasFuturas as $cf) {
                    $resto = round((float)$cf['seguro'] + (float)$cf['gasto_cierre'], 2);
                    $est_c = ($resto <= 0) ? 'Pagada' : 'Pendiente';
                    $con->update(
                        "UPDATE prestamos_cuotas SET capital = 0, interes = 0, valor_cuota = ?, balance = ?, estado = ? WHERE id_prestamo_cuota = ?",
                        "ddsi",
                        [$resto, $resto, $est_c, $cf['id_prestamo_cuota']]
                    );
                }
            } elseif ($n_futuras > 0) {
                // Misma tasa por período que se usó al abrir el préstamo (aperturaPrestamo.js)
                $i = (float)$prestamo['tasa'] / 100;
                $tipoAmort = (int)$prestamo['tipos_amortizacion_id']; // 1 = Cuota fija, 2 = Capital fijo, 3 = Interés simple
                $cuota_fija_base = ($tipoAmort === 1 && $i > 0)
                    ? round($nuevo_capital_total * $i / (1 - pow(1 + $i, -$n_futuras)), 2)
                    : 0;
                $capital_fijo = round($nuevo_capital_total / $n_futuras, 2);
                $interes_simple = round($nuevo_capital_total * $i, 2);
                $saldo_corr = $nuevo_capital_total;

                foreach ($cuotasFuturas as $idx => $cf) {
                    $ultima = ($idx === $n_futuras - 1);

                    if ($tipoAmort === 1 && $i > 0) {
                        $interes_k = round($saldo_corr * $i, 2);
                        $capital_k = $ultima ? $saldo_corr : round($cuota_fija_base - $interes_k, 2);
                    } elseif ($tipoAmort === 2) {
                        $interes_k = round($saldo_corr * $i, 2);
                        $capital_k = $ultima ? $saldo_corr : $capital_fijo;
                    } else {
                        $interes_k = $interes_simple;
                        $capital_k = $ultima ? $saldo_corr : $capital_fijo;
                    }

                    $capital_k  = round(min($capital_k, $saldo_corr), 2);
                    $saldo_corr = round($saldo_corr - $capital_k, 2);
                    $val_cuota  = round($capital_k + $interes_k + (float)$cf['seguro'] + (float)$cf['gasto_cierre'], 2);

                    $con->update(
                        "UPDATE prestamos_cuotas SET capital = ?, interes = ?, valor_cuota = ?, balance = ? WHERE id_prestamo_cuota = ?",
                        "ddddi",
                        [$capital_k, $interes_k, $val_cuota, $val_cuota, $cf['id_prestamo_cuota']]
                    );
                }
            }

            if (!empty($cuotasFuturas)) {
                $detalles_recibo[] = [
                    'prestamos_cuotas_id' => $cuotasFuturas[0]['id_prestamo_cuota'],
                    'seguro_aplicado'     => 0,
                    'gasto_cierre_aplicado' => 0,
                    'mora_aplicada'       => 0,
                    'interes_aplicado'    => 0,
                    'capital_aplicado'    => $monto_recibido
                ];
            }
        }

        // 4. ACTUALIZAR PRÉSTAMO E INSERTAR RECIBO + DETALLE
        $nuevo_cap_prestamo = round((float)$prestamo['capital_pendiente'] - $total_capital, 2);
        if ($nuevo_cap_prestamo < 0.01) $nuevo_cap_prestamo = 0.00;

        $resRest = $con->select("SELECT COALESCE(SUM(balance), 0) AS bal_restante FROM prestamos_cuotas WHERE prestamos_id = ?", "i", [$prestamo_id])[0];
        $balance_posterior = round((float)$resRest['bal_restante'], 2);

        // Si ya no queda balance en ninguna cuota, el préstamo queda saldado
        // (también absorbe diferencias de centavos por redondeo en el capital).
        $estado_prestamo = ($balance_posterior <= 0.00) ? 0 : 1;
        if ($estado_prestamo === 0) {
            $nuevo_cap_prestamo = 0.00;
        }

        $con->update(
            "UPDATE prestamos SET capital_pendiente = ?, estado = ?, usuario_modificacion_id = ? WHERE id_prestamos = ?",
            "diii",
            [$nuevo_cap_prestamo, $estado_prestamo, $usuario_id, $prestamo_id]
        );

        $resNum = $con->select("SELECT COALESCE(MAX(numero_recibo), 5000) + 1 AS sig FROM recibos")[0];
        $numero_recibo = (int)$resNum['sig'];

        $con->insert("
            INSERT INTO recibos (
                numero_recibo, fecha, tipo_pago, monto_recibo,
                total_mora, total_interes, total_seguro, total_gasto_cierre, total_capital,
                balance_posterior, formato_impreso, estado,
                formas_pago_id, tipos_pagos_id, prestamos_id, usuario_creacion_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)
        ", "issdddddddsiiii", [
            $numero_recibo,
            $fecha_recibo,
            $tipo_pago_texto,
            $monto_recibido,
            $total_mora,
            $total_interes,
            $total_seguro,
            $total_gasto_cierre,
            $total_capital,
            $balance_posterior,
            $formato_impreso,
            $formas_pago_id,
            $tipos_pagos_id,
            $prestamo_id,
            $usuario_id
        ]);

        $recibo_id = (int)$con->getLastInsertId();
        if ($recibo_id <= 0) {
            throw new Exception("No se pudo registrar el recibo.");
        }

        foreach ($detalles_recibo as $det) {
            $con->insert("
                INSERT INTO recibos_detalle (
                    mora_aplicada, interes_aplicado, seguro_aplicado, gasto_cierre_aplicado, capital_aplicado,
                    recibos_id, prestamos_cuotas_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ", "dddddii", [
                $det['mora_aplicada'],
                $det['interes_aplicado'],
                $det['seguro_aplicado'],
                $det['gasto_cierre_aplicado'] ?? 0,
                $det['capital_aplicado'],
                $recibo_id,
                $det['prestamos_cuotas_id']
            ]);
        }

        $con->commit();

        echo json_encode([
            'status'            => 'ok',
            'recibo_id'         => $recibo_id,
            'numero_recibo'     => $numero_recibo,
            'estado_prestamo'   => $estado_prestamo,
            'balance_posterior' => $balance_posterior,
            'desglose'          => [
                'seguro'       => $total_seguro,
                'gasto_cierre' => $total_gasto_cierre,
                'mora'         => $total_mora,
                'interes' => $total_interes,
                'capital' => $total_capital
            ]
        ]);
    } catch (Throwable $e) {
        $con->rollback();
        error_log('procesarCobro: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
// =========================================================================
// CONSULTA GENERAL DE TODOS LOS RECIBOS
// =========================================================================
if (isset($_POST['consultarTodosRecibos'])) {
    $fechaDesde = trim($_POST['fecha_desde'] ?? '');
    $fechaHasta = trim($_POST['fecha_hasta'] ?? '');
    $estado     = $_POST['estado'] ?? '';

    $where  = ["1=1"];
    $types  = "";
    $params = [];

    if ($fechaDesde !== '') {
        $where[]  = "r.fecha >= ?";
        $types   .= "s";
        $params[] = $fechaDesde;
    }
    if ($fechaHasta !== '') {
        $where[]  = "r.fecha <= ?";
        $types   .= "s";
        $params[] = $fechaHasta;
    }
    if ($estado !== '') {
        $where[]  = "r.estado = ?";
        $types   .= "i";
        $params[] = (int)$estado;
    }

    $sqlWhere = implode(" AND ", $where);

    $recibos = $con->select("
        SELECT r.id_recibo, r.numero_recibo, r.fecha, r.tipo_pago, r.monto_recibo,
               r.total_seguro, r.total_gasto_cierre, r.total_mora, r.total_interes, r.total_capital,
               r.balance_posterior, r.formato_impreso, r.estado,
               p.id_prestamos, p.numero_prestamo,
               c.numero_documento, CONCAT(c.nombres_cliente, ' ', c.apellidos_clientes) AS cliente,
               fp.descripcion AS forma_pago,
               u.nombre_completo AS cajero
        FROM recibos r
        INNER JOIN prestamos p ON r.prestamos_id = p.id_prestamos
        INNER JOIN clientes c ON p.clientes_id = c.id_cliente
        INNER JOIN formas_pago fp ON r.formas_pago_id = fp.id_forma_pago
        LEFT JOIN usuarios u ON r.usuario_creacion_id = u.id_usuario
        WHERE $sqlWhere
        ORDER BY r.id_recibo DESC
    ", $types, $params) ?? [];

    echo json_encode(['status' => 'ok', 'data' => $recibos]);
    exit;
}

if (isset($_POST['obtenerDetalleRecibo'])) {
    $recibo_id = (int)($_POST['id_recibo'] ?? 0);

    $detalles = $con->select("
        SELECT rd.id_recibo_detalle, rd.seguro_aplicado, rd.gasto_cierre_aplicado,
               rd.mora_aplicada, rd.interes_aplicado, rd.capital_aplicado,
               pc.numero_cuota, pc.fecha_pago, pc.estado AS estado_cuota
        FROM recibos_detalle rd
        INNER JOIN prestamos_cuotas pc ON rd.prestamos_cuotas_id = pc.id_prestamo_cuota
        WHERE rd.recibos_id = ?
        ORDER BY pc.numero_cuota ASC
    ", "i", [$recibo_id]) ?? [];

    echo json_encode(['status' => 'ok', 'data' => $detalles]);
    exit;
}

if (isset($_POST['enviarReciboCorreo'])) {
    $id_recibo = (int)($_POST['id_recibo'] ?? 0);

    $rows = $con->select("
        SELECT r.*, p.numero_prestamo,
               CONCAT(c.nombres_cliente, ' ', c.apellidos_clientes) AS cliente, c.correo,
               fp.descripcion AS forma_pago
        FROM recibos r
        INNER JOIN prestamos p ON r.prestamos_id = p.id_prestamos
        INNER JOIN clientes c ON p.clientes_id = c.id_cliente
        INNER JOIN formas_pago fp ON r.formas_pago_id = fp.id_forma_pago
        WHERE r.id_recibo = ?
    ", "i", [$id_recibo]);

    if (empty($rows) || empty($rows[0]['correo'])) {
        echo json_encode(['status' => 'error', 'message' => 'El cliente no tiene un correo electrónico registrado.']);
        exit;
    }

    $r = $rows[0];
    $asunto = "Comprobante de Pago - Recibo #{$r['numero_recibo']} | CrediGest";
    $cuerpo = "Estimado/a {$r['cliente']},\n\n"
            . "Confirmamos la recepción de su pago correspondiente al Préstamo #{$r['numero_prestamo']}:\n"
            . "- Recibo #: {$r['numero_recibo']}\n"
            . "- Fecha: {$r['fecha']}\n"
            . "- Concepto: {$r['tipo_pago']} ({$r['forma_pago']})\n"
            . "- Seguro: RD$ " . number_format((float)$r['total_seguro'], 2) . "\n"
            . "- Gasto de Cierre: RD$ " . number_format((float)($r['total_gasto_cierre'] ?? 0), 2) . "\n"
            . "- Mora: RD$ " . number_format((float)$r['total_mora'], 2) . "\n"
            . "- Interés: RD$ " . number_format((float)$r['total_interes'], 2) . "\n"
            . "- Capital: RD$ " . number_format((float)$r['total_capital'], 2) . "\n"
            . "- Total Pagado: RD$ " . number_format((float)$r['monto_recibo'], 2) . "\n"
            . "- Balance Restante: RD$ " . number_format((float)$r['balance_posterior'], 2) . "\n\n"
            . "Atentamente,\nCrediGest";

    $headers = "From: no-reply@credigest.local\r\nContent-Type: text/plain; charset=UTF-8\r\n";

    if (@mail($r['correo'], $asunto, $cuerpo, $headers)) {
        echo json_encode(['status' => 'ok', 'message' => "Recibo enviado correctamente a {$r['correo']}."]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'El servidor local (XAMPP) no tiene configurado el envío SMTP. Puede compartirlo por WhatsApp o imprimirlo en PDF.']);
    }
    exit;
}