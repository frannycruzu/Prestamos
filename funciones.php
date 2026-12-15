<?php

function validadClave(string $clave)
{
    $regexClave = '/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/';
    return preg_match($regexClave, $clave);
}

function validarCorreo(string $correo)
{
    $regexCorreo = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
    return preg_match($regexCorreo, $correo);
}

function validarParametros(array $parametros)
{
    foreach ($parametros as $dato) {
        if ($dato === null || (is_string($dato) && trim($dato) === '') || (is_array($dato) && empty($dato))) {
            return false;
        }
    }
    return true;
}

function deudaActivaCliente($clientes_id, $con)
{

    $resultado = $con->select("
        SELECT 
                c.limite_credito,
                COALESCE(SUM(p.capital_pendiente), 0) AS deuda_activa
            FROM clientes c
            LEFT JOIN prestamos p ON c.id_cliente = p.clientes_id AND p.estado = 1
            WHERE c.id_cliente = ?
            GROUP BY c.id_cliente, c.limite_credito", "i", [$clientes_id]);

    return $resultado;
}

function calcularMoraUnitaria(int $tipoMora, float $valorMora, float $valorCuota): float
{
    if ($valorMora <= 0) {
        return 0.00;
    }
    if ($tipoMora === 2) {
        return round($valorMora, 2);
    }
    if ($tipoMora === 1 && $valorMora <= 100) {
        return round($valorCuota * ($valorMora / 100), 2);
    }
    if ($tipoMora === 1) {
        return round($valorMora, 2);
    }
    if ($tipoMora === 0) {
        return 0.00;
    }
    return $valorMora <= 10 ? round($valorCuota * ($valorMora / 100), 2) : round($valorMora, 2);
}

function actualizarMorasVencidas(DB $con, ?int $prestamo_id = null, ?string $fecha_corte = null): void
{
    $fecha = $fecha_corte ?? date('Y-m-d');
    $filtroPrestamo = $prestamo_id ? "AND p.id_prestamos = " . (int)$prestamo_id : "";

    $cuotasVencidas = $con->select("
        SELECT pc.id_prestamo_cuota, pc.fecha_pago, pc.valor_cuota, pc.balance, pc.mora_acumulada,
               p.mora, p.valor_mora, tc.dias AS dias_frecuencia
        FROM prestamos_cuotas pc
        INNER JOIN prestamos p ON pc.prestamos_id = p.id_prestamos
        INNER JOIN tipos_cuotas tc ON p.tipos_cuotas_id = tc.id_tipo_cuota
        WHERE p.estado = 1
          AND pc.balance > 0
          AND pc.fecha_pago < ?
          $filtroPrestamo
    ", "s", [$fecha]) ?? [];

    if (empty($cuotasVencidas)) return;

    foreach ($cuotasVencidas as $c) {
        $idCuota = (int)$c['id_prestamo_cuota'];
        $diasAtraso = (int)((strtotime($fecha) - strtotime($c['fecha_pago'])) / 86400);
        if ($diasAtraso <= 0) continue;

        $diasFrecuencia = max(1, (int)$c['dias_frecuencia']);
        // Cantidad de períodos vencidos según la frecuencia del préstamo
        $periodosVencidos = (int)floor(($diasAtraso - 1) / $diasFrecuencia) + 1;

        $moraUnitaria = calcularMoraUnitaria((int)$c['mora'], (float)$c['valor_mora'], (float)$c['valor_cuota']);

        $moraTotalEsperada = round($moraUnitaria * $periodosVencidos, 2);
        $moraActualBD      = (float)$c['mora_acumulada'];

        if ($moraTotalEsperada > $moraActualBD) {
            $diferenciaMora = round($moraTotalEsperada - $moraActualBD, 2);
            $nuevoBalance   = round((float)$c['balance'] + $diferenciaMora, 2);

            $con->update(
                "UPDATE prestamos_cuotas SET mora_acumulada = ?, balance = ?, estado = 'Vencida' WHERE id_prestamo_cuota = ?",
                "ddi",
                [$moraTotalEsperada, $nuevoBalance, $idCuota]
            );
        } else {
            $con->update(
                "UPDATE prestamos_cuotas SET estado = 'Vencida' WHERE id_prestamo_cuota = ? AND estado IN ('Pendiente', 'Parcial')",
                "i",
                [$idCuota]
            );
        }
    }
}
function liquidacionPrestamo(DB $con, int $prestamo_id, ?string $fecha_corte = null): ?array
{
    $fecha = $fecha_corte ?? date('Y-m-d');
    actualizarMorasVencidas($con, $prestamo_id, $fecha);

    $p = $con->select("SELECT * FROM prestamos WHERE id_prestamos = ? AND estado = 1", "i", [$prestamo_id]);
    if (empty($p)) {
        return null;
    }
    $cuotas = $con->select("
        SELECT * FROM prestamos_cuotas WHERE prestamos_id = ? AND balance > 0 ORDER BY numero_cuota
    ", "i", [$prestamo_id]) ?? [];

    $r = ['capital' => 0.0, 'interes' => 0.0, 'seguro' => 0.0, 'gasto_cierre' => 0.0, 'mora' => 0.0,
          'cuotas_pendientes' => 0, 'cuotas_vencidas' => 0, 'dias_atraso' => 0];
    foreach ($cuotas as $c) {
        $r['cuotas_pendientes']++;
        $r['capital']      += max(0, (float) $c['capital'] - (float) $c['capital_pagado']);
        $r['gasto_cierre'] += max(0, (float) $c['gasto_cierre'] - (float) $c['gasto_cierre_pagado']);
        $r['mora']         += max(0, (float) $c['mora_acumulada'] - (float) $c['mora_pagada']);
        if ($c['fecha_pago'] <= $fecha) {
            $r['interes'] += max(0, (float) $c['interes'] - (float) $c['interes_pagado']);
            $r['seguro']  += max(0, (float) $c['seguro'] - (float) $c['seguro_pagado']);
            if ($c['fecha_pago'] < $fecha) {
                $r['cuotas_vencidas']++;
                if ($r['cuotas_vencidas'] === 1) {
                    $r['dias_atraso'] = (int) ((strtotime($fecha) - strtotime($c['fecha_pago'])) / 86400);
                }
            }
        }
    }
    foreach (['capital', 'interes', 'seguro', 'gasto_cierre', 'mora'] as $k) {
        $r[$k] = round($r[$k], 2);
    }
    $r['total'] = round($r['capital'] + $r['interes'] + $r['seguro'] + $r['gasto_cierre'] + $r['mora'], 2);
    $r['prestamo'] = $p[0];
    $r['fecha_corte'] = $fecha;
    return $r;
}

function asegurarColumnasRenovacion(DB $con): bool
{
    $existentes = $con->select("
        SELECT COLUMN_NAME FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos'
          AND COLUMN_NAME IN ('prestamo_renovado_id', 'monto_renovado')
    ") ?? [];
    $nombres = array_column($existentes, 'COLUMN_NAME');
    try {
        if (!in_array('prestamo_renovado_id', $nombres, true)) {
            $con->update("ALTER TABLE prestamos ADD COLUMN prestamo_renovado_id INT NULL DEFAULT NULL");
        }
        if (!in_array('monto_renovado', $nombres, true)) {
            $con->update("ALTER TABLE prestamos ADD COLUMN monto_renovado DECIMAL(12,2) NULL DEFAULT NULL");
        }
        return true;
    } catch (Throwable $e) {
        error_log('No se pudieron crear las columnas de renovación: ' . $e->getMessage());
        return false;
    }
}

function estadoCuotaRenovada(DB $con): string
{
    $col = $con->select("
        SELECT DATA_TYPE, COLUMN_TYPE, CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos_cuotas' AND COLUMN_NAME = 'estado'
    ");
    if (empty($col)) {
        return 'Pagada';
    }
    $c = $col[0];
    if (strtolower($c['DATA_TYPE']) === 'enum') {
        return stripos($c['COLUMN_TYPE'], "'Renovada'") !== false ? 'Renovada' : 'Pagada';
    }
    return ((int) $c['CHARACTER_MAXIMUM_LENGTH'] >= 8) ? 'Renovada' : 'Pagada';
}

function numeroEnLetras(float $monto): string
{
    $entero = (int) floor(round($monto, 2));
    $centavos = (int) round(($monto - $entero) * 100);
    $texto = $entero === 0 ? 'cero' : enterosEnLetras($entero);
    $texto = apocoparUno($texto);
    $moneda = $entero === 1 ? 'peso' : 'pesos';
    if ($entero >= 1000000 && $entero % 1000000 === 0) {
        $moneda = 'de pesos';
    }
    return mb_strtoupper(mb_substr($texto, 0, 1)) . mb_substr($texto, 1) . " $moneda con " . str_pad((string) $centavos, 2, '0', STR_PAD_LEFT) . '/100';
}

function apocoparUno(string $texto): string
{
    return preg_replace(['/veintiuno$/', '/uno$/'], ['veintiún', 'un'], $texto);
}

function enterosEnLetras(int $n): string
{
    $unidades = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez',
        'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve', 'veinte',
        'veintiuno', 'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco', 'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve'];
    $decenas = ['', '', '', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
    $centenas = ['', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos', 'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];

    if ($n >= 1000000) {
        $millones = intdiv($n, 1000000);
        $resto = $n % 1000000;
        $txt = $millones === 1 ? 'un millón' : apocoparUno(enterosEnLetras($millones)) . ' millones';
        return trim($txt . ($resto ? ' ' . enterosEnLetras($resto) : ''));
    }
    if ($n >= 1000) {
        $miles = intdiv($n, 1000);
        $resto = $n % 1000;
        $txt = $miles === 1 ? 'mil' : apocoparUno(enterosEnLetras($miles)) . ' mil';
        return trim($txt . ($resto ? ' ' . enterosEnLetras($resto) : ''));
    }
    if ($n >= 100) {
        if ($n === 100) {
            return 'cien';
        }
        $resto = $n % 100;
        return trim($centenas[intdiv($n, 100)] . ($resto ? ' ' . enterosEnLetras($resto) : ''));
    }
    if ($n < 30) {
        return $unidades[$n];
    }
    return $decenas[intdiv($n, 10)] . ($n % 10 ? ' y ' . $unidades[$n % 10] : '');
}
