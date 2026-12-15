<?php

require_once __DIR__ . '/../config/auth.php';
requerirSesionAjax();
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../funciones.php';

if (isset($_GET['getPrestamos'])) {
    header('Content-Type: application/json; charset=utf-8');

    $con = new DB();
    actualizarMorasVencidas($con);

    if (!isset($_SESSION['user_login_status']) || $_SESSION['user_login_status'] != 1) {
        http_response_code(401);
        echo json_encode(array('error' => 'La sesión no es válida.'));
        exit;
    }

    $parametros = isset($_GET['parametros']) ? $_GET['parametros'] : null;
    if (!is_array($parametros)) {
        http_response_code(400);
        echo json_encode(array('error' => 'Los filtros enviados no son válidos.'));
        exit;
    }

    $input = isset($parametros['input']) ? $parametros['input'] : '';
    $tipo_prestamo = isset($parametros['tipo_prestamo']) ? $parametros['tipo_prestamo'] : '';
    $estado = isset($parametros['estado']) ? $parametros['estado'] : '';
    $fecha_desde = isset($parametros['fechaDesde']) ? $parametros['fechaDesde'] : '';
    $fecha_hasta = isset($parametros['fechaHasta']) ? $parametros['fechaHasta'] : '';
    $capital_pendiente_min = isset($parametros['capitalPendienteMin']) ? $parametros['capitalPendienteMin'] : '0';
    $capital_pendiente_max = isset($parametros['capitalPendienteMax']) ? $parametros['capitalPendienteMax'] : '500000';

    if (
        !is_string($input) ||
        !is_string($tipo_prestamo) ||
        !is_string($estado) ||
        !is_string($fecha_desde) ||
        !is_string($fecha_hasta) ||
        !is_string($capital_pendiente_min) ||
        !is_string($capital_pendiente_max) ||
        !ctype_digit($capital_pendiente_min) ||
        !ctype_digit($capital_pendiente_max) ||
        (int) $capital_pendiente_min > (int) $capital_pendiente_max
    ) {
        http_response_code(400);
        echo json_encode(array('error' => 'Los filtros enviados no son válidos.'));
        exit;
    }

    $fechaValida = function ($fecha) {
        if ($fecha === '') {
            return true;
        }
        $partes = explode('-', $fecha);
        return count($partes) === 3
            && strlen($partes[0]) === 4
            && strlen($partes[1]) === 2
            && strlen($partes[2]) === 2
            && ctype_digit($partes[0])
            && ctype_digit($partes[1])
            && ctype_digit($partes[2])
            && checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0]);
    };

    if (!$fechaValida($fecha_desde) || !$fechaValida($fecha_hasta)) {
        http_response_code(400);
        echo json_encode(array('error' => 'El rango de fechas enviado no es válido.'));
        exit;
    }

    if ($fecha_desde !== '' && $fecha_hasta !== '' && $fecha_desde > $fecha_hasta) {
        http_response_code(400);
        echo json_encode(array('error' => 'La fecha desde no puede ser posterior a la fecha hasta.'));
        exit;
    }

    $conditions = array();
    $parametros_sql = array((int) $capital_pendiente_min, (int) $capital_pendiente_max);
    $param_type = 'ii';
    $conditions[] = 'p.capital_pendiente BETWEEN ? AND ?';

    if ($input !== '') {
        $conditions[] = "CONCAT_WS(' ', p.numero_prestamo, c.nombres_cliente, c.apellidos_clientes, c.numero_documento, t.numero, tp.nombre_tipo) LIKE ?";
        $parametros_sql[] = '%' . $input . '%';
        $param_type .= 's';
    }

    if ($tipo_prestamo !== '') {
        if (!ctype_digit($tipo_prestamo)) {
            http_response_code(400);
            echo json_encode(array('error' => 'El tipo de préstamo seleccionado no es válido.'));
            exit;
        }

        $conditions[] = 'p.tipos_prestamos_id = ?';
        $parametros_sql[] = (int) $tipo_prestamo;
        $param_type .= 'i';
    }

    if ($estado !== '') {
        $conditions[] = 'p.estado = ?';
        $parametros_sql[] = $estado;
        $param_type .= 's';
    }

    if ($fecha_desde !== '') {
        $conditions[] = 'DATE(p.fecha_apertura) >= ?';
        $parametros_sql[] = $fecha_desde;
        $param_type .= 's';
    }

    if ($fecha_hasta !== '') {
        $conditions[] = 'DATE(p.fecha_apertura) <= ?';
        $parametros_sql[] = $fecha_hasta;
        $param_type .= 's';
    }

    $where = count($conditions) > 0 ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $prestamos = $con->select(
        "SELECT p.id_prestamos, p.numero_prestamo, p.monto, p.capital_pendiente,
            p.fecha_apertura, p.estado, c.nombres_cliente, c.apellidos_clientes,
            c.numero_documento, t.numero AS telefono, tp.nombre_tipo AS tipo_prestamo,
            CONCAT_WS(' ', c.nombres_cliente, c.apellidos_clientes) AS cliente
        FROM prestamos p
        INNER JOIN clientes c ON c.id_cliente = p.clientes_id
        INNER JOIN tipos_prestamos tp ON tp.id_tipos_prestamos = p.tipos_prestamos_id
        LEFT JOIN clientes_telefonos t ON t.clientes_id = c.id_cliente AND t.principal = 1
        $where
        ORDER BY p.id_prestamos DESC",
        $param_type,
        $parametros_sql
    );

    echo json_encode(array('data' => $prestamos ?: array()));
    exit;
}

if (isset($_POST['getEstadosPrestamo'])) {
    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_SESSION['user_login_status']) || $_SESSION['user_login_status'] != 1) {
        http_response_code(401);
        echo json_encode(array('error' => 'La sesión no es válida.'));
        exit;
    }

    $con = new DB();
    $estados = $con->select("SELECT DISTINCT estado FROM prestamos ORDER BY estado");
    echo json_encode(array('data' => $estados ?: array()));
    exit;
}

if (isset($_POST['getTipoPrestamo'])) {
    $con = new DB();
    $tipos_prestamos = $con->select("SELECT * FROM tipos_prestamos WHERE estado = 1");
    echo json_encode(array('data' => $tipos_prestamos));
}

if (isset($_POST['getTipoAmortizacion'])) {
    $con = new DB();
    $tipos_amortizacion = $con->select("SELECT * FROM tipos_amortizacion WHERE estado = 1");
    echo json_encode(array('data' => $tipos_amortizacion));
}

if (isset($_POST['getTipoCuota'])) {
    $con = new DB();
    $tipos_cuotas = $con->select("SELECT * FROM tipos_cuotas");
    echo json_encode(array('data' => $tipos_cuotas));
}

if (isset($_POST['getTipoPago'])) {
    $con = new DB();
    $tipos_cuotas = $con->select("SELECT * FROM tipos_pagos");
    echo json_encode(array('data' => $tipos_cuotas));
}
if (isset($_POST['getFormasPago'])) {
    $con = new DB();
    // Solo los métodos de pago activos (si la tabla tiene columna estado)
    $tieneEstado = $con->select("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'formas_pago' AND COLUMN_NAME = 'estado'");
    $tipos_cuotas = $con->select("SELECT * FROM formas_pago" . ($tieneEstado ? " WHERE estado = 1" : "") . " ORDER BY descripcion");
    echo json_encode(array('data' => $tipos_cuotas));
}


if (isset($_POST['guardarPrestamo'])) {
    header('Content-Type: application/json; charset=utf-8');

    $con = new DB();
    $id_usuario = $_SESSION['id_usuario'] ?? null; // Asegúrate de que el usuario esté autenticado y la sesión esté iniciada
    try {
        $clientes_id = (int) ($_POST['clientes_id'] ?? 0);
        $monto = round((float) ($_POST['monto'] ?? 0), 2);
        $plazos = (int) ($_POST['plazos'] ?? 0);
        $cuotas = json_decode($_POST['cuotas'] ?? '[]', true);

        if ($clientes_id <= 0 || $monto <= 0 || $plazos <= 0 || !is_array($cuotas) || empty($cuotas)) {
            echo json_encode(['status' => 'error', 'message' => 'Datos incompletos o proyección de cuotas vacía.']);
            exit;
        }

        foreach (['tipos_prestamos_id', 'tipos_amortizacion_id', 'tipos_cuotas_id'] as $campo) {
            if ((int) ($_POST[$campo] ?? 0) <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Seleccione el tipo de préstamo, la amortización y la frecuencia.']);
                exit;
            }
        }

        $fechaValida = function ($f) {
            $d = DateTime::createFromFormat('!Y-m-d', (string) $f);
            return $d && $d->format('Y-m-d') === $f;
        };
        if (!$fechaValida($_POST['fecha_apertura'] ?? '') || !$fechaValida($_POST['fecha_primer_pago'] ?? '')) {
            echo json_encode(['status' => 'error', 'message' => 'Las fechas del préstamo no son válidas.']);
            exit;
        }

        // La proyección enviada debe coincidir con el préstamo: misma cantidad de cuotas
        // y la suma del capital debe ser igual al monto prestado.
        if (count($cuotas) !== $plazos) {
            echo json_encode(['status' => 'error', 'message' => 'La cantidad de cuotas no coincide con los plazos. Vuelva a calcular la tabla.']);
            exit;
        }
        $sumaCapital = 0.0;
        foreach ($cuotas as $c) {
            if (!is_array($c) || !$fechaValida($c['fecha_pago'] ?? '') || (float) ($c['valor_cuota'] ?? 0) <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'La tabla de cuotas contiene datos inválidos. Vuelva a calcularla.']);
                exit;
            }
            $sumaCapital += (float) $c['capital'];
        }
        if (abs(round($sumaCapital, 2) - $monto) > 0.05) {
            echo json_encode(['status' => 'error', 'message' => 'El capital de la tabla de cuotas no coincide con el monto. Vuelva a calcular la tabla.']);
            exit;
        }

        // Renovación: el préstamo nuevo salda el préstamo activo indicado
        $renovarId = (int) ($_POST['renovar_prestamo_id'] ?? 0);
        $liquidacion = null;
        $capitalLiberado = 0.0;
        if ($renovarId > 0) {
            $liquidacion = liquidacionPrestamo($con, $renovarId, $_POST['fecha_apertura']);
            if (!$liquidacion) {
                echo json_encode(['status' => 'error', 'message' => 'El préstamo a renovar no existe o ya no está activo.']);
                exit;
            }
            if ((int) $liquidacion['prestamo']['clientes_id'] !== $clientes_id) {
                echo json_encode(['status' => 'error', 'message' => 'El préstamo a renovar pertenece a otro cliente.']);
                exit;
            }
            if ($monto + 0.005 < $liquidacion['total']) {
                echo json_encode(['status' => 'error', 'message' => 'El monto del nuevo préstamo debe cubrir al menos el saldo a renovar (RD$ ' . number_format($liquidacion['total'], 2) . ').']);
                exit;
            }
            // Lo que el cliente recibe en mano: el monto (menos el gasto de cierre si no se financia) menos lo que se salda
            $netoPrestamo = (int) ($_POST['gasto_cierre_financiado'] ?? 0) === 1 ? $monto : $monto - (float) ($_POST['gasto_cierre'] ?? 0);
            $_POST['desembolso'] = round($netoPrestamo - $liquidacion['total'], 2);
            if ($_POST['desembolso'] < 0) {
                echo json_encode(['status' => 'error', 'message' => 'El monto no alcanza para saldar el préstamo anterior y cubrir el gasto de cierre. Aumente el monto o financie el gasto de cierre.']);
                exit;
            }
            // El capital del préstamo viejo deja de contar como deuda al renovarlo
            $capitalLiberado = (float) $liquidacion['prestamo']['capital_pendiente'];
            asegurarColumnasRenovacion($con);
        }

        // 1. Validar límite de crédito disponible usando tu método select()
        $credito = deudaActivaCliente($clientes_id, $con);

        if (empty($credito) || $credito[0]['limite_credito'] === null) {
            echo json_encode(['status' => 'error', 'message' => 'El cliente seleccionado no existe o no tiene límite de crédito.']);
            exit;
        }

        $disponible = (float) $credito[0]['limite_credito'] - (float) $credito[0]['deuda_activa'] + $capitalLiberado;
        if ($monto > $disponible) {
            echo json_encode([
                'status' => 'error',
                'message' => 'El monto excede el crédito disponible del cliente (RD$ ' . number_format($disponible, 2) . ').'
            ]);
            exit;
        }

        // 2. Iniciar transacción en mysqli
        $con->beginTransaction();

        $sqlPrestamo = "INSERT INTO prestamos (
            clientes_id, tipos_prestamos_id, tipos_amortizacion_id, tipos_cuotas_id,
            monto, capital_pendiente, tasa, plazos,
            fecha_apertura, fecha_primer_pago,
            gasto_cierre, gasto_cierre_financiado,
            seguro, valor_seguro, mora, valor_mora,
            incluye_sabado, incluye_domingo, desembolso, estado, usuario_creacion_id
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)";

        $paramsPrestamo = [
            $clientes_id,
            (int) $_POST['tipos_prestamos_id'],
            (int) $_POST['tipos_amortizacion_id'],
            (int) $_POST['tipos_cuotas_id'],
            $monto,
            $monto, // capital_pendiente inicial = monto
            (float) $_POST['tasa'],
            $plazos,
            $_POST['fecha_apertura'],
            $_POST['fecha_primer_pago'],
            (float) $_POST['gasto_cierre'],
            (int) $_POST['gasto_cierre_financiado'],
            (int) $_POST['seguro'],
            (float) $_POST['valor_seguro'],
            (int) $_POST['mora'],
            (float) $_POST['valor_mora'],
            (int) $_POST['incluye_sabado'],
            (int) $_POST['incluye_domingo'],
            (float) $_POST['desembolso'],
            $id_usuario
        ];

        // Tipos: 4 enteros (iiii) + 3 decimales (ddd) + 1 entero (i) + 2 fechas (ss) + 1 decimal (d) + 2 enteros (ii) + 1 decimal (d) + 1 entero (i) + 1 decimal (d) + 2 enteros (ii) + 1 decimal (d)
        // 20 caracteres en total:
        $tiposPrestamo = "iiiidddissdiididiidi";

        $filasInsertadas = $con->insert($sqlPrestamo, $tiposPrestamo, $paramsPrestamo);
        $idPrestamo = $con->getLastInsertId();

        if ($filasInsertadas <= 0 || $idPrestamo <= 0) {
            throw new Exception("No se pudo registrar la cabecera del préstamo.");
        }

        // 3. Insertar detalle de cuotas
        $sqlCuota = "INSERT INTO prestamos_cuotas (
            prestamos_id, numero_cuota, fecha_pago,
            capital, interes, seguro, gasto_cierre,
            valor_cuota, balance, estado
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pendiente')";

        foreach ($cuotas as $c) {
            $valorCuota = (float) $c['valor_cuota'];
            $paramsCuota = [
                $idPrestamo,
                (int) $c['numero_cuota'],
                $c['fecha_pago'],
                (float) $c['capital'],
                (float) $c['interes'],
                (float) $c['seguro'],
                (float) $c['gasto_cierre'],
                $valorCuota,
                $valorCuota // balance inicial = valor_cuota
            ];

            // Tipos: 2 enteros (ii) + 1 fecha (s) + 6 decimales (dddddd)
            if ($con->insert($sqlCuota, "iisdddddd", $paramsCuota) <= 0) {
                throw new Exception("No se pudo registrar la cuota #" . (int) $c['numero_cuota'] . ".");
            }
        }

        // 4. Si es una renovación: enlazar y cerrar el préstamo anterior
        if ($liquidacion) {
            $tieneEnlace = $con->select("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos' AND COLUMN_NAME = 'prestamo_renovado_id'");
            if ($tieneEnlace) {
                $con->update(
                    "UPDATE prestamos SET prestamo_renovado_id = ?, monto_renovado = ? WHERE id_prestamos = ?",
                    "idi",
                    [$renovarId, $liquidacion['total'], $idPrestamo]
                );
            }
            $cerrado = $con->update(
                "UPDATE prestamos SET estado = 2, capital_pendiente = 0, usuario_modificacion_id = ? WHERE id_prestamos = ? AND estado = 1",
                "ii",
                [$id_usuario, $renovarId]
            );
            if ($cerrado <= 0) {
                throw new Exception('El préstamo a renovar cambió mientras se procesaba. Intente de nuevo.');
            }
            $con->update(
                "UPDATE prestamos_cuotas SET balance = 0, estado = ? WHERE prestamos_id = ? AND balance > 0",
                "si",
                [estadoCuotaRenovada($con), $renovarId]
            );
        }

        // 5. Confirmar toda la operación
        $con->commit();

        //$con->rollback();
        echo json_encode([
            'status' => 'ok',
            'id_prestamo' => $idPrestamo,
            'renovado' => $liquidacion ? $renovarId : null,
            'desembolso' => round((float) $_POST['desembolso'], 2),
            'message' => $liquidacion
                ? "Renovación registrada: se saldó el préstamo anterior (RD$ " . number_format($liquidacion['total'], 2) . ") y se generaron " . count($cuotas) . " cuotas."
                : "Préstamo registrado correctamente con " . count($cuotas) . " cuotas."
        ]);
    } catch (Throwable $e) {
        $con->rollback();
        error_log('guardarPrestamo: ' . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => 'Error al guardar el préstamo: ' . $e->getMessage()
        ]);
    }
    exit;
}
