$(document).ready(function () {
  var tablaUsuarios, accion;
  getUsuarios();
});

function registarUsuario() {
  let parametros = {
    nombre: $("#nombre_completo").val(),
    usuario: $("#usuario").val(),
    rol: $("#rol_registar").val(),
    correo: $("#correo").val(),
    estado: $("#estado").val(),
    idUsuario: $("#idUsuario").val(),
  };

  datos = {
    parametros: parametros,
    accion: accion,
    registarUsuario: 1,
    password: $("#password").val(),
  };
  
  console.log(datos);

  if (validarInputVacios($("#formAgregarUsuario").find("input, select"))) {
    if (validarPass($("#password").val()) || accion == "editar") {
      $("#password").removeClass("is-invalid").addClass("is-valid");
      console.log(datos);

      if (validarCorreo($("#correo").val())) {
        $("#correo").removeClass("is-invalid").addClass("is-valid");
        $.ajax({
          type: "POST",
          url: "../ajax/Usuarios.php",
          data: datos,
          success: function (datos) {
            result = JSON.parse(datos);
            console.log(result);
            if (result.estatus >= 1) {
              showMessage(
                "Registro guardado",
                "El usuario se guardo con exito",
                "success",
              );
              limpiarFormulario($("#formAgregarUsuario"));
              bootstrap.Modal.getInstance($("#modalAgregarUsuario")[0]).hide();
              getUsuarios();
            } else {
              showMessage(
                "Hubo un Error",
                "No se puedo guardar el usuario",
                "error",
              );
            }
          },
        });
      } else {
        $("#correo").addClass("is-invalid").removeClass("is-valid");
      }
    } else {
      console.log("password");
      $("#password").addClass("is-invalid").removeClass("is-valid");
    }
  }
}

$(document).on("click", "#guardarUsuario", registarUsuario);

if ($("#tablaUsuarios").length) {
  tablaUsuarios = $("#tablaUsuarios")
    .removeAttr("width")
    .DataTable({
      autoWidth: false,
      columnDefs: [
        {
          targets: [0],
          visible: false,
        },
      ],
      order: [[1, "asc"]],
      deferRender: true,
      scrollToTop: false,
      dom: "lrtip",
      columns: [
        {
          data: "id_usuario",
          className: "id-usuario",
        },
        {
          data: "nombre_completo",
          className: "nombre",
        },
        {
          data: "usuario",
          className: "usuario",
        },
        {
          data: "correo",
          className: "documento",
        },
        {
          data: "rol",
          className: "rol",
        },
        {
          data: "fecha_creacion",
          className: "limite-credito",
        },
        {
          data: "estado",
          className: "estado ",
          render: function (data) {
            if (data == "1") {
              return "<span class='text-success' >Activo</span>";
            } else {
              return "<span class='text-danger'>Inactivo</span>";
            }
          },
        },
        {
          data: null,
          className: "action text-center",
          defaultContent:
            "<button type='button' class='btn btn-secondary' data-bs-toggle='modal' title='Editar Usuario' data-bs-target='#modalAgregarUsuario' data-titulo='Editar Usuario' data-accion='editar'> <i class='fa-solid fa-pen-to-square'></i></button>",
        },
      ],
    });
}

function getUsuarios() {
  let parametros = {
    general: $("#filtroGeneral").val(),
    rol: $("#consultaRol").val(),
    estado: $("#consultaEstado").val(),
  };

  let datos = {
    parametros: parametros,
    getUsuarios: 1,
  };

  $.ajax({
    type: "GET",
    url: "../ajax/Usuarios.php",
    data: datos,
    success: function (datos) {
      tablaUsuarios.clear().draw();
      result = JSON.parse(datos);
      if (result.data != null) {
        tablaUsuarios.rows.add(result.data).draw();
      }
    },
  });
}

$("#modalAgregarUsuario").on("show.bs.modal", function (e) {
  const boton = $(e.relatedTarget);
  const titulo = boton.data("titulo") || "Registrar Nuevo Usuario";
  accion = boton.data("accion") || "registrar";

  limpiarFormulario($("#formAgregarUsuario"));

  $("#tituloModalUsuario").text(titulo);
  $("#tituloModalUsuario").prepend('<i class="fas fa-user-shield me-2">');
  if (accion == "editar") {
    // 1. Obtienes la fila (tr) donde está el botón
    const fila = $(boton).closest("tr");

    // 2. Pides los datos internos de esa fila a DataTables (no al DOM)
    const datosFila = tablaUsuarios.row(fila).data();
    $(".div-password").addClass("d-none");

    $("#password").attr("disabled", true);
    $("#idUsuario").val(datosFila.id_usuario);
    $("#nombre_completo").val(datosFila.nombre_completo);
    $("#usuario").val(datosFila.usuario);
    $("#rol_registar").val(datosFila.rol);
    $("#correo").val(datosFila.correo);
    $("#estado").val(datosFila.estado);
  } else {
    $(".div-password").removeClass("d-none");

    $("#password").attr("disabled", false);
  }
});

$("#nombre_completo").on("input", function () {
  $(this).val(
    $(this)
      .val()
      .replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]/g, ""),
  );
});

$(document).on("click", "#cambioEstadoUsuario", function () {
  const fila = $(this).closest("tr");
  const datosFila = tablaUsuarios.row(fila).data();
  var datos = {
    cambioEstadoUsuario: 1,
    id_usuario: datosFila.id_usuario,
    estado: datosFila.estado,
  };
  $.ajax({
    type: "POST",
    url: "../ajax/Usuarios.php",
    data: datos,
    success: function (datos) {
      var result = JSON.parse(datos);
      getUsuarios();
      if (result.estatus == 1) {
        showMessage(
          "Estado Cambiado",
          "Se cambio el estado con exito",
          "success",
        );
      } else {
        showMessage("Hubo un Error", "No se cambio el estado", "error");
      }
    },
  });
});
