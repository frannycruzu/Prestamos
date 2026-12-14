let dtPrestamosModal = null;
let dtCuotasCobro = null;
let dtHistorialPagos = null;

$(document).ready(function () {
  let prestamoActual = null;
  let cuotasActuales = [];

  getFormasPago().done(function (resultado) {
    let opciones = '<option value="" selected disabled>Seleccione...</option>';
    resultado.data.forEach(function (item) {
      opciones += `<option value="${escaparHtml(item.id_forma_pago)}">${escaparHtml(item.descripcion)}</option>`;
    });
    $("#formas_pago_id").html(opciones);
  });

  // Inicializar DataTable de Cuotas Pendientes
  dtCuotasCobro = $("#tablaCuotasCobro").DataTable({
    dom: "rt",
    paging: false,
    ordering: false,
    autoWidth: false,
    language: {
      emptyTable:
        "Busque y seleccione un préstamo activo para visualizar sus cuotas.",
      zeroRecords: "¡Este préstamo está completamente saldado!",
    },
    columnDefs: [{ width: "40px", targets: 1 }],
    columns: [
      {
        data: null,
        className: "text-center",
        render: function (data, type, row, meta) {
          const pendSeg = Math.max(
            0,
            parseFloat(row.seguro || 0) - parseFloat(row.seguro_pagado || 0),
          );
          const pendGc = Math.max(
            0,
            parseFloat(row.gasto_cierre || 0) -
            parseFloat(row.gasto_cierre_pagado || 0),
          );
          const pendMor = Math.max(
            0,
            parseFloat(row.mora_acumulada || 0) -
            parseFloat(row.mora_pagada || 0),
          );
          const pendInt = Math.max(
            0,
            parseFloat(row.interes || 0) - parseFloat(row.interes_pagado || 0),
          );
          const pendCap = Math.max(
            0,
            parseFloat(row.capital || 0) - parseFloat(row.capital_pagado || 0),
          );
          const marcado =
            row.estado === "Vencida" || meta.row === 0 ? "checked" : "";

          return `<input class="form-check-input check-cuota" type="checkbox" value="${row.id_prestamo_cuota}"
                    data-seguro="${pendSeg.toFixed(2)}"
                    data-gasto-cierre="${pendGc.toFixed(2)}"
                    data-mora="${pendMor.toFixed(2)}"
                    data-interes="${pendInt.toFixed(2)}"
                    data-capital="${pendCap.toFixed(2)}"
                    data-balance="${parseFloat(row.balance).toFixed(2)}"
                    ${marcado}>`;
        },
      },
      { data: "numero_cuota", className: "text-center fw-bold" },
      { data: "fecha_pago", render: (data) => formatoFecha(data) },
      {
        data: null,
        className: "text-end",
        render: (d, t, row) =>
          formatearMoneda(
            Math.max(
              0,
              parseFloat(row.seguro || 0) - parseFloat(row.seguro_pagado || 0),
            ),
          ),
      },
      {
        data: null,
        className: "text-end",
        render: (d, t, row) =>
          formatearMoneda(
            Math.max(
              0,
              parseFloat(row.gasto_cierre || 0) -
              parseFloat(row.gasto_cierre_pagado || 0),
            ),
          ),
      },
      {
        data: null,
        className: "text-end text-danger",
        render: (d, t, row) =>
          formatearMoneda(
            Math.max(
              0,
              parseFloat(row.mora_acumulada || 0) -
              parseFloat(row.mora_pagada || 0),
            ),
          ),
      },
      {
        data: null,
        className: "text-end",
        render: (d, t, row) =>
          formatearMoneda(
            Math.max(
              0,
              parseFloat(row.interes || 0) -
              parseFloat(row.interes_pagado || 0),
            ),
          ),
      },
      {
        data: null,
        className: "text-end",
        render: (d, t, row) =>
          formatearMoneda(
            Math.max(
              0,
              parseFloat(row.capital || 0) -
              parseFloat(row.capital_pagado || 0),
            ),
          ),
      },
      {
        data: "balance",
        className: "text-end fw-bold",
        render: (d) => formatearMoneda(d),
      },
      {
        data: "estado",
        className: "text-center",
        render: (est) => {
          const cls =
            est === "Vencida"
              ? "bg-danger"
              : est === "Parcial"
                ? "bg-warning text-dark"
                : "bg-secondary";
          return `<span class="badge ${cls}">${est}</span>`;
        },
      },
    ],
    createdRow: function (row, data) {
      if (data.estado === "Vencida") {
        $(row).addClass("table-danger");
      }
    },
  });

  // Inicializar DataTable del Modal de Historial de Pagos
  dtHistorialPagos = $("#tablaHistorialRecibosPrestamo").DataTable({
    dom: "rtip",
    pageLength: 6,
    order: [[0, "desc"]],
    language: {
      emptyTable: "Este préstamo aún no tiene recibos registrados.",
      info: "Mostrando _START_ a _END_ de _TOTAL_ recibos",
      infoEmpty: "Sin recibos",
      paginate: { previous: "Anterior", next: "Siguiente" },
    },
    columns: [
      { data: "numero_recibo", className: "fw-bold", render: (d) => `#${d}` },
      { data: "fecha", render: (d) => formatoFecha(d) },
      { data: "tipo_pago", render: $.fn.dataTable.render.text() },
      { data: "forma_pago", render: $.fn.dataTable.render.text() },
      {
        data: "monto_recibo",
        className: "text-end fw-bold text-success",
        render: (d) => formatearMoneda(d),
      },
      {
        data: "balance_posterior",
        className: "text-end",
        render: (d) => formatearMoneda(d),
      },
      { data: "cajero", render: $.fn.dataTable.render.text() },
    ],
  });

  // Cargar automáticamente si viene ?prestamo_id=X desde el Resumen General
  const idInicial = parseInt($("#prestamo_id_inicial").val() || 0);
  if (idInicial > 0) {
    cargarPrestamoParaCobro(idInicial);
  }

  // 1. Buscador rápido en vivo
  let timerBusqueda;
  $("#buscarPrestamoInput").on("keyup", function () {
    clearTimeout(timerBusqueda);
    const q = $(this).val().trim();
    if (q.length < 1) {
      $("#resultadosBusquedaRapida").hide();
      return;
    }
    timerBusqueda = setTimeout(() => {
      $.post(
        "../ajax/Recibos.php",
        { buscarPrestamosActivos: 1, q: q },
        function (res) {
          if (res.status !== "ok") return;
          let html = "";
          if (res.data.length === 0) {
            html = `<div class="list-group-item small text-muted">No se encontraron préstamos activos.</div>`;
          } else {
            res.data.forEach((p) => {
              html += `
                <button type="button" class="list-group-item list-group-item-action py-2 small btn-elegir-prestamo" data-id="${p.id_prestamos}">
                    <div class="d-flex justify-content-between gap-2">
                        <strong class="text-truncate">#${escaparHtml(p.numero_prestamo)} - ${escaparHtml(p.cliente)}</strong>
                        <span class="text-danger fw-bold text-nowrap">${formatearMoneda(p.capital_pendiente)}</span>
                    </div>
                    <small class="text-muted">Cédula: ${escaparHtml(p.numero_documento)}</small>
                </button>`;
            });
          }
          $("#resultadosBusquedaRapida").html(html).show();
        },
        "json",
      );
    }, 250);
  });

  $(document).on("click", function (e) {
    if (!$(e.target).closest("#resultadosBusquedaRapida, #buscarPrestamoInput").length) {
      $("#resultadosBusquedaRapida").hide();
    }
  });

  $(document).on("click", ".btn-elegir-prestamo", function () {
    const id = $(this).data("id");
    $("#resultadosBusquedaRapida").hide();
    cargarPrestamoParaCobro(id);
  });

  // 2. Modal de Préstamos Activos con DataTables + search().draw() + Doble Clic
  $("#modalListaPrestamosActivos").on("show.bs.modal", function () {
    $("#buscadorModalPrestamos").val("");

    if (!dtPrestamosModal) {
      dtPrestamosModal = $("#dtPrestamosActivosModal").DataTable({
        dom: "rtip",
        pageLength: 8,
        order: [[0, "desc"]],
        autoWidth: false,

        language: {
          emptyTable: "No hay préstamos activos.",
          zeroRecords: "No se encontraron préstamos con ese criterio.",
          info: "Mostrando _START_ a _END_ de _TOTAL_ préstamos",
          infoEmpty: "Sin préstamos",
          infoFiltered: "(filtrado de _MAX_)",
          paginate: { previous: "Anterior", next: "Siguiente" },
        },
        columns: [
          {
            data: "numero_prestamo",
            className: "text-end fw-semibold",
            render: (d) => `<span class="fw-bold">#${d}</span>`,
          },
          { data: "numero_documento", render: $.fn.dataTable.render.text() },
          { data: "cliente", render: $.fn.dataTable.render.text() },
          {
            data: "capital_pendiente",
            className: "text-end fw-semibold",
            render: (d) => formatearMoneda(d),
          },
          {
            data: "cuotas_vencidas",
            className: "text-center",
            render: (d) =>
              `<span class="badge ${parseInt(d) > 0 ? "bg-danger" : "bg-success"}">${d}</span>`,
          },
        ],
        createdRow: function (row, data) {
          $(row)
            .attr("data-id", data.id_prestamos)
            .attr("title", "Doble clic para seleccionar");
        },
      });
    }

    $.post(
      "../ajax/Recibos.php",
      { buscarPrestamosActivos: 1, q: "" },
      function (res) {
        if (res.status !== "ok") return;
        dtPrestamosModal.clear().rows.add(res.data).search("").draw();
      },
      "json",
    );
  });

  $("#buscadorModalPrestamos").on("keyup input", function () {
    if (dtPrestamosModal) {
      dtPrestamosModal.search($(this).val()).draw();
    }
  });

  $("#dtPrestamosActivosModal tbody").on("click", "tr", function () {
    $("#dtPrestamosActivosModal tbody tr").removeClass("table-primary");
    $(this).addClass("table-primary");
  });

  $("#dtPrestamosActivosModal tbody").on("dblclick", "tr", function () {
    const data = dtPrestamosModal.row(this).data();
    if (!data) return;
    bootstrap.Modal.getInstance("#modalListaPrestamosActivos").hide();
    cargarPrestamoParaCobro(data.id_prestamos);
  });

  // 3. Cargar datos completos del préstamo, cuotas e historial en DataTables
  function cargarPrestamoParaCobro(idPrestamo) {
    const fechaCorte = $("#fecha_recibo").val();
    $.post(
      "../ajax/Recibos.php",
      { obtenerPrestamoCobro: 1, id_prestamo: idPrestamo, fecha: fechaCorte },
      function (res) {
        if (res.status !== "ok") {
          Swal.fire("Aviso", res.message, "warning");
          return;
        }

        prestamoActual = res.prestamo;
        cuotasActuales = res.cuotas;

        // prestamos.mora: 0 = sin mora, 1 = porcentual, 2 = monto fijo
        const tipoMora = parseInt(prestamoActual.mora, 10);
        const valorMora = parseFloat(prestamoActual.valor_mora) || 0;
        const moraFija = tipoMora === 2 || (tipoMora !== 1 && valorMora > 10) || (tipoMora === 1 && valorMora > 100);
        const MoraText =
          valorMora <= 0 || tipoMora === 0
            ? "Sin mora"
            : moraFija
              ? formatearMoneda(valorMora)
              : valorMora + "%";

        $("#cobro_prestamos_id").val(prestamoActual.id_prestamos);
        $("#info_numero_prestamo").text(prestamoActual.numero_prestamo);
        $("#info_cliente_nombre").text(prestamoActual.cliente);
        $("#info_cliente_cedula").text(prestamoActual.numero_documento);
        $("#info_monto_prestado").text(formatearMoneda(prestamoActual.monto));
        $("#info_capital_pendiente").text(
          formatearMoneda(prestamoActual.capital_pendiente),
        );
        $("#info_frecuencia").text(
          `${prestamoActual.frecuencia} (${prestamoActual.tipo_amortizacion})`,
        );
        $("#info_tasas").text(`${prestamoActual.tasa}% / ${MoraText}`);
        $("#cardInfoPrestamo, #btnVerHistorialPagos").removeClass("d-none");

        const pendientes = cuotasActuales.filter(
          (c) => parseFloat(c.balance) > 0,
        );
        dtCuotasCobro.clear().rows.add(pendientes).draw();
        dtHistorialPagos
          .clear()
          .rows.add(res.historial || [])
          .draw();

        $("#monto_recibo, #btnGuardarRecibo").prop("disabled", false);
        $("#tipoNormal").prop("checked", true).trigger("change");
      },
      "json",
    );
  }

  // 4. Seleccionar/deseleccionar todas las cuotas
  $("#checkTodasCuotas").on("change", function () {
    $(".check-cuota").prop("checked", $(this).is(":checked"));
    recalcularDesglose();
  });

  // 5. Calcular desglose sugerido al marcar cuotas o cambiar tipo de pago
  function recalcularDesglose() {
    if (!prestamoActual) return;
    const tipoPagoId = $('input[name="tipos_pagos_id"]:checked').val();

    if (tipoPagoId === "1") {
      $(".check-cuota, #checkTodasCuotas").prop("disabled", false);

      let sumSeg = 0,
        sumGc = 0,
        sumMor = 0,
        sumInt = 0,
        sumCap = 0;

      $(".check-cuota:checked").each(function () {
        sumSeg += parseFloat($(this).data("seguro") || 0);
        sumGc += parseFloat($(this).data("gasto-cierre") || 0);
        sumMor += parseFloat($(this).data("mora") || 0);
        sumInt += parseFloat($(this).data("interes") || 0);
        sumCap += parseFloat($(this).data("capital") || 0);
      });

      const total = +(sumSeg + sumGc + sumMor + sumInt + sumCap).toFixed(2);
      $("#desglose_seguro").text(formatearMoneda(sumSeg));
      $("#desglose_gasto_cierre").text(formatearMoneda(sumGc));
      $("#desglose_mora").text(formatearMoneda(sumMor));
      $("#desglose_interes").text(formatearMoneda(sumInt));
      $("#desglose_capital").text(formatearMoneda(sumCap));
      $("#monto_recibo").val(total.toFixed(2)).removeAttr("max");
      $("#ayudaMontoCobro").text(
        "Si el monto es menor a la cuota, quedará en estado Parcial.",
      );
    } else if (tipoPagoId === "3") {
      $(".check-cuota, #checkTodasCuotas").prop("disabled", true);
      let totalMora = 0;
      $(".check-cuota").each(function () {
        totalMora += parseFloat($(this).data("mora") || 0);
      });
      $("#desglose_seguro").text(formatearMoneda(0));
      $("#desglose_gasto_cierre").text(formatearMoneda(0));
      $("#desglose_mora").text(formatearMoneda(totalMora));
      $("#desglose_interes").text(formatearMoneda(0));
      $("#desglose_capital").text(formatearMoneda(0));
      $("#monto_recibo")
        .val(totalMora.toFixed(2))
        .attr("max", totalMora.toFixed(2));
      $("#ayudaMontoCobro").text(
        "Afecta únicamente la mora acumulada sin tocar interés, seguro ni capital.",
      );
    } else if (tipoPagoId === "2") {
      $(".check-cuota, #checkTodasCuotas").prop("disabled", true);
      const capPend = parseFloat(prestamoActual.capital_pendiente || 0);
      $("#desglose_seguro").text(formatearMoneda(0));
      $("#desglose_gasto_cierre").text(formatearMoneda(0));
      $("#desglose_mora").text(formatearMoneda(0));
      $("#desglose_interes").text(formatearMoneda(0));
      $("#desglose_capital").text(formatearMoneda(capPend));
      $("#monto_recibo").val("").attr("max", capPend.toFixed(2)).focus();

      $("#ayudaMontoCobro").text(
        `Máximo permitido: ${formatearMoneda(capPend)}. Requiere no tener mora ni cuotas vencidas.`,
      );
    }
  }

  // ÚNICO listener de input en #monto_recibo
  $("#monto_recibo").on("input", function () {
    if (!prestamoActual) return;

    if ($(this).val() < 0) {
      showMessage("Monto negativo", "El monto no puede ser menor a 0", "warning")
      recalcularDesglose();

      return
    }

    const tipoPagoId = $('input[name="tipos_pagos_id"]:checked').val();
    let remanente = parseFloat($(this).val() || 0);

    if (tipoPagoId === "1") {
      let sumSeg = 0,
        sumGc = 0,
        sumMor = 0,
        sumInt = 0,
        sumCap = 0;

      $(".check-cuota").each(function () {
        if (remanente <= 0) {
          $(this).prop("checked", false);
          return;
        }

        $(this).prop("checked", true);

        const pSeg = parseFloat($(this).data("seguro") || 0);
        const pGc = parseFloat($(this).data("gasto-cierre") || 0);
        const pMor = parseFloat($(this).data("mora") || 0);
        const pInt = parseFloat($(this).data("interes") || 0);
        const pCap = parseFloat($(this).data("capital") || 0);

        const aSeg = Math.min(remanente, pSeg);
        remanente = +(remanente - aSeg).toFixed(2);
        const aGc = Math.min(remanente, pGc);
        remanente = +(remanente - aGc).toFixed(2);
        const aMor = Math.min(remanente, pMor);
        remanente = +(remanente - aMor).toFixed(2);
        const aInt = Math.min(remanente, pInt);
        remanente = +(remanente - aInt).toFixed(2);
        const aCap = Math.min(remanente, pCap);
        remanente = +(remanente - aCap).toFixed(2);

        sumSeg += aSeg;
        sumGc += aGc;
        sumMor += aMor;
        sumInt += aInt;
        sumCap += aCap;
      });

      $("#desglose_seguro").text(formatearMoneda(sumSeg));
      $("#desglose_gasto_cierre").text(formatearMoneda(sumGc));
      $("#desglose_mora").text(formatearMoneda(sumMor));
      $("#desglose_interes").text(formatearMoneda(sumInt));
      $("#desglose_capital").text(formatearMoneda(sumCap));

      if (remanente > 0) {
        const maximoPermitido = +(
          parseFloat($(this).val()) - remanente
        ).toFixed(2);
        showMessage(
          "Monto Elevado",
          `El monto excede la deuda total del préstamo en: ${formatearMoneda(remanente)}`,
          "warning",
        );
        $(this).val(maximoPermitido.toFixed(2));
      } else {
        $("#ayudaMontoCobro").text(
          "El excedente sobre una cuota se aplica automáticamente a la siguiente.",
        );
      }
    } else if (tipoPagoId === "3") {
      let sumValidadMor = 0;
      $(".check-cuota").each(function () {
        const vMor = parseFloat($(this).data("mora") || 0);
        sumValidadMor += vMor;
      });

      if (sumValidadMor < remanente) {
        showMessage(
          "Monto Elevado",
          `El monto excede la deuda total de la mora en: ${formatearMoneda(remanente - sumValidadMor)}`,
          "warning",
        );
        $("#desglose_mora").text(formatearMoneda(sumValidadMor));
        $("#monto_recibo").val(sumValidadMor.toFixed(2));
      } else {
        $("#desglose_mora").text(formatearMoneda(remanente));
      }
      //   sumar las moras de los input para hacer la validacion
    } else if (tipoPagoId === "2") {
      if (parseFloat(prestamoActual.capital_pendiente) < remanente) {
        showMessage(
          "Monto Elevado",
          `El monto excede el capital pendiente del préstamo en: ${formatearMoneda(remanente - parseFloat(prestamoActual.capital_pendiente))}`,
          "warning",
        );
        $("#desglose_capital").text(
          formatearMoneda(prestamoActual.capital_pendiente),
        );
        $("#monto_recibo").val(prestamoActual.capital_pendiente);
      } else {
        $("#desglose_capital").text(formatearMoneda(remanente));
      }
    }
  });

  // 1. Al cambiar un checkbox individual de cuota, solo recalcula
  $(document).on("change", ".check-cuota", recalcularDesglose);

  $(document).on("change", 'input[name="tipos_pagos_id"]', function () {
    $(".check-cuota, #checkTodasCuotas").prop("checked", false);

    // Si regresa a Pago Normal ('1'), selecciona por defecto las vencidas o la primera cuota
    if ($(this).val() === "1") {
      $(".check-cuota").each(function (index) {
        const esVencida = $(this).closest("tr").hasClass("table-danger");
        if (esVencida || index === 0) {
          $(this).prop("checked", true);
        }
      });
    }

    recalcularDesglose();
  });

  $("#fecha_recibo").on("change", function () {
    if (prestamoActual) {
      cargarPrestamoParaCobro(prestamoActual.id_prestamos);
    }
  });

  // 6. Enviar cobro al servidor
  $("#formProcesarCobro").on("submit", function (e) {
    e.preventDefault();
    const $btn = $("#btnGuardarRecibo");
    if ($btn.prop("disabled")) return; // evita recibos duplicados por doble clic
    const payload = $(this).serialize() + "&procesarCobro=1";
    const formaPago = $("#formas_pago_id").val();
    const monto = parseFloat($("#monto_recibo").val());
    if (!formaPago) {
      Swal.fire(
        "Campo requerido",
        "Seleccione una Forma de Pago (Efectivo, Transferencia, etc.).",
        "warning",
      );
      $("#formas_pago_id").focus();
      return;
    }
    if (!(monto > 0)) {
      Swal.fire("Monto requerido", "Indique un monto recibido mayor a cero.", "warning");
      $("#monto_recibo").focus();
      return;
    }
    $btn.prop("disabled", true);
    $.post(
      "../ajax/Recibos.php",
      payload,
      function (res) {
        if (res.status === "ok") {
          const formatoElegido = $("#formato_impreso").val() === "A4" ? "A4" : "POS80";
          window.open(`imprimir_recibo.php?id=${res.recibo_id}&formato=${formatoElegido}&autoprint=1`, "_blank");

          Swal.fire({
            icon: "success",
            title: `¡Recibo #${res.numero_recibo} Generado!`,
            html: `
              <div class="text-start small bg-light p-3 rounded border">
                  <div><strong>1. Seguro aplicado:</strong> ${formatearMoneda(res.desglose.seguro)}</div>
                  <div><strong>2. Gasto de cierre:</strong> ${formatearMoneda(res.desglose.gasto_cierre)}</div>
                  <div><strong>3. Mora aplicada:</strong> ${formatearMoneda(res.desglose.mora)}</div>
                  <div><strong>4. Interés aplicado:</strong> ${formatearMoneda(res.desglose.interes)}</div>
                  <div><strong>5. Capital amortizado:</strong> ${formatearMoneda(res.desglose.capital)}</div>
                  <hr class="my-2">
                  <div class="fw-bold text-primary">Balance Restante: ${formatearMoneda(res.balance_posterior)}</div>
              </div>
            `,
            showDenyButton: true,
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-print me-1"></i> Reimprimir POS 80mm',
            denyButtonText: '<i class="fa-solid fa-file-pdf me-1"></i> Reimprimir A4',
            cancelButtonText: "Continuar",
          }).then((r) => {
            if (r.isConfirmed) {
              window.open(`imprimir_recibo.php?id=${res.recibo_id}&formato=POS80&autoprint=1`, "_blank");
            } else if (r.isDenied) {
              window.open(`imprimir_recibo.php?id=${res.recibo_id}&formato=A4&autoprint=1`, "_blank");
            }
            if (res.estado_prestamo === 0) {
              location.reload();
            } else {
              cargarPrestamoParaCobro($("#cobro_prestamos_id").val());
            }
          });
        } else {
          Swal.fire("Validación de Caja", res.message, "error");
        }
      },
      "json",
    )
      .fail(function (xhr) {
        if (xhr.status === 401) return;
        Swal.fire(
          "Error del Servidor",
          "No se pudo procesar el cobro. Verifique la conexión e intente nuevamente.",
          "error",
        );
      })
      .always(function () {
        $btn.prop("disabled", !prestamoActual);
      });
  });
});
