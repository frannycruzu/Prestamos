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
        if ($dato == "" || $dato == null || empty($dato)) {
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
            LEFT JOIN prestamos p ON c.id_cliente = p.clientes_id AND p.estado = 'Activo'
            WHERE c.id_cliente = ?
            GROUP BY c.id_cliente, c.limite_credito", "i", [$clientes_id]);

    return $resultado;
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

        $valorMora = (float)$c['valor_mora'];

        // Si valor_mora <= 10 (y > 0) se calcula porcentual; si es > 10 se suma como monto fijo
        if ($valorMora <= 0) {
            $moraUnitaria = 0.00;
        } elseif ($valorMora <= 10) {
            $moraUnitaria = round((float)$c['valor_cuota'] * ($valorMora / 100), 2);
        } else {
            $moraUnitaria = round($valorMora, 2);
        }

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