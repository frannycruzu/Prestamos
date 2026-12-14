var tablaClienteSelect,
  clienteSeleccionado = null,
  cuotasGeneradas = [];

$(document).ready(function () {
  // 1. Cargar Tipos de Préstamo
  getTipoPrestamo().done(function (resultado) {
    let opciones = '<option value="" selected disabled>Seleccione...</option>';
    resultado.data.forEach(function (item) {
      opciones += `<option value="${item.id_tipos_prestamos}" data-dias="${item.dias}">${item.nombre_tipo}</option>`;
    });
    $("#tipos_prestamos_id").html(opciones);
  });

  // 2. Cargar Tipos de Amortización
  getTipoAmortizacion().done(function (resultado) {
    let opciones = '<option value="" selected disabled>Seleccione...</option>';
    resultado.data.forEach(function (item) {
      opciones += `<option value="${item.id_tipo_amortizacion}">${item.nombre_amortizacion}</option>`;
    });
    $("#tipos_amortizacion_id").html(opciones);
  });

  // 3. Cargar Tipos de Cuotas
  getTipoCuota().done(function (resultado) {
    let opciones = '<option value="" selected disabled>Seleccione...</option>';
    resultado.data.forEach(function (item) {
      opciones += `<option value="${item.id_tipo_cuota}" data-dias="${item.dias}">${item.descripcion}</option>`;
    });
    $("#tipos_cuotas_id").html(opciones);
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
        },
        {
          data: "nombres_cliente",
          className: "nombre",
        },
        { data: "apellidos_clientes", className: "apellido" },
        { data: "numero", className: "telefono" },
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

$("#filtroClienteModal").on("input", function () {
  tablaClienteSelect.search(this.value).draw();
});

$("#tablaSeleccionClientes tbody").on("dblclick", "tr", function () {
  // Detecta doble clic en una fila de la tabla de selección de clientes
  var data = tablaClienteSelect.row(this).data();
  clienteSeleccionado = data;
  console.log("Cliente seleccionado:", clienteSeleccionado);
  $("#modalBuscarCliente").modal("hide");
  setIformacionCliente();
});

$("#txtBuscarCliente").on("keydown", function (event) {
  // Permite presionar Enter en el campo de búsqueda para ejecutar la consulta
  if (event.key === "Enter") {
    event.preventDefault();

    $("#filtroClienteModal").val($(this).val()); // Copia el valor del campo de búsqueda al filtro del modal

    tablaClienteSelect.search($(this).val()).draw(); // Filtra la tabla de clientes según el valor ingresado
    let filas = tablaClienteSelect.rows({ search: "applied" }).count();
    if (filas != 1) {
      $("#modalBuscarCliente").modal("show");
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
  if (clienteSeleccionado.limite_disponible < parseFloat($("#monto").val())) {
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
  if (monto <= 0 || plazos <= 0 || !fechaPrimerPagoStr) {
    Swal.fire(
      "Datos incompletos",
      "Verifique el monto, los plazos y la fecha del primer pago.",
      "warning",
    );
    return;
  }

  // Cálculo de desembolso neto
  const desembolsoNeto = gastoFinanciado ? monto : monto - gastoCierre;
  const gastoPorCuota = gastoFinanciado ? gastoCierre / plazos : 0;

  let saldoCapital = monto;
  let totalInteres = 0;
  let totalPagar = 0;
  cuotasGeneradas = [];

  // Cuota fija francesa si aplica
  let cuotaFrancesa = 0;
  if (tipoAmort === 1) {
    cuotaFrancesa =
      tasa > 0
        ? (monto * tasa) / (1 - Math.pow(1 + tasa, -plazos))
        : monto / plazos;
  }

  let fechaActual = new Date(fechaPrimerPagoStr + "T00:00:00");
  let htmlRows = "";

  for (let i = 1; i <= plazos; i++) {
    // Avanzar fecha a partir de la cuota 2 y saltar fines de semana si no están marcados
    if (i > 1) {
      if (diasFrecuencia === 30) {
        fechaActual.setMonth(fechaActual.getMonth() + 1);
      } else {
        fechaActual.setDate(fechaActual.getDate() + diasFrecuencia);
      }
    }
    while (
      (!incSabado && fechaActual.getDay() === 6) ||
      (!incDomingo && fechaActual.getDay() === 0)
    ) {
      fechaActual.setDate(fechaActual.getDate() + 1);
    }

    let capitalCuota = 0;
    let interesCuota = 0;

    if (tipoAmort === 1) {
      // Cuota Fija (Francés)
      interesCuota = saldoCapital * tasa;
      capitalCuota = cuotaFrancesa - interesCuota;
    } else if (tipoAmort === 2) {
      // Capital Fijo (Alemán)
      capitalCuota = monto / plazos;
      interesCuota = saldoCapital * tasa;
    } else {
      // Interés Simple
      capitalCuota = monto / plazos;
      interesCuota = monto * tasa;
    }

    // Ajuste de redondeo en la última cuota
    if (i === plazos) {
      capitalCuota = saldoCapital;
    }

    saldoCapital = Math.max(0, saldoCapital - capitalCuota);
    const valorCuota =
      capitalCuota + interesCuota + seguroCuota + gastoPorCuota;
    const fechaISO = fechaActual.toISOString().split("T")[0];
    const fechaFormateada = formatoFecha(fechaActual);

    totalInteres += interesCuota;
    totalPagar += valorCuota;

    cuotasGeneradas.push({
      numero_cuota: i,
      fecha_pago: fechaISO,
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
                    <td class="text-center">${fechaFormateada}</td>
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

  console.log("Payload a enviar:", payload);

  Swal.fire({
    title: "¿Confirmar apertura de préstamo?",
    text: `Se desembolsarán RD$ ${formatearMoneda(payload.desembolso)} en ${cuotasGeneradas.length} cuotas.`,
    icon: "question",
    showCancelButton: true,
    confirmButtonColor: "#198754",
    confirmButtonText: "Sí, generar préstamo",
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
          console.log("Respuesta del servidor:", datos);

          if (datos.status == "ok") {
            Swal.fire({
              icon: "success",
              title: "¡Préstamo Generado!",
              text: datos.message,
            }).then(() => {
              // Limpiar formulario o redirigir a cartera/recibo de desembolso
              location.reload();
            });
          } else {
            Swal.fire("No se pudo procesar", datos.message, "error");
          }
        },
        error: function (xhr) {
          console.error(xhr);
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
  $("#infoLimite").text("RD$ " + clienteSeleccionado.limite_disponible);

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

  fila =
    '<tr> <td colspan="8" class="text-center text-muted py-4"> Presione <strong>Calcular Tabla de Cuotas</strong> para visualizar el calendario. </td> </tr>';
  $("#tablaProyeccionCuotas tbody").html(fila);
  $("#resMonto").text("RD$ 0.00");
  $("#resInteres").text("RD$ 0.00");
  $("#resTotalPagar").text("RD$ 0.00");
  $("#resDesembolso").text("RD$ 0.00");
  $("#desembolso").val("0.00");

  tablaClienteSelect.search($("#filtroClienteModal").val()).draw();

  let fechaActual = new Date();

  let fechaFormateada = fechaActual.toISOString().split("T")[0];
  $("#fecha_apertura").val(fechaFormateada);

  let fechaPrimerPago = new Date(fechaActual);
  fechaPrimerPago.setMonth(fechaPrimerPago.getMonth() + 1);
  $("#fecha_primer_pago").val(fechaPrimerPago.toISOString().split("T")[0]);
}

function limpiarFormulario() {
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

  // 6. Límite de crédito del cliente (si ya hay uno seleccionado)
  const limiteCliente = parseFloat($("#infoLimite").text());
  if (!isNaN(limiteCliente) && monto > limiteCliente) {
    marcarError(
      "#monto",
      `El monto (RD$ ${formatearMoneda(monto)}) supera el límite de crédito del cliente (RD$ ${formatearMoneda(limiteCliente)}).`,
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
      var result = JSON.parse(datos);

      tablaClienteSelect.clear().draw();

      if (result.data != null) {
        tablaClienteSelect.rows.add(result.data).draw();
      }
    },
  });
}
