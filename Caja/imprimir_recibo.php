<?php
require_once __DIR__ . '/../config/auth.php';
requerirSesionPagina();

require_once '../config/conexion.php';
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

// Preparar enlace de WhatsApp con teléfono dominicano (1 + 10 dígitos)
$telRaw = preg_replace('/\D/', '', $recibo['telefono_cliente'] ?? '');
if (strlen($telRaw) === 10) {
    $telRaw = '1' . $telRaw;
}

$textoWhatsApp = "Hola *{$recibo['cliente']}*, le confirmamos su recibo de pago en *CrediGest*:\n"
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
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <?php
    $tituloPagina = 'Recibo #' . $recibo['numero_recibo'] . ' | CrediGest';
    include "../head.php";
    ?>
    <style>
        body {
            background-color: #e9ecef;
            font-family: <?= $esPOS ? "'Courier New', Courier, monospace" : "'Segoe UI', Arial, sans-serif" ?>;
            color: #111;
        }
        .barra-acciones {
            background: #212529;
            color: #fff;
            padding: 10px 20px;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .hoja-recibo {
            background: #fff;
            margin: 20px auto;
            box-shadow: 0 0 12px rgba(0,0,0,0.15);
            <?= $esPOS
                ? "width: 80mm; padding: 12px 10px; font-size: 12px; line-height: 1.35;"
                : "width: 210mm; min-height: 148mm; padding: 18mm 16mm; font-size: 13px;" ?>
        }
        .linea-punteada {
            border-top: 1px dashed #333;
            margin: 8px 0;
        }
        .sello-anulado {
            border: 3px solid #dc3545;
            color: #dc3545;
            font-weight: bold;
            text-align: center;
            padding: 4px;
            margin: 8px 0;
            letter-spacing: 2px;
        }
        /* En pantallas pequeñas la hoja A4 se adapta al ancho disponible */
        @media screen and (max-width: 860px) {
            .hoja-recibo {
                <?= $esPOS ? "max-width: calc(100% - 20px);" : "width: auto; min-height: 0; margin: 10px; padding: 16px;" ?>
            }
            .hoja-recibo .table td,
            .hoja-recibo .table th {
                white-space: normal;
            }
            .barra-acciones {
                padding: 8px 12px;
            }
        }
        @media print {
            body {
                background: #fff !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .hoja-recibo {
                box-shadow: none !important;
                margin: 0 !important;
                width: <?= $esPOS ? "76mm" : "100%" ?> !important;
                padding: <?= $esPOS ? "2mm" : "5mm" ?> !important;
            }
            @page {
                size: <?= $esPOS ? "80mm auto" : "A4 portrait" ?>;
                margin: <?= $esPOS ? "2mm" : "10mm" ?>;
            }
        }
    </style>
</head>
<body>

    <!-- BARRA DE HERRAMIENTAS (NO SE IMPRIME) -->
    <div class="barra-acciones no-print d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="fw-bold"><i class="fa-solid fa-receipt text-info me-1"></i> Recibo #<?= htmlspecialchars($recibo['numero_recibo']) ?></span>
            <div class="btn-group btn-group-sm ms-2">
                <a href="?id=<?= $id_recibo ?>&formato=POS80" class="btn <?= $esPOS ? 'btn-info fw-bold' : 'btn-outline-light' ?>">
                    POS 80mm
                </a>
                <a href="?id=<?= $id_recibo ?>&formato=A4" class="btn <?= !$esPOS ? 'btn-info fw-bold' : 'btn-outline-light' ?>">
                    Hoja A4
                </a>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-success btn-sm fw-bold" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Imprimir
            </button>
            <a href="<?= htmlspecialchars($urlWhatsApp) ?>" target="_blank" class="btn btn-outline-success btn-sm text-white">
                <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
            </a>
            <?php if (!empty($recibo['correo'])): ?>
                <!-- <button type="button" class="btn btn-outline-warning btn-sm" id="btnEnviarCorreoRecibo" data-id="<?= $id_recibo ?>">
                    <i class="fa-solid fa-envelope me-1"></i> Enviar Correo
                </button> -->
            <?php endif; ?>
            <button type="button" class="btn btn-secondary btn-sm" onclick="window.close()">
                Cerrar
            </button>
        </div>
    </div>

    <!-- CONTENIDO DEL RECIBO -->
    <div class="hoja-recibo">

        <?php if ((int)$recibo['estado'] === 0): ?>
            <div class="sello-anulado">*** RECIBO ANULADO ***</div>
        <?php endif; ?>

        <?php if ($esPOS): ?>
            <!-- ==================== DISEÑO TICKET POS 80MM ==================== -->
            <div class="text-center">
                <div class="fw-bold fs-6">CREDIGEST</div>
                <div>Gestión de Préstamos y Créditos</div>
                <div>Santiago, República Dominicana</div>
            </div>

            <div class="linea-punteada"></div>

            <div><strong>RECIBO #:</strong> <?= htmlspecialchars($recibo['numero_recibo']) ?></div>
            <div><strong>FECHA:</strong> <?= date('d/m/Y', strtotime($recibo['fecha'])) ?></div>
            <div><strong>PRÉSTAMO #:</strong> <?= htmlspecialchars($recibo['numero_prestamo']) ?></div>
            <div><strong>CLIENTE:</strong> <?= htmlspecialchars($recibo['cliente']) ?></div>
            <div><strong>CÉDULA:</strong> <?= htmlspecialchars($recibo['numero_documento']) ?></div>
            <div><strong>CONCEPTO:</strong> <?= htmlspecialchars($recibo['tipo_pago']) ?></div>
            <div><strong>FORMA PAGO:</strong> <?= htmlspecialchars($recibo['forma_pago']) ?></div>

            <div class="linea-punteada"></div>

            <div class="fw-bold mb-1">DESGLOSE DEL PAGO</div>
            <div class="d-flex justify-content-between">
                <span>1. Seguro:</span>
                <span>RD$ <?= number_format((float)$recibo['total_seguro'], 2) ?></span>
            </div>
            <div class="d-flex justify-content-between">
                <span>2. Gasto Cierre:</span>
                <span>RD$ <?= number_format((float)($recibo['total_gasto_cierre'] ?? 0), 2) ?></span>
            </div>
            <div class="d-flex justify-content-between">
                <span>3. Mora:</span>
                <span>RD$ <?= number_format((float)$recibo['total_mora'], 2) ?></span>
            </div>
            <div class="d-flex justify-content-between">
                <span>4. Interés:</span>
                <span>RD$ <?= number_format((float)$recibo['total_interes'], 2) ?></span>
            </div>
            <div class="d-flex justify-content-between">
                <span>5. Capital:</span>
                <span>RD$ <?= number_format((float)$recibo['total_capital'], 2) ?></span>
            </div>

            <div class="linea-punteada"></div>

            <div class="d-flex justify-content-between fw-bold fs-6">
                <span>TOTAL PAGADO:</span>
                <span>RD$ <?= number_format((float)$recibo['monto_recibo'], 2) ?></span>
            </div>
            <div class="d-flex justify-content-between mt-1">
                <span>BALANCE RESTANTE:</span>
                <strong>RD$ <?= number_format((float)$recibo['balance_posterior'], 2) ?></strong>
            </div>

            <?php if (!empty($detalles)): ?>
                <div class="linea-punteada"></div>
                <div class="fw-bold mb-1">CUOTAS AFECTADAS</div>
                <?php foreach ($detalles as $d): ?>
                    <?php $sub = (float)$d['seguro_aplicado'] + (float)($d['gasto_cierre_aplicado'] ?? 0) + (float)$d['mora_aplicada'] + (float)$d['interes_aplicado'] + (float)$d['capital_aplicado']; ?>
                    <div class="d-flex justify-content-between">
                        <span>Cuota #<?= $d['numero_cuota'] ?> (<?= $d['estado_cuota'] ?>)</span>
                        <span>RD$ <?= number_format($sub, 2) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="linea-punteada"></div>
            <div class="text-center mt-2">
                <div>Atendido por: <?= htmlspecialchars($recibo['cajero'] ?? 'Caja') ?></div>
                <div class="mt-2">___________________________</div>
                <div>Firma / Sello</div>
                <div class="mt-2">¡Gracias por su pago!</div>
            </div>

        <?php else: ?>
            <!-- ==================== DISEÑO COMPROBANTE HOJA A4 ==================== -->
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                <div>
                    <h3 class="fw-bold mb-0 text-primary">CREDIGEST</h3>
                    <div class="text-muted small">Sistema de Gestión de Préstamos y Cobros</div>
                    <div class="text-muted small">Santiago de los Caballeros, Rep. Dom.</div>
                </div>
                <div class="text-end">
                    <div class="badge bg-dark fs-6 px-3 py-2 mb-1">RECIBO DE INGRESO #<?= htmlspecialchars($recibo['numero_recibo']) ?></div>
                    <div class="small"><strong>Fecha de Emisión:</strong> <?= date('d/m/Y', strtotime($recibo['fecha'])) ?></div>
                    <div class="small"><strong>Préstamo Asociado:</strong> #<?= htmlspecialchars($recibo['numero_prestamo']) ?></div>
                </div>
            </div>

            <!-- Datos del Cliente y Pago -->
            <div class="row g-3 mb-3">
                <div class="col-7">
                    <div class="border rounded p-2 bg-light h-100">
                        <div class="fw-bold text-uppercase small text-secondary mb-1">Datos del Cliente</div>
                        <div><strong>Nombre:</strong> <?= htmlspecialchars($recibo['cliente']) ?></div>
                        <div><strong>Cédula / Doc.:</strong> <?= htmlspecialchars($recibo['numero_documento']) ?></div>
                        <div><strong>Teléfono:</strong> <?= htmlspecialchars($recibo['telefono_cliente'] ?? 'N/D') ?></div>
                        <div><strong>Dirección:</strong> <?= htmlspecialchars($recibo['direccion'] ?? 'N/D') ?></div>
                    </div>
                </div>
                <div class="col-5">
                    <div class="border rounded p-2 bg-light h-100">
                        <div class="fw-bold text-uppercase small text-secondary mb-1">Información del Pago</div>
                        <div><strong>Tipo de Pago:</strong> <?= htmlspecialchars($recibo['tipo_pago']) ?></div>
                        <div><strong>Forma de Pago:</strong> <?= htmlspecialchars($recibo['forma_pago']) ?></div>
                        <div><strong>Cajero:</strong> <?= htmlspecialchars($recibo['cajero'] ?? 'Sistema') ?></div>
                        <div><strong>Balance Restante:</strong> <span class="text-danger fw-bold">RD$ <?= number_format((float)$recibo['balance_posterior'], 2) ?></span></div>
                    </div>
                </div>
            </div>

            <!-- Tabla Desglose Contable -->
            <table class="table table-sm table-bordered mb-3">
                <thead class="table-light">
                    <tr>
                        <th>Concepto Aplicado</th>
                        <th class="text-end" style="width: 180px;">Monto (RD$)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>1. Seguro</td>
                        <td class="text-end">RD$ <?= number_format((float)$recibo['total_seguro'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>2. Gasto de Cierre Financiado</td>
                        <td class="text-end">RD$ <?= number_format((float)($recibo['total_gasto_cierre'] ?? 0), 2) ?></td>
                    </tr>
                    <tr>
                        <td>3. Mora por Atraso</td>
                        <td class="text-end">RD$ <?= number_format((float)$recibo['total_mora'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>4. Intereses</td>
                        <td class="text-end">RD$ <?= number_format((float)$recibo['total_interes'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>5. Amortización a Capital</td>
                        <td class="text-end">RD$ <?= number_format((float)$recibo['total_capital'], 2) ?></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="table-success fw-bold fs-6">
                        <td>TOTAL RECIBIDO</td>
                        <td class="text-end">RD$ <?= number_format((float)$recibo['monto_recibo'], 2) ?></td>
                    </tr>
                </tfoot>
            </table>

            <!-- Detalle de Cuotas Afectadas -->
            <?php if (!empty($detalles)): ?>
                <h6 class="fw-bold small text-uppercase text-secondary mb-2">Detalle por Cuota Afectada</h6>
                <table class="table table-sm table-bordered small mb-4">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center"># Cuota</th>
                            <th>Vencimiento</th>
                            <th class="text-end">Seguro</th>
                            <th class="text-end">G. Cierre</th>
                            <th class="text-end">Mora</th>
                            <th class="text-end">Interés</th>
                            <th class="text-end">Capital</th>
                            <th class="text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detalles as $d): ?>
                            <tr>
                                <td class="text-center fw-bold"><?= $d['numero_cuota'] ?></td>
                                <td><?= date('d/m/Y', strtotime($d['fecha_pago'])) ?></td>
                                <td class="text-end"><?= number_format((float)$d['seguro_aplicado'], 2) ?></td>
                                <td class="text-end"><?= number_format((float)($d['gasto_cierre_aplicado'] ?? 0), 2) ?></td>
                                <td class="text-end"><?= number_format((float)$d['mora_aplicada'], 2) ?></td>
                                <td class="text-end"><?= number_format((float)$d['interes_aplicado'], 2) ?></td>
                                <td class="text-end"><?= number_format((float)$d['capital_aplicado'], 2) ?></td>
                                <td class="text-center"><?= htmlspecialchars($d['estado_cuota']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <!-- Firmas -->
            <div class="row text-center mt-5 pt-3">
                <div class="col-6">
                    <div class="border-top border-dark mx-4 pt-1 small">Firma del Cajero / Entidad</div>
                </div>
                <div class="col-6">
                    <div class="border-top border-dark mx-4 pt-1 small">Firma del Cliente</div>
                </div>
            </div>
        <?php endif; ?>

    </div>

    <script src="../src/js/jquery-4.1.0.js"></script>
    <script src="../src/js/sweetalert2.all.min.js"></script>
    <script>
        <?php if ($autoPrint): ?>
        window.addEventListener('load', function () {
            window.print();
        });
        <?php endif; ?>

        $('#btnEnviarCorreoRecibo').on('click', function () {
            const idRecibo = $(this).data('id');
            const $btn = $(this).prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Enviando...');

            $.post('../ajax/Recibos.php', { enviarReciboCorreo: 1, id_recibo: idRecibo }, function (res) {
                $btn.prop('disabled', false).html('<i class="fa-solid fa-envelope me-1"></i> Enviar Correo');
                if (res.status === 'ok') {
                    Swal.fire('Enviado', res.message, 'success');
                } else {
                    Swal.fire('Aviso', res.message, 'warning');
                }
            }, 'json').fail(function () {
                $btn.prop('disabled', false).html('<i class="fa-solid fa-envelope me-1"></i> Enviar Correo');
                Swal.fire('Error', 'No se pudo conectar con el servidor de correo.', 'error');
            });
        });
    </script>
</body>
</html>