//variable global de la tabla consulta préstamos
var tablaPrestamos;

$(function () {
  // Evita inicializar el script si esta tabla no existe en la página actual
  if (!$("#tablaPrestamos").length) {
    return;
  }

  // Configura la tabla y relaciona cada columna con el campo devuelto por el servidor
  var renderTexto = $.fn.dataTable.render.text();
  // Inicializa la tabla de préstamos con DataTables y configura sus opciones
  tablaPrestamos = $("#tablaPrestamos")
    .removeAttr("width")
    .DataTable({
      autoWidth: false,
      columnDefs: [
        // Interno: oculta el ID y determina el ancho de las columnas que muestran montos
        { targets: 0, visible: false }, //ocultar columna ID
        { width: "120px", targets: [6, 7] }, //definimos el ancho especifico a la columna monto y capital pendiente
      ],
      order: [[1, "asc"]], //ordenar de forma ascendente por defecto por el Número de préstamo
      deferRender: true,
      scrollX: true,
      dom: "lrtip",
      // Define las columnas de la tabla, misma cantidad de columnas que el HTML
      // Cada columna tiene un key/índice de referencia para que interprete el valor a mostrar mediante el objeto que recibe de rows.add().draw()
      columns: [
        { data: "id_prestamos", className: "id-prestamo", render: renderTexto }, // Columna oculta
        { data: "numero_prestamo", className: "numero-prestamo", render: renderTexto },
        { data: "cliente", className: "cliente", render: renderTexto },
        { data: "numero_documento", className: "documento", render: renderTexto },
        { data: "telefono", className: "telefono", render: renderTexto },
        { data: "tipo_prestamo", className: "tipo-prestamo", render: renderTexto },
        {
          data: "monto",
          className: "monto",
          render: formatearMoneda,
        },
        {
          data: "capital_pendiente",
          className: "capital-pendiente",
          render: formatearMoneda,
        },
        { data: "fecha_apertura", className: "fecha-apertura", render: formatearFecha },
        { data: "estado", className: "estado", render: formatearEstado },
      ],
    });

  // Conecta los controles de búsqueda y limpieza con la recarga de la tabla
  $("#btnBuscar").on("click", getPrestamos);
  $("#btnLimpiarFiltros").on("click", function () {
    $("#filtroGeneral, #filtroTipoPrestamo, #filtroEstado, #filtroFechaDesde, #filtroFechaHasta").val("");
    $("#rangoMinCapitalPendiente").val(0);
    $("#rangoMaxCapitalPendiente").val($("#rangoMaxCapitalPendiente").attr("max"));
    actualizarSliderPrestamos();
    getPrestamos();
  });
  // Permite presionar Enter en el campo de búsqueda para ejecutar la consulta
  $("#filtroGeneral").on("keydown", function (event) {
    if (event.key === "Enter") {
      event.preventDefault();
      getPrestamos();
    }
  });
  // Conecta los filtros de tipo de préstamo, estado y rango de fecha con la recarga de la tabla
  $("#filtroTipoPrestamo, #filtroEstado").on("change", getPrestamos);
  $("#filtroFechaDesde, #filtroFechaHasta").on("change", getPrestamos);
  $("#rangoMinCapitalPendiente, #rangoMaxCapitalPendiente").on(
    "input",
    actualizarSliderPrestamos,
  );

  // Carga las opciones de los filtros y los préstamos al abrir la página
  cargarTiposPrestamo();
  cargarEstadosPrestamo();
  actualizarSliderPrestamos();
  getPrestamos();
});

// Presenta los valores como pesos dominicanos
function formatearMoneda(data, type) {
  if (data === null || data === undefined || data === "") {
    return "";
  }

  if (type !== "display") {
    return data;
  }

  return "RD$ " + Number(data).toLocaleString("es-DO", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}

// Presenta la fecha de apertura en formato dd/mm/yyyy sin cambiar su valor original
function formatearFecha(data, type) {
  if (data === null || data === undefined || data === "") {// Si la fecha es nula, indefinida o vacía, devuelve una cadena vacía
    return "";
  }

  if (type !== "display") {
    return data;
  }

  var coincidencia = String(data).match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!coincidencia) {
    return data;
  }

  return coincidencia[3] + "/" + coincidencia[2] + "/" + coincidencia[1];// Devuelve la fecha en formato dd/mm/yyyy
}

// Muestra el estado activo en verde y el resto de estados en su color por defecto
function formatearEstado(data, type) {
  if (data === null || data === undefined || data === "") {
    return "";
  }
  
  if (type !== "display") {
    return data;
  }

  var estado = String(data).trim().toLowerCase();

  // Muestra el estado activo en verde
  if (estado === "activo" || estado === "1") {
    return "<span class='text-success fw-semibold'>Activo</span>";
  }
  // Muestra el estado inactivo en rojo
  if (estado === "inactivo" || estado === "0") {
    return "<span class='text-danger fw-semibold'>Saldado</span>";
  }
  // Muestra el estado renovado en amarillo
  if (estado === "2") {
    return "<span class='text-warning fw-semibold'>Renovado</span>";
  }
  
  return data; // Devuelve el estado tal cual si no coincide con ninguno de los anteriores
}

// Mantiene ordenados los límites y actualiza la etiqueta y el color del rango seleccionado
function actualizarSliderPrestamos() {
  var minVal = parseInt($("#rangoMinCapitalPendiente").val(), 10);
  var maxVal = parseInt($("#rangoMaxCapitalPendiente").val(), 10);
  var maxLimite = parseInt($("#rangoMaxCapitalPendiente").attr("max"), 10);

  // Asegura que los valores estén dentro del rango permitido
  if (minVal > maxVal) {
    var valorAnteriorMinimo = minVal;
    minVal = maxVal;
    maxVal = valorAnteriorMinimo;
    $("#rangoMinCapitalPendiente").val(minVal);
    $("#rangoMaxCapitalPendiente").val(maxVal);
  }

  // Actualiza la etiqueta que muestra el rango seleccionado y el color del track del slider
  $("#etiquetaRangoCapitalPendiente").text(
    "RD$ " +
      minVal.toLocaleString("en-US") +
      " - RD$ " +
      maxVal.toLocaleString("en-US"),
  );

  // Calcula el porcentaje del valor mínimo y máximo respecto al límite máximo para crear un gradiente de color en el track del slider
  var porcentajeMinimo = (minVal / maxLimite) * 100;// Calcula el porcentaje del valor mínimo respecto al límite máximo
  var porcentajeMaximo = (maxVal / maxLimite) * 100;// Calcula el porcentaje del valor máximo respecto al límite máximo
  $("#sliderTrack").css(
    "background",
    "linear-gradient(to right, #dee2e6 " +
      porcentajeMinimo +
      "%, #0d6efd " +
      porcentajeMinimo +
      "%, #0d6efd " +
      porcentajeMaximo +
      "%, #dee2e6 " +
      porcentajeMaximo +
      "%)",
  );
}

// Solicita al servidor los tipos de préstamo activos y los agrega al filtro
function cargarTiposPrestamo() {
  $.ajax({
    type: "POST",
    url: "../ajax/Prestamos.php",
    data: { getTipoPrestamo: 1 },
    dataType: "json",
  })
    .done(function (result) {
      if (!Array.isArray(result.data)) {
        mostrarErrorConsulta();
        return;
      }

      // Agrega cada tipo de préstamo como opción en el select
      result.data.forEach(function (tipo) {
        $("#filtroTipoPrestamo").append(
          new Option(tipo.nombre_tipo, tipo.id_tipos_prestamos),
        );
      });
    })
    // Si la petición falla, muestra un mensaje de error al usuario
    .fail(mostrarErrorConsulta);
}

// Obtiene los estados que existen en la tabla y los agrega al filtro de estado
function cargarEstadosPrestamo() {
  $.ajax({
    type: "POST",
    url: "../ajax/Prestamos.php",
    data: { getEstadosPrestamo: 1 },
    dataType: "json",
  })
    .done(function (result) {
      if (!Array.isArray(result.data)) {
        mostrarErrorConsulta();
        return;
      }

      result.data.forEach(function (estado) {
        $("#filtroEstado").append(new Option(estado.estado, estado.estado));
      });
    })
    .fail(mostrarErrorConsulta);
}

// Envía los filtros actuales al endpoint y reemplaza las filas de la tabla con la respuesta
function getPrestamos() {
  var parametros = {
    input: $("#filtroGeneral").val(),
    tipo_prestamo: $("#filtroTipoPrestamo").val(),
    estado: $("#filtroEstado").val(),
    fechaDesde: $("#filtroFechaDesde").val(),
    fechaHasta: $("#filtroFechaHasta").val(),
    capitalPendienteMin: $("#rangoMinCapitalPendiente").val(),
    capitalPendienteMax: $("#rangoMaxCapitalPendiente").val(),
  };

  // Realiza la petición AJAX al servidor para obtener los préstamos según los filtros
  $.ajax({
    type: "GET",
    url: "../ajax/Prestamos.php",
    data: {
      getPrestamos: 1,
      parametros: parametros,
    },
    dataType: "json",
  })
    .done(function (result) {
      if (!Array.isArray(result.data)) {
        mostrarErrorConsulta();
        return;
      }

      tablaPrestamos.clear().rows.add(result.data).draw();
    })
    // Si la petición falla, muestra un mensaje de error al usuario
    .fail(mostrarErrorConsulta);
}

// Informa al usuario cuando falla una petición o la respuesta no tiene el formato esperado
function mostrarErrorConsulta() {
  if (window.Swal) {
    window.Swal.fire({
      icon: "error",
      title: "No se pudo completar la consulta",
      text: "Verifica tu sesión o inténtalo nuevamente.",
    });
    return;
  }

  window.alert("No se pudo completar la consulta de préstamos.");
}
