// Pantalla de Renovaciones: préstamos activos para renovar e historial
$(function () {
  const URL_AJAX = "../ajax/Renovaciones.php";
  let elegibles = [];

  const idioma = (cosa) => ({
    emptyTable: `No hay ${cosa}.`,
    zeroRecords: "No se encontraron resultados con ese criterio.",
    info: "Mostrando _START_ a _END_ de _TOTAL_",
    infoEmpty: "Sin registros",
    infoFiltered: "(filtrado de _MAX_)",
    lengthMenu: "Mostrar _MENU_",
    paginate: { first: "«", previous: "‹", next: "›", last: "»" },
  });

  const moneda = (d, t) => (t === "display" ? formatearMoneda(d) : Number(d) || 0);
  const avance = (f) => {
    const total = Number(f.total_cuotas) || 0;
    return total > 0 ? Math.round(((Number(f.cuotas_pagadas) || 0) / total) * 100) : 0;
  };
  const numeroPrestamo = (n, id) => escaparHtml(n || id);

  // ----------------------------------------------------------------- Elegibles
  const tablaElegibles = $("#tablaElegibles").DataTable({
    data: [],
    autoWidth: false,
    order: [[1, "asc"]],
    pageLength: 25,
    layout: { topStart: "pageLength", topEnd: null, bottomStart: "info", bottomEnd: "paging" },
    language: idioma("préstamos activos"),
    columns: [
      {
        data: "numero_prestamo",
        render: (d, t, f) => (t === "display"
          ? `<span class="badge bg-light text-dark border">#${numeroPrestamo(d, f.id_prestamos)}</span>`
          : d || f.id_prestamos),
      },
      {
        data: "cliente",
        render: (d, t, f) => (t === "display"
          ? `<div class="fw-semibold">${escaparHtml(d)}</div><small class="text-muted">${escaparHtml(f.numero_documento)} · ${escaparHtml(f.tipo_prestamo || "")}</small>`
          : `${d} ${f.numero_documento} ${f.numero_prestamo || f.id_prestamos}`),
      },
      { data: "monto", className: "text-end", render: moneda },
      { data: "capital_pendiente", className: "text-end", render: moneda },
      {
        data: null,
        render: function (d, t, f) {
          const pct = avance(f);
          if (t !== "display") return pct;
          const color = pct >= 75 ? "bg-success" : pct >= 50 ? "bg-info" : pct >= 25 ? "bg-warning" : "bg-secondary";
          return `<div class="d-flex align-items-center gap-2" style="min-width:140px">
              <div class="progress flex-grow-1" style="height:8px" role="progressbar" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar ${color}" style="width:${pct}%"></div>
              </div>
              <small class="text-muted text-nowrap">${f.cuotas_pagadas}/${f.total_cuotas}</small>
            </div>`;
        },
      },
      {
        data: "cuotas_vencidas",
        className: "text-center",
        render: function (d, t) {
          const n = Number(d) || 0;
          if (t !== "display") return n;
          return n > 0
            ? `<span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">${n} cuota${n > 1 ? "s" : ""} atrasada${n > 1 ? "s" : ""}</span>`
            : '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Al día</span>';
        },
      },
      { data: "saldo_renovar", className: "text-end fw-bold text-primary", render: moneda },
      {
        data: null,
        orderable: false,
        className: "text-end",
        render: (d, t, f) => `<div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-outline-secondary btn-liquidacion" data-id="${f.id_prestamos}" title="Ver liquidación">
              <i class="fas fa-file-invoice-dollar"></i></button>
            <a class="btn btn-primary" href="aperturaPrestamo.php?renovar=${encodeURIComponent(f.id_prestamos)}" title="Renovar">
              <i class="fas fa-sync-alt me-1"></i>Renovar</a>
          </div>`,
      },
    ],
  });

  $.fn.dataTable.ext.search.push(function (settings, _d, _i, fila) {
    const nodo = new $.fn.dataTable.Api(settings).table().node();
    if (!nodo || nodo.id !== "tablaElegibles") return true;
    const situacion = $("#filtroAtraso").val();
    const minimo = Number($("#filtroAvance").val()) || 0;
    const vencidas = Number(fila.cuotas_vencidas) || 0;
    if (situacion === "al_dia" && vencidas > 0) return false;
    if (situacion === "atraso" && vencidas === 0) return false;
    return avance(fila) >= minimo;
  });

  let temporizador;
  $("#filtroRenovacion").on("input", function () {
    clearTimeout(temporizador);
    const v = this.value;
    temporizador = setTimeout(() => tablaElegibles.search(v).draw(), 200);
  });
  $("#filtroAtraso, #filtroAvance").on("change", () => tablaElegibles.draw());
  $("#btnLimpiarRenovacion").on("click", function () {
    $("#filtroRenovacion, #filtroAtraso").val("");
    $("#filtroAvance").val("0");
    tablaElegibles.search("").draw();
  });

  function cargarElegibles() {
    $.getJSON(URL_AJAX, { accion: "elegibles" })
      .done(function (r) {
        elegibles = r.data || [];
        tablaElegibles.clear().rows.add(elegibles).draw();
        $("#kpi_activos").text(elegibles.length);
        $("#kpi_al_dia").text(elegibles.filter((f) => !(Number(f.cuotas_vencidas) > 0)).length);
      })
      .fail(function (xhr) {
        if (xhr.status !== 401) showMessage("Error", "No se pudieron cargar los préstamos activos.", "error");
      });
  }

  // ----------------------------------------------------------------- Historial
  const tablaHistorial = $("#tablaHistorial").DataTable({
    data: [],
    autoWidth: false,
    order: [[0, "desc"]],
    pageLength: 25,
    layout: { topStart: "pageLength", topEnd: "search", bottomStart: "info", bottomEnd: "paging" },
    language: Object.assign(idioma("renovaciones registradas"), { search: "Buscar:" }),
    columns: [
      { data: "fecha_apertura", render: (d, t) => (t === "display" ? formatoFecha(d) : d) },
      {
        data: "cliente",
        render: (d, t, f) => (t === "display"
          ? `<div class="fw-semibold">${escaparHtml(d)}</div><small class="text-muted">${escaparHtml(f.numero_documento)}</small>`
          : `${d} ${f.numero_documento}`),
      },
      {
        data: "numero_anterior",
        className: "text-center",
        render: (d, t, f) => `<span class="badge bg-warning-subtle text-warning-emphasis border">#${numeroPrestamo(d, f.id_anterior)}</span>`,
      },
      {
        data: "numero_nuevo",
        className: "text-center",
        render: (d, t, f) => `<a class="badge bg-primary-subtle text-primary-emphasis border text-decoration-none" href="../Caja/cobrosPrestamos.php?prestamo_id=${encodeURIComponent(f.id_nuevo)}">#${numeroPrestamo(d, f.id_nuevo)}</a>`,
      },
      { data: "monto_renovado", className: "text-end", render: moneda },
      { data: "monto_nuevo", className: "text-end fw-semibold", render: moneda },
      { data: "desembolso", className: "text-end text-success", render: moneda },
      { data: "usuario", defaultContent: "", render: (d) => escaparHtml(d || "") },
    ],
  });

  function cargarHistorial() {
    $.getJSON(URL_AJAX, { accion: "historial" }).done(function (r) {
      const datos = r.data || [];
      tablaHistorial.clear().rows.add(datos).draw();
      const mes = fechaISO(new Date()).slice(0, 7);
      const delMes = datos.filter((f) => String(f.fecha_apertura).slice(0, 7) === mes);
      $("#kpi_mes").text(delMes.length);
      $("#kpi_monto_mes").text(formatearMoneda(delMes.reduce((s, f) => s + (Number(f.monto_renovado) || 0), 0)));
    });
  }

  $('button[data-bs-toggle="tab"]').on("shown.bs.tab", function () {
    $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
  });

  // ----------------------------------------------------------------- Liquidación
  const modalLiquidacion = new bootstrap.Modal(document.getElementById("modalLiquidacion"));

  $("#tablaElegibles").on("click", ".btn-liquidacion", function () {
    const id = $(this).data("id");
    $("#cuerpoLiquidacion").html('<div class="text-center py-4"><span class="spinner-border text-primary"></span></div>');
    $("#btnIrRenovar").attr("href", `aperturaPrestamo.php?renovar=${encodeURIComponent(id)}`);
    modalLiquidacion.show();
    $.getJSON(URL_AJAX, { accion: "liquidacion", id: id })
      .done(function (r) {
        if (!r.estatus) {
          $("#cuerpoLiquidacion").html(`<div class="alert alert-warning mb-0">${escaparHtml(r.mensaje)}</div>`);
          return;
        }
        $("#tituloLiquidacion").html(`<i class="fas fa-file-invoice-dollar me-2"></i>Liquidación del préstamo #${numeroPrestamo(r.prestamo.numero_prestamo, r.prestamo.id_prestamos)}`);
        $("#cuerpoLiquidacion").html(htmlLiquidacion(r));
      })
      .fail(function () {
        $("#cuerpoLiquidacion").html('<div class="alert alert-danger mb-0">No se pudo calcular la liquidación.</div>');
      });
  });

  function htmlLiquidacion(r) {
    const l = r.liquidacion;
    const fila = (texto, valor, clase = "") => valor > 0 || clase
      ? `<tr class="${clase}"><td>${texto}</td><td class="text-end">${formatearMoneda(valor)}</td></tr>` : "";
    return `
      <div class="mb-3">
        <div class="fw-semibold">${escaparHtml(r.cliente.nombres_cliente)} ${escaparHtml(r.cliente.apellidos_clientes)}</div>
        <small class="text-muted">${escaparHtml(r.cliente.numero_documento)} · Corte al ${formatoFecha(l.fecha_corte)}</small>
      </div>
      <table class="table table-sm mb-3">
        <tbody>
          ${fila("Capital pendiente", Number(l.capital), "fw-semibold")}
          ${fila("Interés de cuotas vencidas", Number(l.interes))}
          ${fila("Seguro de cuotas vencidas", Number(l.seguro))}
          ${fila("Gasto de cierre pendiente", Number(l.gasto_cierre))}
          ${fila("Mora acumulada", Number(l.mora))}
        </tbody>
        <tfoot>
          <tr class="table-primary fw-bold"><td>Saldo para renovar</td><td class="text-end">${formatearMoneda(l.total)}</td></tr>
        </tfoot>
      </table>
      <div class="row g-2 small">
        <div class="col-6"><span class="text-muted">Cuotas pendientes:</span> <strong>${l.cuotas_pendientes}</strong></div>
        <div class="col-6"><span class="text-muted">Cuotas atrasadas:</span> <strong class="${l.cuotas_vencidas > 0 ? "text-danger" : ""}">${l.cuotas_vencidas}</strong></div>
        ${l.dias_atraso > 0 ? `<div class="col-12 text-danger"><i class="fas fa-exclamation-circle me-1"></i>${l.dias_atraso} día(s) de atraso</div>` : ""}
      </div>
      <div class="alert alert-info small mt-3 mb-0">
        <i class="fas fa-info-circle me-1"></i>El interés de las cuotas que todavía no vencen <strong>no se cobra</strong>.
        El nuevo préstamo debe ser de al menos <strong>${formatearMoneda(l.total)}</strong>; lo que pase de esa cantidad se le entrega al cliente.
      </div>`;
  }

  cargarElegibles();
  cargarHistorial();
});
