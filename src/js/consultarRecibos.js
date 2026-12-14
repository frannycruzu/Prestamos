let dtRecibos = null;
let dtCuotasReciboDetalle = null;

$(document).ready(function () {
  // Inicializar DataTable principal de Recibos
  dtRecibos = $("#dtRecibos").DataTable({
    dom: "rtip", // Sin buscador nativo; usamos #buscadorRecibos con search().draw()
    pageLength: 15,
    language: {
      emptyTable: "No hay recibos para los filtros seleccionados.",
      zeroRecords: "No se encontraron recibos con ese criterio.",
      info: "Mostrando _START_ a _END_ de _TOTAL_ recibos",
      infoEmpty: "Sin recibos",
      infoFiltered: "(filtrado de _MAX_)",
      paginate: { previous: "Anterior", next: "Siguiente" },
    },
    order: [[0, "desc"]],
    columns: [
      {
        data: "numero_recibo",
        className: "fw-bold",
        render: (d) => `#${d}`,
      },
      { data: "fecha", render: (d) => formatoFecha(d) },
      {
        data: "numero_prestamo",
        className: "text-center",

        render: (d) => `<span class="badge bg-light text-dark border">#${escaparHtml(d)}</span>`,
      },
      {
        data: null,
        render: (d, t, row) =>
          `<div><strong>${escaparHtml(row.cliente)}</strong></div><small class="text-muted">${escaparHtml(row.numero_documento)}</small>`,
      },
      { data: "tipo_pago", render: $.fn.dataTable.render.text() },
      { data: "forma_pago", render: $.fn.dataTable.render.text() },
      {
        data: "monto_recibo",
        className: "text-end fw-bold text-success",
        render: (d) => formatearMoneda(d),
      },
      {
        data: "balance_posterior",
        className: "text-end fw-semibold",
        render: (d) => formatearMoneda(d),
      },
      {
        data: "estado",
        className: "text-center",
        render: (est) =>
          parseInt(est) === 1
            ? `<span class="badge bg-success">Válido</span>`
            : `<span class="badge bg-danger">Anulado</span>`,
      },
      {
        data: null,
        orderable: false,
        className: "text-center text-nowrap",
        render: (d, t, row) => `
          <button type="button" class="btn btn-outline-info btn-xs py-0 px-2 btn-ver-detalle-recibo" title="Ver Desglose">
              <i class="fa-solid fa-eye"></i>
          </button>
          <a href="imprimir_recibo.php?id=${row.id_recibo}&formato=POS80&autoprint=1" target="_blank" class="btn btn-outline-dark btn-xs py-0 px-2" title="Imprimir POS 80mm">
              <i class="fa-solid fa-print"></i>
          </a>
          <a href="imprimir_recibo.php?id=${row.id_recibo}&formato=A4&autoprint=1" target="_blank" class="btn btn-outline-primary btn-xs py-0 px-2" title="Imprimir A4">
              <i class="fa-solid fa-file-pdf"></i>
          </a>
        `,
      },
    ],
    createdRow: function (row, data) {
      $(row).attr("title", "Doble clic para ver el desglose del recibo");
      if (parseInt(data.estado) === 0) {
        $(row).addClass("table-secondary text-muted");
      }
    },
    drawCallback: function () {
      recalcularKPIsVisibles();
    },
  });

  // Inicializar DataTable del modal de detalle de cuotas del recibo
  dtCuotasReciboDetalle = $("#dtCuotasReciboDetalle").DataTable({
    dom: "rt",
    paging: false,
    ordering: false,
    language: {
      emptyTable: "Este recibo corresponde a un Abono a Capital directo (no afecta cuotas individuales).",
    },
    columns: [
      { data: "numero_cuota", className: "text-center fw-bold" },
      { data: "fecha_pago", render: (d) => formatoFecha(d) },
      { data: "seguro_aplicado", className: "text-end", render: (d) => formatearMoneda(d) },
      { data: "gasto_cierre_aplicado", className: "text-end", render: (d) => formatearMoneda(d) },
      { data: "mora_aplicada", className: "text-end text-danger", render: (d) => formatearMoneda(d) },
      { data: "interes_aplicado", className: "text-end", render: (d) => formatearMoneda(d) },
      { data: "capital_aplicado", className: "text-end text-primary fw-semibold", render: (d) => formatearMoneda(d) },
      {
        data: "estado_cuota",
        className: "text-center",
        render: (est) => {
          const cls = est === "Pagada" ? "bg-success" : est === "Parcial" ? "bg-warning text-dark" : "bg-danger";
          return `<span class="badge ${cls}">${est}</span>`;
        },
      },
    ],
  });

  // Recalcular tarjetas KPI según los recibos válidos visibles tras buscar/filtrar
  function recalcularKPIsVisibles() {
    if (!dtRecibos) return;
    let totalRecaudado = 0;
    let totalCapital = 0;
    let totalInteresOtros = 0;
    let totalMora = 0;

    dtRecibos.rows({ search: "applied" }).data().each(function (r) {
      if (parseInt(r.estado) !== 1) return; // Ignorar recibos anulados
      totalRecaudado += parseFloat(r.monto_recibo || 0);
      totalCapital += parseFloat(r.total_capital || 0);
      totalInteresOtros +=
        parseFloat(r.total_interes || 0) +
        parseFloat(r.total_seguro || 0) +
        parseFloat(r.total_gasto_cierre || 0);
      totalMora += parseFloat(r.total_mora || 0);
    });

    $("#kpiTotalRecaudado").text(formatearMoneda(totalRecaudado));
    $("#kpiTotalCapital").text(formatearMoneda(totalCapital));
    $("#kpiTotalInteresOtros").text(formatearMoneda(totalInteresOtros));
    $("#kpiTotalMora").text(formatearMoneda(totalMora));
  }

  // Cargar datos desde el servidor
  function cargarRecibos() {
    $.post(
      "../ajax/Recibos.php",
      {
        consultarTodosRecibos: 1,
        fecha_desde: $("#filtroFechaDesde").val(),
        fecha_hasta: $("#filtroFechaHasta").val(),
        estado: $("#filtroEstadoRecibo").val(),
      },
      function (res) {
        if (res.status !== "ok") return;
        dtRecibos.clear().rows.add(res.data).search($("#buscadorRecibos").val()).draw();
      },
      "json"
    );
  }

  // Buscador personalizado con search().draw()
  $("#buscadorRecibos").on("keyup input", function () {
    if (dtRecibos) {
      dtRecibos.search($(this).val()).draw();
    }
  });

  $("#btnFiltrarRecibos").on("click", cargarRecibos);

  $("#btnLimpiarFiltrosRecibos").on("click", function () {
    $("#filtroFechaDesde").val("");
    $("#filtroFechaHasta").val("");
    $("#filtroEstadoRecibo").val("1");
    $("#buscadorRecibos").val("");
    cargarRecibos();
  });

  // Abrir detalle del recibo
  function abrirModalDetalleRecibo(recibo) {
    $("#det_numero_recibo").text(recibo.numero_recibo);
    $("#det_cliente").text(recibo.cliente);
    $("#det_cedula").text(recibo.numero_documento);
    $("#det_prestamo").text(recibo.numero_prestamo);
    $("#det_cajero").text(recibo.cajero || "Sistema");
    $("#det_fecha").text(formatoFecha(recibo.fecha));
    $("#det_tipo_pago").text(recibo.tipo_pago);
    $("#det_forma_pago").text(recibo.forma_pago);
    $("#det_monto_total").text(formatearMoneda(recibo.monto_recibo));

    $("#det_seguro").text(formatearMoneda(recibo.total_seguro));
    $("#det_gasto_cierre").text(formatearMoneda(recibo.total_gasto_cierre));
    $("#det_mora").text(formatearMoneda(recibo.total_mora));
    $("#det_interes").text(formatearMoneda(recibo.total_interes));
    $("#det_capital").text(formatearMoneda(recibo.total_capital));

    $("#btnReimprimirPOS").attr("href", `imprimir_recibo.php?id=${recibo.id_recibo}&formato=POS80`);
    $("#btnReimprimirA4").attr("href", `imprimir_recibo.php?id=${recibo.id_recibo}&formato=A4`);

    dtCuotasReciboDetalle.clear().draw();
    bootstrap.Modal.getOrCreateInstance("#modalDetalleRecibo").show();

    $.post(
      "../ajax/Recibos.php",
      { obtenerDetalleRecibo: 1, id_recibo: recibo.id_recibo },
      function (res) {
        if (res.status === "ok") {
          dtCuotasReciboDetalle.clear().rows.add(res.data).draw();
        }
      },
      "json"
    );
  }

  $("#dtRecibos tbody").on("dblclick", "tr", function () {
    const data = dtRecibos.row(this).data();
    if (data) abrirModalDetalleRecibo(data);
  });

  $("#dtRecibos tbody").on("click", ".btn-ver-detalle-recibo", function (e) {
    e.stopPropagation();
    const data = dtRecibos.row($(this).closest("tr")).data();
    if (data) abrirModalDetalleRecibo(data);
  });

  // Carga inicial
  cargarRecibos();
});