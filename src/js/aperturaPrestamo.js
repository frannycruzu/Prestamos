var tablaClienteSelect,
  clienteSeleccionado = null,
  cuotasGeneradas = [],
  renovacion = null; // Datos del préstamo que se está renovando (modo renovación)

$(document).ready(function () {
  // 1. Cargar Tipos de Préstamo
  const cargaTipos = getTipoPrestamo().done(function (resultado) {
    let opciones = '<option value="" selected disabled>Seleccione...</option>';
    resultado.data.forEach(function (item) {
      opciones += `<option value="${escaparHtml(item.id_tipos_prestamos)}" data-dias="${escaparHtml(item.dias)}">${escaparHtml(item.nombre_tipo)}</option>`;
    });
    $("#tipos_prestamos_id").html(opciones);
  });

  // 2. Cargar Tipos de Amortización
  const cargaAmortizacion = getTipoAmortizacion().done(function (resultado) {
    let opciones = '<option value="" selected disabled>Seleccione...</option>';
    resultado.data.forEach(function (item) {
      opciones += `<option value="${escaparHtml(item.id_tipo_amortizacion)}">${escaparHtml(item.nombre_amortizacion)}</option>`;
    });
    $("#tipos_amortizacion_id").html(opciones);
  });

  // 3. Cargar Tipos de Cuotas
  const cargaCuotas = getTipoCuota().done(function (resultado) {
    let opciones = '<option value="" selected disabled>Seleccione...</option>';
    resultado.data.forEach(function (item) {
      opciones += `<option value="${escaparHtml(item.id_tipo_cuota)}" data-dias="${escaparHtml(item.dias)}">${escaparHtml(item.descripcion)}</option>`;
    });
    $("#tipos_cuotas_id").html(opciones);
  });

  // Modo renovación: Prestamos/aperturaPrestamo.php?renovar=ID
  const idRenovar = parseInt(new URLSearchParams(window.location.search).get("renovar"), 10);
  if (idRenovar > 0) {
    $.when(cargaTipos, cargaAmortizacion, cargaCuotas).always(function () {
      iniciarRenovacion(idRenovar);
    });
  }
});

// ---------------------------------------------------------------------------
// RENOVACIÓN DE PRÉSTAMOS
// ---------------------------------------------------------------------------
function saldoRenovacion() {
  return renovacion ? Number(renovacion.liquidacion.total) || 0 : 0;
}

function iniciarRenovacion(id) {
  $.getJSON("../ajax/Renovaciones.php", { accion: "liquidacion", id: id })
    .done(function (r) {
      if (!r.estatus) {
        Swal.fire("No se puede renovar", r.mensaje || "El préstamo no está disponible.", "warning")
          .then(() => (window.location.href = "renovaciones.php"));
        return;
      }
      renovacion = r;
      aplicarRenovacion();
    })
    .fail(function (xhr) {
      if (xhr.status === 401) return;
      Swal.fire("Error", "No se pudo cargar el préstamo a renovar.", "error");
    });
}

// Llena el formulario con el cliente y las condiciones del préstamo anterior
function aplicarRenovacion() {
  const p = renovacion.prestamo;
  const numero = escaparHtml(p.numero_prestamo || p.id_prestamos);
  document.title = `Renovación #${p.numero_prestamo || p.id_prestamos} | CrediGest`;
  $("#tituloApertura").html(`<i class="fas fa-sync-alt text-primary me-2"></i>Renovación del Préstamo #${numero}`);
  $("#tituloModuloActual").text("Renovación de Préstamo");
  $("#renNumero").text(`#${p.numero_prestamo || p.id_prestamos}`);
  $("#panelRenovacion").removeClass("d-none");
  $("#generarPrestamo").html('<i class="fas fa-sync-alt me-2"></i>Renovar Préstamo');

  clienteSeleccionado = renovacion.cliente;
  setIformacionCliente();

  $("#tipos_prestamos_id").val(String(p.tipos_prestamos_id));
  $("#tipos_amortizacion_id").val(String(p.tipos_amortizacion_id));
  $("#tipos_cuotas_id").val(String(p.tipos_cuotas_id));
  $("#tasa").val(p.tasa);
  $("#plazos").val(p.plazos);
  $("#gasto_cierre").val(Number(p.gasto_cierre) > 0 ? p.gasto_cierre : "");
  $("#gasto_cierre_financiado").prop("checked", String(p.gasto_cierre_financiado) === "1");
  $("#seguro").prop("checked", String(p.seguro) === "1");
  $("#valor_seguro").val(String(p.seguro) === "1" ? p.valor_seguro : "").prop("disabled", String(p.seguro) !== "1");
  const conMora = Number(p.mora) > 0;
  $("#mora").prop("checked", conMora);
  $("#tipo_mora").val(String(p.mora) === "2" ? "fija" : "porcentual").prop("disabled", !conMora);
  $("#valor_mora").val(conMora ? p.valor_mora : "").prop("disabled", !conMora);
  $("#incluye_sabado").prop("checked", String(p.incluye_sabado) === "1");
  $("#incluye_domingo").prop("checked", String(p.incluye_domingo) === "1");
  restablecerFechas();

  $("#monto_adicional").val("");
  mostrarLiquidacion();
  limpiarPrestamo();
}

function mostrarLiquidacion() {
  const l = renovacion.liquidacion;
  $("#renCapital").text(formatearMoneda(l.capital));
  $("#renInteres").text(formatearMoneda(l.interes));
  $("#renMora").text(formatearMoneda(l.mora));
  $("#renSeguro").text(formatearMoneda(l.seguro));
  $("#renGasto").text(formatearMoneda(l.gasto_cierre));
  $("#renAtraso").text(l.cuotas_vencidas).toggleClass("text-danger", Number(l.cuotas_vencidas) > 0);
  $("#renTotal").text(formatearMoneda(l.total));
  $("#monto").attr("min", saldoRenovacion().toFixed(2));
  sincronizarMontoRenovacion();
}

// Monto del préstamo nuevo = saldo a renovar + dinero adicional
function sincronizarMontoRenovacion() {
  const adicional = Math.max(0, parseFloat($("#monto_adicional").val()) || 0);
  $("#monto").val((Math.round((saldoRenovacion() + adicional) * 100) / 100).toFixed(2));
}

function bloquearClienteRenovacion() {
  $("#txtBuscarCliente").prop("disabled", true);
  $(".btnBuscarCliente").prop("disabled", true);
}

$("#monto_adicional").on("input", function () {
  sincronizarMontoRenovacion();
  if (cuotasGeneradas.length) limpiarPrestamo();
});

// Si se cambia el monto directamente, se actualiza el dinero adicional
$("#monto").on("input", function () {
  if (!renovacion) return;
  const adicional = (parseFloat(this.value) || 0) - saldoRenovacion();
  $("#monto_adicional").val(adicional > 0 ? adicional.toFixed(2) : "");
});

// La mora e interés vencido dependen de la fecha: se recalcula la liquidación
$("#fecha_apertura").on("change", function () {
  if (!renovacion || !this.value) return;
  $.getJSON("../ajax/Renovaciones.php", { accion: "liquidacion", id: renovacion.prestamo.id_prestamos, fecha: this.value })
    .done(function (r) {
      if (!r.estatus) return;
      renovacion.liquidacion = r.liquidacion;
      mostrarLiquidacion();
      if (cuotasGeneradas.length) limpiarPrestamo();
    });
});

if ($("#tablaSeleccionClientes").length) {
  tablaClienteSelect = $("#tablaSeleccionClientes")
    .removeAttr("width")
    .DataTable({
      autoWidth: false,
      layout: {
        topStart: "pageLength", // Mantiene el selector "10 entries per page"
        topEnd: null, // Elimina el buscador predeterminado
        bottomStart: "info",
        bottomEnd: "paging",
      },

      columnDefs: [
        {
          targets: [0],
          visible: false,
        },
      ],
      order: [[1, "asc"]],
      deferRender: true,
      scrollToTop: false,
      columns: [
        {
          data: "id_cliente",
          className: "id-cliente",
        },
        {
          data: "numero_documento",
          className: "documento",
          render: $.fn.dataTable.render.text(),
        },
        {
          data: "nombres_cliente",
          className: "nombre",
          render: $.fn.dataTable.render.text(),
        },
        { data: "apellidos_clientes", className: "apellido", render: $.fn.dataTable.render.text() },
        { data: "numero", className: "telefono", render: $.fn.dataTable.render.text() },
        {
          data: "limite_credito",
          className: "limite-credito",
          render: formatearMoneda,
        },
        {
          data: "capital_adeudado",
          className: "text-danger capital-adeudado",
          render: formatearMoneda,
        },
        {
          data: "limite_disponible",
          className: "text-success limite-disponible",
          render: formatearMoneda,
        },
        {
          data: "prestamos_activos",
          className: "text-center prestamos-activos",
        },
      ],
    });
  getCliente();
}

// Si el texto parece una cédula (solo dígitos y guiones) se buscan solo los dígitos,
// porque el documento se guarda sin guiones.
function textoBusquedaCliente(texto) {
  const t = String(texto || "").trim();
  return /^[\d-\s]+$/.test(t) ? t.replace(/\D/g, "") : t;
}

$("#filtroClienteModal").on("input", function () {
  tablaClienteSelect.search(textoBusquedaCliente(this.value)).draw();
});

$("#tablaSeleccionClientes tbody").on("dblclick", "tr", function () {
  // Detecta doble clic en una fila de la tabla de selección de clientes
  var data = tablaClienteSelect.row(this).data();
  if (!data) return;
  clienteSeleccionado = data;
  bootstrap.Modal.getOrCreateInstance("#modalBuscarCliente").hide();
  setIformacionCliente();
});

$("#txtBuscarCliente").on("keydown", function (event) {
  // Permite presionar Enter en el campo de búsqueda para ejecutar la consulta
  if (event.key === "Enter") {
    event.preventDefault();

    $("#filtroClienteModal").val($(this).val()); // Copia el valor del campo de búsqueda al filtro del modal

    tablaClienteSelect.search(textoBusquedaCliente($(this).val())).draw(); // Filtra la tabla de clientes según el valor ingresado
    let filas = tablaClienteSelect.rows({ search: "applied" }).count();
    if (filas != 1) {
      bootstrap.Modal.getOrCreateInstance("#modalBuscarCliente").show();
    } else {
      clienteSeleccionado = tablaClienteSelect
        .rows({ search: "applied" })
        .data()
        .toArray()[0];
      setIformacionCliente();
    }
  }
});
// Habilitar o deshabilitar el campo de valor del seguro según el estado del checkbox
$("#seguro").on("change", function () {
  $("#valor_seguro").prop("disabled", !this.checked).removeClass("is-invalid");
  if (!this.checked) $("#valor_seguro").val("");
});

// Habilitar o deshabilitar ambos controles de mora
$("#mora").on("change", function () {
  const activo = this.checked;
  $("#tipo_mora, #valor_mora")
    .prop("disabled", !activo)
    .removeClass("is-invalid");
  if (!activo) {
    $("#valor_mora").val("");
  }
});

// Ajustar placeholder o valor de referencia al cambiar entre Porcentual y Fija
$("#tipo_mora").on("change", function () {
  if ($(this).val() === "porcentual") {
    $("#valor_mora").attr("placeholder", "Ej. 5.00 (%)").val("");
  } else {
    $("#valor_mora").attr("placeholder", "Ej. 250.00 (RD$)").val("");
  }
});

// Limpiar formulario de apertura de préstamo
$("#limpiarPrestamo").on("click", function (e) {
  e.preventDefault();
  limpiarPrestamo();
});

// Limpiar marcas de error al modificar los campos del formulario
$("#formAperturaPrestamo").on("input change", ".is-invalid", function () {
  $(this).removeClass("is-invalid");
});

// 3. Calcular tabla de amortización previa
$("#btnCalcularTabla").on("click", generarProyeccion);

// 4. Generar préstamo
function generarProyeccion() {
  if (!validarFormularioProyeccion()) {
    cuotasGeneradas = [];
    return;
  }
  // Verificar si el monto solicitado excede el límite de crédito disponible del cliente
  if (parseFloat(clienteSeleccionado.limite_disponible) < parseFloat($("#monto").val())) {
    Swal.fire(
      "Límite de crédito excedido",
      "El monto solicitado excede el límite de crédito disponible del cliente.",
      "error",
    );
    return;
  }
  // Deshabilitar temporalmente los campos del formulario para evitar cambios durante el cálculo
  $("#formAperturaPrestamo input, #formAperturaPrestamo select").prop(
    "disabled",
    true,
  );
  $("#btnCalcularTabla").prop("disabled", true);
  $(".btnBuscarCliente").prop("disabled", true);
  const monto = parseFloat($("#monto").val()) || 0;
  const tasa = (parseFloat($("#tasa").val()) || 0) / 100;
  const plazos = parseInt($("#plazos").val()) || 1;
  const tipoAmort = parseInt($("#tipos_amortizacion_id").val()); // 1: Cuota Fija, 2: Capital Fijo, 3: Simple
  const diasFrecuencia = parseInt(
    $("#tipos_cuotas_id option:selected").data("dias"),
  );
  const gastoCierre = parseFloat($("#gasto_cierre").val()) || 0;
  const gastoFinanciado = $("#gasto_cierre_financiado").is(":checked");
  const seguroCuota = $("#seguro").is(":checked")
    ? parseFloat($("#valor_seguro").val()) || 0
    : 0;
  const incSabado = $("#incluye_sabado").is(":checked");
  const incDomingo = $("#incluye_domingo").is(":checked");
  const fechaPrimerPagoStr = $("#fecha_primer_pago").val();

  // Validación de campos esenciales
  if (monto <= 0 || plazos <= 0 || !fechaPrimerPagoStr || !(diasFrecuencia > 0)) {
    Swal.fire(
      "Datos incompletos",
      "Verifique el monto, los plazos, la frecuencia y la fecha del primer pago.",
      "warning",
    );
    limpiarPrestamo();
    return;
  }

  // Trabajamos en centavos para que la suma de las cuotas cuadre exacto con el monto
  const r2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;

  // Cálculo de desembolso neto (en una renovación se descuenta lo que se salda del préstamo anterior)
  const desembolsoNeto = r2((gastoFinanciado ? monto : monto - gastoCierre) - saldoRenovacion());
  const gastoBase = gastoFinanciado ? r2(gastoCierre / plazos) : 0;

  let saldoCapital = r2(monto);
  let totalInteres = 0;
  let totalPagar = 0;
  let gastoAcumulado = 0;
  cuotasGeneradas = [];

  // Cuota fija francesa si aplica
  let cuotaFrancesa = 0;
  if (tipoAmort === 1) {
    cuotaFrancesa =
      tasa > 0
        ? (monto * tasa) / (1 - Math.pow(1 + tasa, -plazos))
        : monto / plazos;
  }

  const fechaBase = fechaLocal(fechaPrimerPagoStr);
  let fechaAnterior = null;
  let htmlRows = "";

  for (let i = 1; i <= plazos; i++) {
    // Cada fecha se calcula desde la del primer pago para que no se "corra"
    // al saltar fines de semana o al pasar por meses de 28/30 días.
    let fechaCuota;
    if (diasFrecuencia === 30) {
      const diaDeseado = fechaBase.getDate();
      fechaCuota = new Date(fechaBase.getFullYear(), fechaBase.getMonth() + (i - 1), 1);
      const ultimoDia = new Date(fechaCuota.getFullYear(), fechaCuota.getMonth() + 1, 0).getDate();
      fechaCuota.setDate(Math.min(diaDeseado, ultimoDia));
    } else {
      fechaCuota = new Date(fechaBase.getFullYear(), fechaBase.getMonth(), fechaBase.getDate() + (i - 1) * diasFrecuencia);
    }
    // Saltar sábados/domingos si no se cobran
    while (
      (!incSabado && fechaCuota.getDay() === 6) ||
      (!incDomingo && fechaCuota.getDay() === 0)
    ) {
      fechaCuota.setDate(fechaCuota.getDate() + 1);
    }
    // Nunca dos cuotas el mismo día (puede pasar con frecuencia diaria y fines de semana)
    while (fechaAnterior && fechaCuota <= fechaAnterior) {
      fechaCuota.setDate(fechaCuota.getDate() + 1);
      while (
        (!incSabado && fechaCuota.getDay() === 6) ||
        (!incDomingo && fechaCuota.getDay() === 0)
      ) {
        fechaCuota.setDate(fechaCuota.getDate() + 1);
      }
    }
    fechaAnterior = new Date(fechaCuota.getTime());

    let capitalCuota = 0;
    let interesCuota = 0;

    if (tipoAmort === 1) {
      // Cuota Fija (Francés)
      interesCuota = r2(saldoCapital * tasa);
      capitalCuota = r2(cuotaFrancesa - interesCuota);
    } else if (tipoAmort === 2) {
      // Capital Fijo (Alemán)
      capitalCuota = r2(monto / plazos);
      interesCuota = r2(saldoCapital * tasa);
    } else {
      // Interés Simple
      capitalCuota = r2(monto / plazos);
      interesCuota = r2(monto * tasa);
    }

    // La última cuota toma el capital restante (ajuste de centavos)
    if (i === plazos || capitalCuota > saldoCapital) {
      capitalCuota = saldoCapital;
    }

    // El gasto de cierre financiado también se cuadra en la última cuota
    const gastoPorCuota = i === plazos && gastoFinanciado ? r2(gastoCierre - gastoAcumulado) : gastoBase;
    gastoAcumulado = r2(gastoAcumulado + gastoPorCuota);

    saldoCapital = r2(Math.max(0, saldoCapital - capitalCuota));
    const valorCuota = r2(capitalCuota + interesCuota + seguroCuota + gastoPorCuota);
    const fechaTexto = fechaISO(fechaCuota);

    totalInteres = r2(totalInteres + interesCuota);
    totalPagar = r2(totalPagar + valorCuota);

    cuotasGeneradas.push({
      numero_cuota: i,
      fecha_pago: fechaTexto,
      capital: capitalCuota.toFixed(2),
      interes: interesCuota.toFixed(2),
      seguro: seguroCuota.toFixed(2),
      gasto_cierre: gastoPorCuota.toFixed(2),
      valor_cuota: valorCuota.toFixed(2),
    });

    // Construcción de filas HTML para la tabla de proyección
    htmlRows += `
                <tr>
                    <td class="text-center fw-bold">${i}</td>
                    <td class="text-center">${formatoFecha(fechaCuota)}</td>
                    <td>${formatearMoneda(capitalCuota)}</td>
                    <td>${formatearMoneda(interesCuota)}</td>
                    <td>${formatearMoneda(seguroCuota)}</td>
                    <td>${formatearMoneda(gastoPorCuota)}</td>
                    <td class="fw-bold text-primary">${formatearMoneda(valorCuota)}</td>
                    <td>${formatearMoneda(saldoCapital)}</td>
                </tr>`;
  }

  // Actualizar la tabla de proyección y los totales en la interfaz
  $("#tablaProyeccionCuotas tbody").html(htmlRows);
  $("#resMonto").text(formatearMoneda(monto));
  $("#resInteres").text(formatearMoneda(totalInteres));
  $("#resTotalPagar").text(formatearMoneda(totalPagar));
  $("#resDesembolso").text(formatearMoneda(desembolsoNeto));
  $("#desembolso").val(desembolsoNeto.toFixed(2));
}

// Función para formatear números como moneda
$("#generarPrestamo").on("click", function (e) {
  e.preventDefault();

  if (cuotasGeneradas.length == 0) {
    showMessage(
      "Tabla de cuotas vacía",
      "Debe calcular la tabla de cuotas antes de generar el préstamo.",
      "warning",
    );
    return;
  }

  if (clienteSeleccionado == null) {
    showMessage(
      "Cliente requerido",
      "Debe seleccionar un cliente antes de generar el préstamo.",
      "error",
    );
    return;
  }

  // Recopilar cabecera + arreglo de cuotas
  const payload = {
    guardarPrestamo: 1,
    clientes_id: clienteSeleccionado.id_cliente,
    tipos_prestamos_id: $("#tipos_prestamos_id").val(),
    tipos_amortizacion_id: $("#tipos_amortizacion_id").val(),
    tipos_cuotas_id: $("#tipos_cuotas_id").val(),
    monto: $("#monto").val(),
    tasa: $("#tasa").val(),
    plazos: $("#plazos").val(),
    fecha_apertura: $("#fecha_apertura").val(),
    fecha_primer_pago: $("#fecha_primer_pago").val(),
    gasto_cierre: $("#gasto_cierre").val() || 0,
    gasto_cierre_financiado: $("#gasto_cierre_financiado").is(":checked")
      ? 1
      : 0,
    seguro: $("#seguro").is(":checked") ? 1 : 0,
    valor_seguro: $("#seguro").is(":checked")
      ? $("#valor_seguro").val() || 0
      : 0,
    mora: $("#mora").is(":checked")
      ? $("#tipo_mora").val() === "fija"
        ? 2
        : 1
      : 0,
    valor_mora: $("#mora").is(":checked") ? $("#valor_mora").val() || 0 : 0,
    incluye_sabado: $("#incluye_sabado").is(":checked") ? 1 : 0,
    incluye_domingo: $("#incluye_domingo").is(":checked") ? 1 : 0,
    desembolso: $("#desembolso").val(),
    cuotas: JSON.stringify(cuotasGeneradas),
  };
  if (renovacion) payload.renovar_prestamo_id = renovacion.prestamo.id_prestamos;

  const confirmacion = renovacion
    ? {
        title: "¿Confirmar renovación?",
        html: `Se saldará el préstamo <strong>#${escaparHtml(renovacion.prestamo.numero_prestamo || renovacion.prestamo.id_prestamos)}</strong>
          (${formatearMoneda(saldoRenovacion())}), se entregarán <strong>${formatearMoneda(payload.desembolso)}</strong> al cliente
          y se generarán ${cuotasGeneradas.length} cuotas nuevas.`,
        confirmButtonText: "Sí, renovar préstamo",
      }
    : {
        title: "¿Confirmar apertura de préstamo?",
        text: `Se desembolsarán ${formatearMoneda(payload.desembolso)} y se generarán ${cuotasGeneradas.length} cuotas.`,
        confirmButtonText: "Sí, generar préstamo",
      };

  Swal.fire({
    ...confirmacion,
    icon: "question",
    showCancelButton: true,
    confirmButtonColor: "#198754",
    cancelButtonText: "Cancelar",
  }).then((result) => {
    if (result.isConfirmed) {
      $.ajax({
        type: "POST",
        url: "../ajax/Prestamos.php",
        data: payload,
        dataType: "json",
        beforeSend: function () {
          $("#generarPrestamo").prop("disabled", true);
        },
        success: function (datos) {
          if (datos.status == "ok") {
            Swal.fire({
              icon: "success",
              title: renovacion ? "¡Préstamo Renovado!" : "¡Préstamo Generado!",
              text: datos.message,
            }).then(() => {
              if (renovacion) {
                window.location.href = "renovaciones.php";
              } else {
                location.reload();
              }
            });
          } else {
            Swal.fire("No se pudo procesar", datos.message, "error");
          }
        },
        error: function (xhr) {
          if (xhr.status === 401) return;
          Swal.fire(
            "Error de servidor",
            "Ocurrió un fallo inesperado al guardar el préstamo.",
            "error",
          );
        },
        complete: function () {
          $("#generarPrestamo").prop("disabled", false);
        },
      });
    }
  });
});

$("#btnLimpiarPrestamo").on("click", limpiarFormulario);

// function formatearMoneda(num) {
//   return parseFloat(num).toLocaleString("en-US", {
//     minimumFractionDigits: 2,
//     maximumFractionDigits: 2,
//   });
// }
function setIformacionCliente() {
  $("#infoDoc").text(clienteSeleccionado.numero_documento);
  $("#txtBuscarCliente").val(
    clienteSeleccionado.nombres_cliente +
      " " +
      clienteSeleccionado.apellidos_clientes,
  );
  $("#infoTel").text(clienteSeleccionado.numero);
  $("#infoActivos").text(clienteSeleccionado.prestamos_activos);
  $("#infoLimite").text(formatearMoneda(clienteSeleccionado.limite_disponible));

  // Si ya había una tabla calculada para otro cliente, se descarta
  if (cuotasGeneradas.length > 0) {
    limpiarPrestamo();
  }

  // $("#txtBuscarCliente").prop("disabled", true);
  // $(".btnBuscarCliente").prop("disabled", true);
}

function limpiarPrestamo() {
  cuotasGeneradas = [];

  // $("#infoDoc").text("---");
  // $("#txtBuscarCliente").val("");
  // $("#infoTel").text("---");
  // $("#infoActivos").text("0");
  // $("#infoLimite").text("RD$ 0.00");

  // $("#tipos_cuotas_id").val("");
  // $("#tipos_amortizacion_id").val("");
  // $("#tipos_prestamos_id").val("");
  // $("#monto").val("0.00");
  // $("#seguro").prop("checked", false);
  // $("#valor_seguro").val("0.00");
  // $("#valor_seguro").prop("disabled", true);
  // $("#mora").prop("checked", false);
  // $("#valor_mora").val("0.00");
  // $("#incluye_sabado").prop("checked", false);
  // $("#incluye_domingo").prop("checked", false);
  // $("#gasto_cierre_financiado").prop("checked", true);
  // $("#txtBuscarCliente").val("");
  // $("#txtBuscarCliente").prop("disabled", false);
  // $(".btnBuscarCliente").prop("disabled", false);
  // $("#filtroClienteModal").val("");
  // $("#valor_mora").prop("disabled", true);
  // $("#tipo_mora").prop("disabled", true);
  // $("#tipo_mora").val("porcentual");

  $("#formAperturaPrestamo input, #formAperturaPrestamo select").prop(
    "disabled",
    false,
  );

  if ($("#seguro").is(":checked")) {
    $("#valor_seguro").prop("disabled", false);
  } else {
    $("#valor_seguro").prop("disabled", true);
  }

  if ($("#mora").is(":checked")) {
    $("#valor_mora").prop("disabled", false);
    $("#tipo_mora").prop("disabled", false);
  } else {
    $("#valor_mora").prop("disabled", true);
    $("#tipo_mora").prop("disabled", true);
  }

  $("#btnCalcularTabla").prop("disabled", false);
  $(".btnBuscarCliente").prop("disabled", false);
  if (renovacion) bloquearClienteRenovacion();

  const fila =
    '<tr> <td colspan="8" class="text-center text-muted py-4"> Presione <strong>Calcular Tabla de Cuotas</strong> para visualizar el calendario. </td> </tr>';
  $("#tablaProyeccionCuotas tbody").html(fila);
  $("#resMonto").text("RD$ 0.00");
  $("#resInteres").text("RD$ 0.00");
  $("#resTotalPagar").text("RD$ 0.00");
  $("#resDesembolso").text("RD$ 0.00");
  $("#desembolso").val("0.00");

  if (tablaClienteSelect) {
    tablaClienteSelect.search(textoBusquedaCliente($("#filtroClienteModal").val())).draw();
  }
}

// Restablece la fecha de apertura (hoy) y la del primer pago (en un mes), en hora local
function restablecerFechas() {
  const hoy = new Date();
  $("#fecha_apertura").val(fechaISO(hoy));
  const primerPago = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 1);
  const ultimoDia = new Date(primerPago.getFullYear(), primerPago.getMonth() + 1, 0).getDate();
  primerPago.setDate(Math.min(hoy.getDate(), ultimoDia));
  $("#fecha_primer_pago").val(fechaISO(primerPago));
}

function limpiarFormulario() {
  // En una renovación, "limpiar" vuelve a las condiciones del préstamo anterior
  if (renovacion) {
    iniciarRenovacion(renovacion.prestamo.id_prestamos);
    return;
  }
  clienteSeleccionado = null;

  $("#formAperturaPrestamo")[0].reset();
  $("#formAperturaPrestamo input, #formAperturaPrestamo select").prop(
    "disabled",
    false,
  );
  $("#btnCalcularTabla").prop("disabled", false);
  $(".btnBuscarCliente").prop("disabled", false);

  $("#infoDoc").text("---");
  $("#txtBuscarCliente").val("");
  $("#infoTel").text("---");
  $("#infoActivos").text("0");
  $("#infoLimite").text("RD$ 0.00");

  $("#tipos_cuotas_id").val("");
  $("#tipos_amortizacion_id").val("");
  $("#tipos_prestamos_id").val("");
  $("#monto").val("");
  $("#seguro").prop("checked", false);
  $("#valor_seguro").val("");
  $("#valor_seguro").prop("disabled", true);
  $("#mora").prop("checked", false);
  $("#valor_mora").val("");
  $("#incluye_sabado").prop("checked", false);
  $("#incluye_domingo").prop("checked", false);
  $("#gasto_cierre_financiado").prop("checked", true);
  $("#txtBuscarCliente").val("");
  $("#filtroClienteModal").val("");
  $("#valor_mora").prop("disabled", true);
  $("#tipo_mora").prop("disabled", true);
  $("#tipo_mora").val("porcentual");
  $("#tasa").val("");
  $("#plazos").val("");
  $("#gasto_cierre").val("");

  limpiarPrestamo();
  restablecerFechas();
}

function validarFormularioProyeccion() {
  // Limpiar marcas previas de error
  $("#formAperturaPrestamo .is-invalid").removeClass("is-invalid");

  const errores = [];
  const marcarError = (selector, mensaje) => {
    $(selector).addClass("is-invalid");
    errores.push(mensaje);
  };

  const tipoPrestamo = $("#tipos_prestamos_id").val();
  const tipoAmort = $("#tipos_amortizacion_id").val();
  const tipoCuota = $("#tipos_cuotas_id").val();
  const monto = parseFloat($("#monto").val());
  const tasa = parseFloat($("#tasa").val());
  const plazos = parseInt($("#plazos").val(), 10);
  const fechaAp = $("#fecha_apertura").val();
  const fecha1er = $("#fecha_primer_pago").val();
  const gastoCierre = parseFloat($("#gasto_cierre").val()) || 0;
  const financiado = $("#gasto_cierre_financiado").is(":checked");

  // 1. Selects obligatorios
  if (!tipoPrestamo)
    marcarError("#tipos_prestamos_id", "Seleccione un tipo de préstamo.");
  if (!tipoAmort)
    marcarError(
      "#tipos_amortizacion_id",
      "Seleccione un método de amortización.",
    );
  if (!tipoCuota)
    marcarError("#tipos_cuotas_id", "Seleccione la frecuencia de pago.");

  // 2. Valores numéricos base
  if (isNaN(monto) || monto <= 0) {
    marcarError("#monto", "El monto del préstamo debe ser mayor a 0.");
  }
  if (isNaN(tasa) || tasa < 0) {
    marcarError("#tasa", "La tasa de interés no puede ser negativa.");
  }
  if (isNaN(plazos) || plazos < 1) {
    marcarError("#plazos", "La cantidad de plazos debe ser al menos 1.");
  }

  // 3. Validación de fechas
  if (!fechaAp) marcarError("#fecha_apertura", "Indique la fecha de apertura.");
  if (!fecha1er)
    marcarError("#fecha_primer_pago", "Indique la fecha del primer pago.");
  if (fechaAp && fecha1er && fecha1er < fechaAp) {
    marcarError(
      "#fecha_primer_pago",
      "La fecha del primer pago debe ser mayor o igual a la fecha de apertura.",
    );
  }

  // 4. Gasto de cierre vs. Monto
  if (gastoCierre < 0) {
    marcarError("#gasto_cierre", "El gasto de cierre no puede ser negativo.");
  } else if (!financiado && monto > 0 && gastoCierre >= monto) {
    marcarError(
      "#gasto_cierre",
      "Si el gasto de cierre se descuenta al desembolsar, debe ser menor al monto solicitado.",
    );
  } else if (gastoCierre == 0) {
    marcarError(
      "#gasto_cierre",
      "El gasto de cierre no puede ser 0, indique un monto.",
    );
  }

  // 5. Switches condicionales (Seguro y Mora)
  if ($("#seguro").is(":checked")) {
    const valSeguro = parseFloat($("#valor_seguro").val());
    if (isNaN(valSeguro) || valSeguro <= 0) {
      marcarError(
        "#valor_seguro",
        "Indique un monto de seguro mayor a 0 o desactive el seguro.",
      );
    }
  }

  if ($("#mora").is(":checked")) {
    const valMora = parseFloat($("#valor_mora").val());
    if (isNaN(valMora) || valMora <= 0) {
      marcarError(
        "#valor_mora",
        "Indique un valor de mora mayor a 0 o desactive la mora.",
      );
    }
  }

  // Renovación: el monto debe cubrir lo que se salda del préstamo anterior
  if (renovacion && !isNaN(monto) && monto + 0.005 < saldoRenovacion()) {
    marcarError(
      "#monto",
      `En una renovación el monto debe ser al menos el saldo a renovar (${formatearMoneda(saldoRenovacion())}).`,
    );
  }
  if (renovacion && !isNaN(monto)) {
    const neto = (financiado ? monto : monto - gastoCierre) - saldoRenovacion();
    if (neto < -0.005) {
      marcarError(
        "#gasto_cierre",
        "El monto no alcanza para saldar el préstamo anterior y descontar el gasto de cierre. Financie el gasto de cierre o agregue dinero adicional.",
      );
    }
  }

  // 6. Límite de crédito disponible del cliente (si ya hay uno seleccionado)
  const limiteCliente = clienteSeleccionado ? parseFloat(clienteSeleccionado.limite_disponible) : NaN;
  if (!isNaN(limiteCliente) && monto > limiteCliente) {
    marcarError(
      "#monto",
      `El monto (${formatearMoneda(monto)}) supera el crédito disponible del cliente (${formatearMoneda(limiteCliente)}).`,
    );
  }

  if (clienteSeleccionado == null) {
    errores.push("Debe seleccionar un cliente antes de generar el préstamo.");
  }

  if (errores.length > 0) {
    Swal.fire({
      icon: "warning",
      title: "Revise los datos del préstamo",
      html: `<ul class="text-start mb-0">${errores.map((e) => `<li>${e}</li>`).join("")}</ul>`,
    });
    return false;
  }

  return true;
}

// Función para obtener la lista de clientes desde el servidor
function getCliente() {
  var datos = {
    seleccionarClientes: 1,
  };
  $.ajax({
    type: "GET",
    url: "../ajax/Clientes.php",
    data: datos,
    success: function (datos) {
      var result = typeof datos === "string" ? JSON.parse(datos) : datos;

      tablaClienteSelect.clear().draw();

      if (result.data != null) {
        tablaClienteSelect.rows.add(result.data).draw();
      }
    },
  });
}
