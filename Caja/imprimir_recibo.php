<?php
require_once __DIR__ . '/../config/auth.php';
requerirSesionPagina();

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../funciones.php';
$con = new DB();

$id_recibo = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$formato   = strtoupper(trim($_GET['formato'] ?? ''));

if ($id_recibo <= 0) {
    die("ID de recibo no válido.");
}

// 1. Obtener datos completos del recibo, préstamo, cliente y teléfono principal
$rows = $con->select("
    SELECT r.*,
           p.numero_prestamo, p.monto AS monto_prestado, p.capital_pendiente,
           c.id_cliente, c.numero_documento,
           CONCAT(c.nombres_cliente, ' ', c.apellidos_clientes) AS cliente,
           c.direccion, c.correo,
           fp.descripcion AS forma_pago,
           u.nombre_completo AS cajero,
           (SELECT ct.numero FROM clientes_telefonos ct 
            WHERE ct.clientes_id = c.id_cliente 
            ORDER BY ct.principal DESC, ct.id_telefonos ASC LIMIT 1) AS telefono_cliente
    FROM recibos r
    INNER JOIN prestamos p ON r.prestamos_id = p.id_prestamos
    INNER JOIN clientes c ON p.clientes_id = c.id_cliente
    INNER JOIN formas_pago fp ON r.formas_pago_id = fp.id_forma_pago
    LEFT JOIN usuarios u ON r.usuario_creacion_id = u.id_usuario
    WHERE r.id_recibo = ?
", "i", [$id_recibo]);

if (empty($rows)) {
    die("Recibo no encontrado.");
}

$recibo = $rows[0];

// Si no vino formato por GET, usar el guardado en la BD ('POS 80mm' o 'A4')
if ($formato === '') {
    $formato = (stripos($recibo['formato_impreso'], 'A4') !== false) ? 'A4' : 'POS80';
}
$esPOS = ($formato === 'POS80');

// 2. Obtener cuotas afectadas en recibos_detalle
$detalles = $con->select("
    SELECT rd.*, pc.numero_cuota, pc.fecha_pago, pc.estado AS estado_cuota
    FROM recibos_detalle rd
    INNER JOIN prestamos_cuotas pc ON rd.prestamos_cuotas_id = pc.id_prestamo_cuota
    WHERE rd.recibos_id = ?
    ORDER BY pc.numero_cuota ASC
", "i", [$id_recibo]) ?? [];

$empresa = [
    'nombre'    => $_ENV['EMPRESA_NOMBRE'] ?? 'CrediGest',
    'lema'      => $_ENV['EMPRESA_LEMA'] ?? 'Gestión de Préstamos y Créditos',
    'direccion' => $_ENV['EMPRESA_DIRECCION'] ?? 'Santiago de los Caballeros, República Dominicana',
    'telefono'  => $_ENV['EMPRESA_TELEFONO'] ?? '',
    'rnc'       => $_ENV['EMPRESA_RNC'] ?? '',
];

// Preparar enlace de WhatsApp con teléfono dominicano (1 + 10 dígitos)
$telRaw = preg_replace('/\D/', '', $recibo['telefono_cliente'] ?? '');
if (strlen($telRaw) === 10) {
    $telRaw = '1' . $telRaw;
}

$textoWhatsApp = "Hola *{$recibo['cliente']}*, le confirmamos su recibo de pago en *{$empresa['nombre']}*:\n"
    . "• *Recibo #:* {$recibo['numero_recibo']}\n"
    . "• *Préstamo #:* {$recibo['numero_prestamo']}\n"
    . "• *Fecha:* " . date('d/m/Y', strtotime($recibo['fecha'])) . "\n"
    . "• *Concepto:* {$recibo['tipo_pago']} ({$recibo['forma_pago']})\n"
    . "• *Monto Pagado:* RD$ " . number_format((float)$recibo['monto_recibo'], 2) . "\n"
    . "• *Balance Restante:* RD$ " . number_format((float)$recibo['balance_posterior'], 2) . "\n"
    . "¡Gracias por su puntualidad!";

$urlWhatsApp = ($telRaw !== '')
    ? "https://wa.me/{$telRaw}?text=" . rawurlencode($textoWhatsApp)
    : "https://wa.me/?text=" . rawurlencode($textoWhatsApp);

// Auto-imprimir al abrir si viene ?autoprint=1
$autoPrint = isset($_GET['autoprint']) && $_GET['autoprint'] == '1';


$dinero = fn($v) => 'RD$ ' . number_format((float) $v, 2);
$e = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$fechaRecibo = date('d/m/Y', strtotime($recibo['fecha']));
$horaRecibo = '';
foreach (['fecha_creacion', 'created_at', 'fecha_registro'] as $campoHora) {
    if (!empty($recibo[$campoHora]) && strlen($recibo[$campoHora]) > 10) {
        $horaRecibo = date('h:i A', strtotime($recibo[$campoHora]));
        break;
    }
}

$conceptos = array_filter([
    'Seguro'            => (float) $recibo['total_seguro'],
    'Gasto de cierre'   => (float) ($recibo['total_gasto_cierre'] ?? 0),
    'Mora por atraso'   => (float) $recibo['total_mora'],
    'Interés'           => (float) $recibo['total_interes'],
    'Capital'           => (float) $recibo['total_capital'],
], fn($v) => $v > 0);

$anulado = (int) $recibo['estado'] === 0;
$montoLetras = numeroEnLetras((float) $recibo['monto_recibo']);
$codigoVerificacion = strtoupper(substr(hash('sha256', $recibo['id_recibo'] . '|' . $recibo['numero_recibo'] . '|' . $recibo['monto_recibo'] . '|' . $recibo['fecha'] . '|' . $recibo['prestamos_id']), 0, 10));
$codigoVerificacion = substr($codigoVerificacion, 0, 5) . '-' . substr($codigoVerificacion, 5);
$saldado = (float) $recibo['balance_posterior'] <= 0;
$documento = (string) $recibo['numero_documento'];
if (preg_match('/^\d{11}$/', $documento)) {
    $documento = substr($documento, 0, 3) . '-' . substr($documento, 3, 7) . '-' . substr($documento, 10);
}

$autoPrint = isset($_GET['autoprint']) && $_GET['autoprint'] == '1';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <?php
    $tituloPagina = 'Recibo #' . $recibo['numero_recibo'] . ' | ' . $empresa['nombre'];
    include "../head.php";
    ?>
    <style>
        :root {
            --tinta: #0f172a;
            --suave: #64748b;
            --linea: #e2e8f0;
            --acento: #1d4ed8;
            --acento-claro: #eff6ff;
        }
        body {
            background: #e2e8f0;
            color: var(--tinta);
            font-family: "Segoe UI", Roboto, Arial, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .barra-acciones {
            background: #0f172a;
            color: #fff;
            padding: 10px 20px;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .hoja {
            position: relative;
            background: #fff;
            margin: 24px auto;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .15);
            overflow: hidden;
        }
        .marca-anulado {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 5;
        }
        .marca-anulado span {
            transform: rotate(-30deg);
            border: 4px solid rgba(220, 38, 38, .55);
            color: rgba(220, 38, 38, .55);
            font-weight: 800;
            letter-spacing: .3em;
            padding: .2em .6em;
            border-radius: 8px;
        }
        .monto { font-variant-numeric: tabular-nums; white-space: nowrap; }

        .ticket {
            width: 80mm;
            padding: 6mm 5mm 5mm;
            font-size: 11.5px;
            line-height: 1.4;
        }
        .ticket .marca-anulado span { font-size: 22px; }
        .ticket .encabezado { text-align: center; }
        .ticket .logo {
            width: 34px; height: 34px;
            border-radius: 8px;
            background: var(--tinta);
            color: #fff;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 17px;
            margin-bottom: 4px;
        }
        .ticket .empresa { font-size: 16px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
        .ticket .lema { color: #334155; }
        .ticket .banda {
            margin: 8px -5mm;
            background: var(--tinta);
            color: #fff;
            padding: 6px 5mm;
            display: flex; justify-content: space-between; align-items: center;
        }
        .ticket .banda .titulo { font-weight: 700; letter-spacing: .12em; font-size: 11px; }
        .ticket .banda .numero { font-size: 17px; font-weight: 800; }
        .ticket .fila { display: flex; justify-content: space-between; gap: 8px; }
        .ticket .fila > span:first-child { color: #334155; }
        .ticket .fila > span:last-child { text-align: right; font-weight: 600; }
        .ticket .separador { border-top: 1px dashed #94a3b8; margin: 7px 0; }
        .ticket .seccion { font-size: 10px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; margin-bottom: 3px; }
        .ticket .cliente-nombre { font-size: 13px; font-weight: 700; line-height: 1.25; }
        .ticket .total {
            border: 2px solid var(--tinta);
            border-radius: 6px;
            padding: 6px 8px;
            margin: 8px 0 4px;
            text-align: center;
        }
        .ticket .total .etiqueta { font-size: 10px; font-weight: 800; letter-spacing: .14em; }
        .ticket .total .valor { font-size: 21px; font-weight: 800; line-height: 1.2; }
        .ticket .letras { font-size: 10px; font-style: italic; text-align: center; color: #334155; }
        .ticket .saldo { font-size: 12.5px; }
        .ticket .sello-saldado {
            text-align: center; font-weight: 800; letter-spacing: .18em;
            border: 1.5px solid var(--tinta); border-radius: 4px; padding: 2px; margin-top: 6px;
        }
        .ticket .cuotas { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        .ticket .cuotas th { text-align: left !important; font-weight: 700; border-bottom: 1px solid var(--tinta); padding: 1px 0; }
        .ticket .cuotas td { padding: 1px 0; }
        .ticket .cuotas .der { text-align: right !important; }
        .ticket .pie { text-align: center; font-size: 10.5px; color: #334155; }
        .ticket .firma { border-top: 1px solid var(--tinta); margin: 22px 10mm 2px; }
        .ticket .codigo { font-family: "Courier New", monospace; font-weight: 700; letter-spacing: .08em; color: var(--tinta); }

        .a4 {
            width: 210mm;
            min-height: 148mm;
            padding: 0 0 12mm;
            font-size: 12.5px;
        }
        .a4 .marca-anulado span { font-size: 72px; }
        .a4 .franja { height: 8px; background: linear-gradient(90deg, var(--tinta) 0 70%, var(--acento) 70% 100%); }
        .a4 .contenido { padding: 10mm 14mm 0; }
        .a4 .cabecera { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .a4 .marca { display: flex; gap: 12px; align-items: center; }
        .a4 .logo {
            width: 52px; height: 52px; border-radius: 12px;
            background: var(--tinta); color: #fff;
            display: flex; align-items: center; justify-content: center; font-size: 24px;
        }
        .a4 .empresa { font-size: 22px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; line-height: 1.1; }
        .a4 .datos-empresa { color: var(--suave); font-size: 11.5px; line-height: 1.45; }
        .a4 .doc { text-align: right; }
        .a4 .doc .tipo { font-size: 11px; font-weight: 700; letter-spacing: .2em; color: var(--acento); text-transform: uppercase; }
        .a4 .doc .numero { font-size: 30px; font-weight: 800; line-height: 1.1; }
        .a4 .doc .fecha { color: var(--suave); }
        .a4 .estado {
            display: inline-block; margin-top: 6px; padding: 2px 10px; border-radius: 99px;
            font-size: 11px; font-weight: 700; letter-spacing: .06em;
            background: #dcfce7; color: #166534;
        }
        .a4 .estado.anulado { background: #fee2e2; color: #991b1b; }
        .a4 .tarjetas { display: grid; grid-template-columns: 1.3fr 1fr 1fr; gap: 10px; margin: 8mm 0 6mm; }
        .a4 .tarjeta { border: 1px solid var(--linea); border-radius: 10px; padding: 10px 12px; }
        .a4 .tarjeta .rotulo { font-size: 10px; font-weight: 700; letter-spacing: .16em; color: var(--suave); text-transform: uppercase; margin-bottom: 4px; }
        .a4 .tarjeta .principal { font-size: 14px; font-weight: 700; line-height: 1.25; }
        .a4 .tarjeta .secundario { color: var(--suave); font-size: 11.5px; }
        .a4 .cuerpo { display: grid; grid-template-columns: minmax(0, 1fr) 74mm; gap: 8mm; align-items: start; }
        .a4 table.desglose { width: 100%; border-collapse: collapse; }
        .a4 table.desglose th {
            font-size: 10px; letter-spacing: .14em; text-transform: uppercase; color: var(--suave);
            text-align: left !important; padding: 6px 8px; border-bottom: 2px solid var(--tinta);
        }
        .a4 table.desglose th.der { text-align: right !important; }
        .a4 table.desglose td { padding: 7px 8px; border-bottom: 1px solid var(--linea); }
        .a4 table.desglose .der { text-align: right; }
        .a4 .resumen { border-radius: 12px; overflow: hidden; border: 1px solid var(--linea); }
        .a4 .resumen .arriba { background: var(--tinta); color: #fff; padding: 12px 14px; }
        .a4 .resumen .arriba .rotulo { font-size: 10px; letter-spacing: .18em; opacity: .75; text-transform: uppercase; }
        .a4 .resumen .arriba .valor { font-size: 26px; font-weight: 800; line-height: 1.15; }
        .a4 .resumen .letras { padding: 8px 14px; background: var(--acento-claro); color: #1e3a8a; font-size: 11px; font-style: italic; }
        .a4 .resumen .linea { display: flex; justify-content: space-between; padding: 7px 14px; border-top: 1px solid var(--linea); }
        .a4 .resumen .linea strong { font-size: 13.5px; }
        .a4 .subtitulo { font-size: 10px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; color: var(--suave); margin: 7mm 0 2mm; }
        .a4 table.cuotas { width: 100%; border-collapse: collapse; font-size: 11.5px; }
        .a4 table.cuotas th { background: #f1f5f9; color: #334155; font-weight: 600; padding: 5px 8px; text-align: right !important; white-space: nowrap; }
        .a4 table.cuotas th.izq { text-align: left !important; }
        .a4 table.cuotas td { padding: 5px 8px; border-bottom: 1px solid var(--linea); text-align: right; }
        .a4 table.cuotas .izq { text-align: left; }
        .a4 .chip { display: inline-block; padding: 1px 8px; border-radius: 99px; font-size: 10.5px; font-weight: 600; background: #f1f5f9; color: #334155; }
        .a4 .chip.Pagada { background: #dcfce7; color: #166534; }
        .a4 .chip.Parcial { background: #fef9c3; color: #854d0e; }
        .a4 .chip.Vencida { background: #fee2e2; color: #991b1b; }
        .a4 .firmas { display: grid; grid-template-columns: 1fr 1fr; gap: 20mm; margin: 16mm 0 0; text-align: center; }
        .a4 .firmas div { border-top: 1px solid var(--tinta); padding-top: 4px; font-size: 11px; color: var(--suave); }
        .a4 .pie {
            margin-top: 9mm; padding-top: 3mm; border-top: 1px solid var(--linea);
            display: flex; justify-content: space-between; gap: 12px; color: var(--suave); font-size: 10.5px;
        }
        .a4 .codigo { font-family: "Courier New", monospace; font-weight: 700; color: var(--tinta); letter-spacing: .08em; }

        @media screen and (max-width: 860px) {
            .a4 { width: auto; min-height: 0; margin: 10px; }
            .a4 .contenido { padding: 16px 16px 0; }
            .a4 .cabecera, .a4 .pie { flex-direction: column; }
            .a4 .doc { text-align: left; }
            .a4 .tarjetas, .a4 .cuerpo { grid-template-columns: 1fr; }
            .a4 .cuotas-envoltura { overflow-x: auto; }
            .ticket { max-width: calc(100% - 20px); }
            .barra-acciones { padding: 8px 12px; }
        }
        @media print {
            body { background: #fff !important; margin: 0 !important; }
            .no-print { display: none !important; }
            .hoja { box-shadow: none !important; margin: 0 !important; }
            .ticket { width: 76mm !important; padding: 2mm !important; }
            .a4 { width: 100% !important; min-height: 0 !important; }
            @page {
                size: <?= $esPOS ? "80mm auto" : "A4 portrait" ?>;
                margin: <?= $esPOS ? "2mm" : "8mm" ?>;
            }
        }
    </style>
</head>
<body>

    <div class="barra-acciones no-print d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="fw-bold"><i class="fa-solid fa-receipt text-info me-1"></i> Recibo #<?= $e($recibo['numero_recibo']) ?></span>
            <div class="btn-group btn-group-sm ms-2">
                <a href="?id=<?= $id_recibo ?>&formato=POS80" class="btn <?= $esPOS ? 'btn-info fw-bold' : 'btn-outline-light' ?>">Ticket 80mm</a>
                <a href="?id=<?= $id_recibo ?>&formato=A4" class="btn <?= !$esPOS ? 'btn-info fw-bold' : 'btn-outline-light' ?>">Hoja A4</a>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-success btn-sm fw-bold" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Imprimir
            </button>
            <a href="<?= $e($urlWhatsApp) ?>" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm text-white">
                <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
            </a>
            <button type="button" class="btn btn-secondary btn-sm" onclick="window.close()">Cerrar</button>
        </div>
    </div>

<?php if ($esPOS): ?>
    <div class="hoja ticket">
        <?php if ($anulado): ?><div class="marca-anulado"><span>ANULADO</span></div><?php endif; ?>

        <div class="encabezado">
            <div class="logo"><i class="fas fa-landmark"></i></div>
            <div class="empresa"><?= $e($empresa['nombre']) ?></div>
            <div class="lema"><?= $e($empresa['lema']) ?></div>
            <div><?= $e($empresa['direccion']) ?></div>
            <?php if ($empresa['telefono'] || $empresa['rnc']): ?>
                <div>
                    <?= $empresa['telefono'] ? 'Tel. ' . $e($empresa['telefono']) : '' ?>
                    <?= $empresa['telefono'] && $empresa['rnc'] ? ' · ' : '' ?>
                    <?= $empresa['rnc'] ? 'RNC ' . $e($empresa['rnc']) : '' ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="banda">
            <span class="titulo">RECIBO DE PAGO</span>
            <span class="numero">Nº <?= $e($recibo['numero_recibo']) ?></span>
        </div>

        <div class="fila"><span>Fecha</span><span><?= $fechaRecibo ?><?= $horaRecibo ? ' · ' . $horaRecibo : '' ?></span></div>
        <div class="fila"><span>Préstamo</span><span>#<?= $e($recibo['numero_prestamo']) ?></span></div>
        <div class="fila"><span>Concepto</span><span><?= $e($recibo['tipo_pago']) ?></span></div>
        <div class="fila"><span>Forma de pago</span><span><?= $e($recibo['forma_pago']) ?></span></div>

        <div class="separador"></div>
        <div class="seccion">Cliente</div>
        <div class="cliente-nombre"><?= $e($recibo['cliente']) ?></div>
        <div>Doc.: <?= $e($documento) ?></div>

        <div class="separador"></div>
        <div class="seccion">Aplicado a</div>
        <?php foreach ($conceptos as $nombre => $valor): ?>
            <div class="fila"><span><?= $nombre ?></span><span class="monto"><?= $dinero($valor) ?></span></div>
        <?php endforeach; ?>

        <div class="total">
            <div class="etiqueta">TOTAL PAGADO</div>
            <div class="valor monto"><?= $dinero($recibo['monto_recibo']) ?></div>
        </div>
        <div class="letras"><?= $e($montoLetras) ?></div>

        <div class="separador"></div>
        <div class="fila saldo"><span>Balance pendiente</span><span class="monto"><?= $dinero($recibo['balance_posterior']) ?></span></div>
        <?php if ($saldado && !$anulado): ?>
            <div class="sello-saldado">PRÉSTAMO SALDADO</div>
        <?php endif; ?>

        <?php if (!empty($detalles)): ?>
            <div class="separador"></div>
            <div class="seccion">Cuotas</div>
            <table class="cuotas">
                <thead><tr><th>Nº</th><th>Vence</th><th class="der">Aplicado</th></tr></thead>
                <tbody>
                <?php foreach ($detalles as $d): ?>
                    <?php $sub = (float) $d['seguro_aplicado'] + (float) ($d['gasto_cierre_aplicado'] ?? 0) + (float) $d['mora_aplicada'] + (float) $d['interes_aplicado'] + (float) $d['capital_aplicado']; ?>
                    <tr>
                        <td><?= (int) $d['numero_cuota'] ?><?= $d['estado_cuota'] === 'Pagada' ? ' ✓' : '' ?></td>
                        <td><?= date('d/m/y', strtotime($d['fecha_pago'])) ?></td>
                        <td class="der monto"><?= $dinero($sub) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div class="firma"></div>
        <div class="pie">Recibido por: <?= $e($recibo['cajero'] ?? 'Caja') ?></div>

        <div class="separador"></div>
        <div class="pie">
            <div>Verificación: <span class="codigo"><?= $codigoVerificacion ?></span></div>
            <div>Conserve este recibo como comprobante.</div>
            <div class="fw-bold mt-1" style="color: var(--tinta)">¡Gracias por su pago!</div>
        </div>
    </div>

<?php else: ?>
    <div class="hoja a4">
        <?php if ($anulado): ?><div class="marca-anulado"><span>ANULADO</span></div><?php endif; ?>
        <div class="franja"></div>
        <div class="contenido">
            <div class="cabecera">
                <div class="marca">
                    <div class="logo"><i class="fas fa-landmark"></i></div>
                    <div>
                        <div class="empresa"><?= $e($empresa['nombre']) ?></div>
                        <div class="datos-empresa">
                            <?= $e($empresa['lema']) ?><br>
                            <?= $e($empresa['direccion']) ?>
                            <?php if ($empresa['telefono']): ?><br>Tel. <?= $e($empresa['telefono']) ?><?php endif; ?>
                            <?php if ($empresa['rnc']): ?> · RNC <?= $e($empresa['rnc']) ?><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="doc">
                    <div class="tipo">Recibo de pago</div>
                    <div class="numero">Nº <?= $e($recibo['numero_recibo']) ?></div>
                    <div class="fecha"><?= $fechaRecibo ?><?= $horaRecibo ? ' · ' . $horaRecibo : '' ?></div>
                    <span class="estado <?= $anulado ? 'anulado' : '' ?>"><?= $anulado ? 'ANULADO' : 'PAGO REGISTRADO' ?></span>
                </div>
            </div>

            <div class="tarjetas">
                <div class="tarjeta">
                    <div class="rotulo">Cliente</div>
                    <div class="principal"><?= $e($recibo['cliente']) ?></div>
                    <div class="secundario">Doc. <?= $e($documento) ?><?= $recibo['telefono_cliente'] ? ' · Tel. ' . $e($recibo['telefono_cliente']) : '' ?></div>
                    <?php if (!empty($recibo['direccion'])): ?><div class="secundario"><?= $e($recibo['direccion']) ?></div><?php endif; ?>
                </div>
                <div class="tarjeta">
                    <div class="rotulo">Préstamo</div>
                    <div class="principal">#<?= $e($recibo['numero_prestamo']) ?></div>
                    <div class="secundario">Monto original <?= $dinero($recibo['monto_prestado']) ?></div>
                </div>
                <div class="tarjeta">
                    <div class="rotulo">Pago</div>
                    <div class="principal"><?= $e($recibo['tipo_pago']) ?></div>
                    <div class="secundario"><?= $e($recibo['forma_pago']) ?> · Cajero: <?= $e($recibo['cajero'] ?? 'Sistema') ?></div>
                </div>
            </div>

            <div class="cuerpo">
                <div>
                    <table class="desglose">
                        <thead><tr><th>Concepto</th><th class="der">Monto</th></tr></thead>
                        <tbody>
                        <?php foreach ($conceptos as $nombre => $valor): ?>
                            <tr><td><?= $nombre ?></td><td class="der monto"><?= $dinero($valor) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                </div>

                <div class="resumen">
                    <div class="arriba">
                        <div class="rotulo">Total pagado</div>
                        <div class="valor monto"><?= $dinero($recibo['monto_recibo']) ?></div>
                    </div>
                    <div class="letras"><?= $e($montoLetras) ?></div>
                    <div class="linea"><span>Balance pendiente</span><strong class="monto"><?= $dinero($recibo['balance_posterior']) ?></strong></div>
                    <?php if ($saldado && !$anulado): ?>
                        <div class="linea" style="background:#dcfce7;color:#166534"><span>Estado del préstamo</span><strong>Saldado</strong></div>
                    <?php endif; ?>
                </div>
            </div>

                    <?php if (!empty($detalles)): ?>
                        <div class="subtitulo">Detalle por cuota</div>
                        <div class="cuotas-envoltura">
                            <table class="cuotas">
                                <thead>
                                    <tr>
                                        <th class="izq">Cuota</th><th class="izq">Vence</th>
                                        <th>Seguro</th><th>G. cierre</th><th>Mora</th><th>Interés</th><th>Capital</th>
                                        <th class="izq">Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($detalles as $d): ?>
                                    <tr>
                                        <td class="izq"><strong>#<?= (int) $d['numero_cuota'] ?></strong></td>
                                        <td class="izq"><?= date('d/m/Y', strtotime($d['fecha_pago'])) ?></td>
                                        <td class="monto"><?= number_format((float) $d['seguro_aplicado'], 2) ?></td>
                                        <td class="monto"><?= number_format((float) ($d['gasto_cierre_aplicado'] ?? 0), 2) ?></td>
                                        <td class="monto"><?= number_format((float) $d['mora_aplicada'], 2) ?></td>
                                        <td class="monto"><?= number_format((float) $d['interes_aplicado'], 2) ?></td>
                                        <td class="monto"><?= number_format((float) $d['capital_aplicado'], 2) ?></td>
                                        <td class="izq"><span class="chip <?= $e($d['estado_cuota']) ?>"><?= $e($d['estado_cuota']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

            <div class="firmas">
                <div>Recibido por: <?= $e($recibo['cajero'] ?? 'Caja') ?></div>
                <div>Firma del cliente</div>
            </div>

            <div class="pie">
                <span>Código de verificación: <span class="codigo"><?= $codigoVerificacion ?></span></span>
                <span>Este documento es su comprobante de pago. Gracias por su puntualidad.</span>
            </div>
        </div>
    </div>
<?php endif; ?>

    <?php if ($autoPrint): ?>
    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
    <?php endif; ?>
</body>
</html>
