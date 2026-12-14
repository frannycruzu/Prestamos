//variable global de la tabla consulta cliente
var tablaCliente;



// funcion para obtener clientes con ajax
function getClientes() {
  //filtros de busqueda
  var parametros = {
    input: $("#filtroGeneral").val(),
    estado_civil: $("#filtroEstadoCivil").val(),
    nacionalidad: $("#filtroNacionalidad").val(),
    garante: $("#filtroClienteGarante").val(),
    estado: $("#filtroEstado").val(),
    rangoMin: $("#rangoMin").val(),
    rangoMax: $("#rangoMax").val(),
  };

  //variable de datos que se manda al servidor
  var datos = {
    getClientes: 1,
    parametros: parametros,
  };

  $.ajax({
    type: "GET",
    url: "../ajax/Clientes.php",
    data: datos,
    beforeSend: function (objeto) {
      //funcion que permite ejecutar una accion al momento de que se manda el ajax
    },
    success: function (datos) {
      //funcion que permite ejecutar un accion cuando el ajax responda

      //limpiar la tabla
      tablaCliente.clear().draw();
      //convertir la respusta del servidor de Json a tipo objeto
      var result = typeof datos === "string" ? JSON.parse(datos) : datos;



      if (result.data != null) {
        //llenera los datos de la tabla con la respuesta del servidor
        tablaCliente.rows.add(result.data).draw();
      }
    },
  });
}

//funciona que se ejecuta cuando carga el HTML de la tabla cliente con id #tablaClientes
if ($("#tablaClientes").length) {
  //inicializar la tabla con DataTable
  tablaCliente = $("#tablaClientes")
    .removeAttr("width")
    .DataTable({
      //parametros personalizables de DataTable

      autoWidth: false, // perimite definir manualmente el tamaño de las columnas
      columnDefs: [
        { width: "170px", targets: 5 }, //definimos el ancho especifico a la columna límite de credito
        { width: "150px", targets: 6 },
        //ocultar columna ID
        {
          targets: [0], // Índice de la columna a ocultar (0 es la primera, 8 sería la novena)
          visible: false, // La oculta visualmente sin romper los anchos de la tabla
        },
      ],
      //ordenar de forma ascedente por defecto una columna,en este caso Nombre
      order: [[1, "asc"]],
      deferRender: true,
      scrollToTop: false,
      /*
        l - length changing input control
        f - filtering input
        t - The table!
        i - Table information summary
        p - pagination control
        r - processing display element
      */
      dom: "lrtip",

      //definir las columnas de la tabla, misma cantidad de columnas que el HTML
      columns: [
        {
          //definir un key/indice de referencia para que interprete el valor a monstras mediante el objeto que recibe de rows.add().draw()
          data: "id_cliente",
          //clase que se le asigna a la columna completa de registros
          className: "id-cliente",
        },
        {
          data: "nombres_cliente",
          className: "nombre",
        },
        {
          data: "apellidos_clientes",
          className: "apellido",
        },
        {
          data: "numero_documento",
          className: "documento",
        },
        {
          data: "estado_civil",
          className: "estado-civil",
        },
        {
          data: "limite_credito",
          className: "limite-credito text-end",
          render: formatearMoneda,
        },
        {
          data: "numero",
          className: "telefono-principal",
        },
        {
          data: "descripcion_nacionalidad",
          className: "nacionalidad",
        },
        {
          data: "estado",
          className: "estado ",
          //funcion intermediaria para manipular la data de esa columna
          render: function (data) {
            //devolver una etiqueta span con texto Activo/Inactivo de color verde/rojo
            if (data == "1") {
              return "<span class='text-success' >Activo</span>";
            } else {
              return "<span class='text-danger'>Inactivo</span>";
            }
          },
        },
        {
          //definir columna que no va a recibir datos dinamicos
          data: null,
          className: "action text-center",
          //valor por defecto que mostrara en cada registro de la tabla
          defaultContent:
            "<button type='button' class='btn btn-secondary verDetalleCliente' data-bs-toggle='modal' data-bs-target='#modalDetalleCliente' title='Ver Detalle'> <i class='fas fa-eye'></i> </button> <button type='button' class='btn btn-secondary editarCliente' title='Editar'> <i class='fas fa-edit'></i> </button> ",
        },
      ],
    });
  //llamar a la funcion despues de inicializar DataTabla
  getClientes();
}

//evento que se ejecuta cuando se le da click al boton limpiar filtros
$("#btnLimpiarFiltros").on("click", function () {
  $("#filtroGeneral").val("");
  $(
    "#filtroEstadoCivil, #filtroNacionalidad, #filtroEstado, #filtroClienteGarante",
  ).val("");
  $("#rangoMin").val(0);
  $("#rangoMax").val($("#rangoMax").attr("max"));
  actualizarSlider();
});

//evento que se ejecuta cada que se desplaza el slider
$("#rangoMin, #rangoMax").on("input", actualizarSlider);

//Control visual y lógico del Slider Doble
function actualizarSlider() {
  let minVal = parseInt($("#rangoMin").val());
  let maxVal = parseInt($("#rangoMax").val());
  const maxLimite = parseInt($("#rangoMax").attr("max"));

  // Evita que el mínimo supere al máximo
  if (minVal > maxVal) {
    [minVal, maxVal] = [maxVal, minVal];
    $("#rangoMin").val(minVal);
    $("#rangoMax").val(maxVal);
  }

  // Actualiza etiqueta con formato de moneda
  $("#etiquetaRangoCredito").text(
    `RD$ ${minVal.toLocaleString("en-US")} - RD$ ${maxVal.toLocaleString("en-US")}`,
  );

  // Colorea la barra activa entre ambos puntos
  const porc1 = (minVal / maxLimite) * 100;
  const porc2 = (maxVal / maxLimite) * 100;
  $("#sliderTrack").css(
    "background",
    `linear-gradient(to right, #dee2e6 ${porc1}%, #0d6efd ${porc1}%, #0d6efd ${porc2}%, #dee2e6 ${porc2}%)`,
  );
}

actualizarSlider();
obtenerNacionalidades();

//funcion para obtener las nacionalidades y ponerlas como opcion en el select
function obtenerNacionalidades() {
  var datos = {
    getNacionalidades: 1,
  };
  $.ajax({
    type: "GET",
    url: "../ajax/Nacionalidades.php",
    data: datos,
    success: function (datos) {
      var result = typeof datos === "string" ? JSON.parse(datos) : datos;
      //recorre el objeto, donde i es el indice, d es el valor
      $.each(result.data, function (i, d) {
        //busca (.find) en el documento DOM (document) el elemneto de id #filtroNacionalidad y agrega las opciones (option)
        $(document)
          .find("#filtroNacionalidad")
          .append(
            "<option value='" +
            d.id_nacionalidad +
            "'>" +
            d.descripcion_nacionalidad +
            "</option>",
          );
      });
    },
  });
}

$("#btnBuscar").on("click", getClientes);

$("#modalDetalleCliente").on("show.bs.modal", function (e) {
  const datosFila = tablaCliente.row($(e.relatedTarget).closest("tr")).data();
  if (!datosFila) {
    return;
  }

  const datos = {
    getDetalleCliente: 1,
    idCliente: datosFila.id_cliente,
  };

  const mostrarValor = (selector, valor) => {
    $(selector).text(
      valor === null || valor === undefined || valor === "" ? "-" : valor,
    );
  };
  const formatearFecha = (fecha) => {
    if (!fecha) return "-";
    const coincidencia = String(fecha).match(/^(\d{4})-(\d{2})-(\d{2})/);
    return coincidencia
      ? `${coincidencia[3]}/${coincidencia[2]}/${coincidencia[1]}`
      : fecha;
  };

  // const formatearMoneda = (valor) =>
  //   "RD$ " +
  //   Number(valor || 0).toLocaleString("es-DO", {
  //     minimumFractionDigits: 2,
  //     maximumFractionDigits: 2,
  //   });


  const agregarDato = (contenedor, etiqueta, valor) => {
    const columna = $("<div>", { class: "col-md-6" });
    columna.append($("<span>", { class: "text-muted d-block" }).text(etiqueta));
    columna.append(
      $("<strong>").text(
        valor === null || valor === undefined || valor === "" ? "-" : valor,
      ),
    );
    contenedor.append(columna);
  };

  $("#det_nombre_titulo").text("Cargando expediente...");
  $("#det_badge_perfil").text("").attr("class", "badge");
  $(
    "#det_lista_telefonos, #det_contenido_laboral, #det_tbody_familiares, #det_tbody_referencias, #det_tbody_garantes",
  ).empty();
  $("#det_count_garantes").text("0");
  $("#det_auditoria").text("");
  $("#btnIrEditarDesdeModal").attr("href", "#");
  [
    "#det_documento",
    "#det_nacimiento",
    "#det_estado_civil",
    "#det_nacionalidad",
    "#det_correo",
    "#det_direccion",
    "#det_referencia",
  ].forEach((selector) => mostrarValor(selector, "-"));

  $.ajax({
    type: "GET",
    url: "../ajax/Clientes.php",
    data: datos,
    dataType: "json",
    success: function (respuesta) {
      if (respuesta.status !== "ok") {
        $("#det_nombre_titulo").text("Detalle del Expediente");
        Swal.fire({
          icon: "error",
          title: "No se pudo cargar el expediente",
          text: respuesta.message || "Intente nuevamente.",
        });
        return;
      }

      const cliente = respuesta.cliente;
      const empresa = respuesta.empresa;
      const familiares = respuesta.familiares || [];
      const referencias = respuesta.referencias || [];
      const garantes = respuesta.garantes || [];
      const telefonos = respuesta.telefonos || [];
      const esCliente =
        cliente.limite_credito !== null && cliente.limite_credito !== "";

      $("#det_nombre_titulo").text(
        [cliente.nombres_cliente, cliente.apellidos_clientes]
          .filter(Boolean)
          .join(" ") || "Detalle del Expediente",
      );
      $("#det_badge_perfil")
        .text(esCliente ? "Cliente" : "Solo garante")
        .attr("class", "badge " + (esCliente ? "bg-primary" : "bg-secondary"));
      $("#det_barra_credito, .det-solo-cliente").toggle(esCliente);
      $("#tabsDetalleCliente .nav-link")
        .removeClass("active")
        .attr("aria-selected", "false");
      $("#det-tab-general")
        .addClass("show active")
        .siblings(".tab-pane")
        .removeClass("show active");
      $('#tabsDetalleCliente [data-bs-target="#det-tab-general"]')
        .addClass("active")
        .attr("aria-selected", "true");

      mostrarValor(
        "#det_documento",
        [cliente.nombre_documento, cliente.numero_documento]
          .filter(Boolean)
          .join(": "),
      );
      mostrarValor("#det_nacimiento", formatearFecha(cliente.fecha_nacimiento));
      mostrarValor("#det_estado_civil", cliente.estado_civil);
      mostrarValor("#det_nacionalidad", cliente.descripcion_nacionalidad);
      mostrarValor("#det_correo", cliente.correo);
      mostrarValor("#det_direccion", cliente.direccion);
      mostrarValor("#det_referencia", cliente.referencia_direccion);

      if (esCliente) {
        const limite = Number(cliente.limite_credito) || 0;
        const adeudado = Number(cliente.capital_adeudado) || 0;
        $("#det_limite_credito").text(formatearMoneda(limite));
        $("#det_capital_adeudado").text(formatearMoneda(adeudado));
        $("#det_credito_disponible").text(formatearMoneda(limite - adeudado));
      }

      if (telefonos.length) {
        $.each(telefonos, function (_, telefono) {
          const etiqueta = $("<span>", {
            class: "badge bg-light text-dark border",
          });
          etiqueta.text(
            [
              telefono.tipo_telefono,
              telefono.numero,
              Number(telefono.principal) === 1 ? "(Principal)" : "",
            ]
              .filter(Boolean)
              .join(" · "),
          );
          $("#det_lista_telefonos").append(etiqueta);
        });
      } else {
        $("#det_lista_telefonos").append(
          $("<span>", { class: "text-muted" }).text(
            "No hay teléfonos registrados.",
          ),
        );
      }

      const laboral = $("#det_contenido_laboral");
      if (empresa) {
        agregarDato(laboral, "Empresa / Lugar de trabajo", empresa.empresa);
        agregarDato(laboral, "Cargo / Puesto", empresa.cargo);
        agregarDato(laboral, "Año de ingreso", empresa.tiempo_laborando);
        agregarDato(
          laboral,
          "Sueldo mensual",
          empresa.sueldo === null ||
            empresa.sueldo === undefined ||
            empresa.sueldo === ""
            ? "-"
            : formatearMoneda(empresa.sueldo),
        );
        agregarDato(laboral, "Teléfono de empresa", empresa.telefono_empresa);
        agregarDato(laboral, "Dirección de empresa", empresa.direccion_empresa);
      } else {
        laboral.append(
          $("<div>", { class: "col-12 text-muted" }).text(
            "No hay datos laborales registrados.",
          ),
        );
      }

      const tbodyFamiliares = $("#det_tbody_familiares");
      if (familiares.length) {
        $.each(familiares, function (_, familiar) {
          const fila = $("<tr>");
          [
            familiar.nombre,
            familiar.parentesco,
            familiar.telefono,
            familiar.direccion,
            Number(familiar.cercano) === 1 ? "Sí" : "No",
          ].forEach(function (valor) {
            fila.append($("<td>").text(valor || "-"));
          });
          tbodyFamiliares.append(fila);
        });
      } else {
        tbodyFamiliares.append(
          $("<tr>").append(
            $("<td>", { colspan: 5, class: "text-center text-muted" }).text(
              "No hay familiares registrados.",
            ),
          ),
        );
      }

      const tbodyReferencias = $("#det_tbody_referencias");
      if (referencias.length) {
        $.each(referencias, function (_, referencia) {
          const fila = $("<tr>");
          fila.append($("<td>").text(referencia.nombre || "-"));
          fila.append($("<td>").text(referencia.telefono || "-"));
          tbodyReferencias.append(fila);
        });
      } else {
        tbodyReferencias.append(
          $("<tr>").append(
            $("<td>", { colspan: 2, class: "text-center text-muted" }).text(
              "No hay referencias registradas.",
            ),
          ),
        );
      }

      const tbodyGarantes = $("#det_tbody_garantes");
      $("#det_count_garantes").text(garantes.length);
      if (garantes.length) {
        $.each(garantes, function (_, garante) {
          const fila = $("<tr>");
          fila.append($("<td>").text(garante.numero_documento || "-"));
          fila.append($("<td>").text(garante.nombre_completo || "-"));
          fila.append($("<td>").text(garante.telefono || "-"));
          fila.append($("<td>").text(garante.fecha_asignacion || "-"));
          tbodyGarantes.append(fila);
        });
      } else {
        tbodyGarantes.append(
          $("<tr>").append(
            $("<td>", { colspan: 4, class: "text-center text-muted" }).text(
              "No hay garantes asociados.",
            ),
          ),
        );
      }

      $("#det_auditoria").text(
        "Estado: " + (Number(cliente.estado) === 1 ? "Activo" : "Inactivo"),
      );
      $("#btnIrEditarDesdeModal").attr(
        "href",
        "mantenimientoCliente.php?id=" + encodeURIComponent(cliente.id_cliente),
      );
    },
    error: function () {
      $("#det_nombre_titulo").text("Detalle del Expediente");
      Swal.fire({
        icon: "error",
        title: "Error al consultar el expediente",
        text: "No fue posible obtener los datos del cliente. Intente nuevamente.",
      });
    },
  });
});
$(document).on('click', '.editarCliente', function () {

  const fila = $(this).closest("tr");
  const datosFila = tablaCliente.row(fila).data();
  window.location.href = `mantenimientoCliente.php?id=${datosFila.id_cliente}`;


});
