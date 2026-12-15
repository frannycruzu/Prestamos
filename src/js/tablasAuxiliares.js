// Mantenimiento de Tablas Auxiliares (Tipos de Préstamo, Tipos de Documento, Métodos de Pago)
$(function () {
  const $vista = $("#vistaCatalogo");
  const catalogo = $vista.data("catalogo");
  const puedeEditar = String($vista.data("puede-editar")) === "1";
  const URL_AJAX = "../ajax/Catalogos.php";

  let esquema = null;
  let tabla = null;
  let registros = [];
  let guardando = false;
  let datosOriginales = "";

  const modal = new bootstrap.Modal(document.getElementById("modalCatalogo"));

  // ---------------------------------------------------------------------
  // Comunicación con el servidor
  // ---------------------------------------------------------------------
  function peticion(accion, datos = {}, metodo = "POST") {
    return $.ajax({
      url: URL_AJAX,
      type: metodo,
      dataType: "json",
      data: Object.assign({ catalogo: catalogo, accion: accion }, datos),
    });
  }

  function mensajeError(xhr, porDefecto) {
    if (xhr && xhr.status === 401) return null; // el aviso de sesión lo maneja funciones.js
    return (xhr && xhr.responseJSON && xhr.responseJSON.mensaje) || porDefecto;
  }

  function notificar(texto, icono = "success") {
    Swal.fire({
      toast: true,
      position: "top-end",
      icon: icono,
      title: texto,
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true,
    });
  }

  // ---------------------------------------------------------------------
  // Construcción de la tabla según las columnas reales del catálogo
  // ---------------------------------------------------------------------
  function camposVisiblesEnTabla() {
    return esquema.campos.filter((c) => c.tipo !== "texto_largo");
  }

  function formatearCampo(campo, valor) {
    if (valor === null || valor === undefined || valor === "") return '<span class="text-muted">—</span>';
    if (campo.tipo === "decimal") {
      return Number(valor).toLocaleString("es-DO", {
        minimumFractionDigits: campo.decimales,
        maximumFractionDigits: campo.decimales,
      });
    }
    if (campo.tipo === "fecha") return formatoFecha(valor);
    if (campo.nombre === "dias") {
      const nombres = { 1: "Diario", 7: "Semanal", 14: "Bisemanal", 15: "Quincenal", 30: "Mensual", 60: "Bimestral", 90: "Trimestral", 180: "Semestral", 365: "Anual" };
      const n = Number(valor);
      return `${escaparHtml(valor)}${nombres[n] ? ` <small class="text-muted">(${nombres[n]})</small>` : ""}`;
    }
    return escaparHtml(valor);
  }

  function construirTabla() {
    const columnas = [
      {
        data: "id_registro",
        title: "Código",
        className: "text-muted dt-left",
        width: "70px",
        render: (d, t) => (t === "display" ? "#" + escaparHtml(d) : Number(d)),
      },
      {
        data: "nombre_registro",
        title: esquema.etiqueta,
        className: "fw-semibold",
        render: function (d, t, fila) {
          if (t !== "display") return d;
          let html = escaparHtml(d);
          if (fila.protegido) {
            html += ` <i class="fas fa-lock text-secondary ms-1 small" title="${escaparHtml(fila.motivo_protegido)}"></i>`;
          }
          return html;
        },
      },
    ];

    camposVisiblesEnTabla().forEach(function (campo) {
      columnas.push({
        data: campo.nombre,
        title: campo.etiqueta,
        defaultContent: "",
        className: campo.tipo === "entero" || campo.tipo === "decimal" ? "text-end" : "",
        render: (d, t) => (t === "display" ? formatearCampo(campo, d) : d),
      });
    });

    if (esquema.tieneFecha) {
      columnas.push({
        data: "fecha_creacion",
        title: "Creado",
        defaultContent: "",
        render: (d, t) => (t === "display" ? formatoFecha(d) : d),
      });
    }

    if (esquema.usos.length) {
      columnas.push({
        data: "en_uso",
        title: "En uso",
        className: "text-center",
        render: function (d, t) {
          const n = Number(d) || 0;
          if (t !== "display") return n;
          return n > 0
            ? `<span class="badge rounded-pill bg-info-subtle text-info-emphasis border" title="Usado en ${n} ${escaparHtml(esquema.usos.join(" / "))}">${n.toLocaleString("es-DO")}</span>`
            : '<span class="badge rounded-pill bg-light text-muted border">0</span>';
        },
      });
    }

    if (esquema.tieneEstado) {
      columnas.push({
        data: "estado",
        title: "Estado",
        className: "text-center",
        render: function (d, t) {
          if (t !== "display") return String(d);
          return String(d) === "1"
            ? '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle"><i class="fas fa-circle me-1" style="font-size:.5rem;vertical-align:middle"></i>Activo</span>'
            : '<span class="badge bg-secondary-subtle text-secondary-emphasis border"><i class="fas fa-circle me-1" style="font-size:.5rem;vertical-align:middle"></i>Inactivo</span>';
        },
      });
    }

    if (puedeEditar) {
      columnas.push({
        data: null,
        title: "Acciones",
        orderable: false,
        searchable: false,
        className: "text-end",
        render: function (d, t, fila) {
          const activo = String(fila.estado) === "1";
          const enUso = Number(fila.en_uso) > 0;
          let html = `<div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-primary btn-editar" data-id="${escaparHtml(fila.id_registro)}" title="Editar"><i class="fas fa-pen"></i></button>`;
          if (esquema.tieneEstado) {
            html += `<button type="button" class="btn ${activo ? "btn-outline-warning" : "btn-outline-success"} btn-estado"
                data-id="${escaparHtml(fila.id_registro)}" data-estado="${activo ? 0 : 1}"
                title="${activo ? "Desactivar" : "Activar"}" ${fila.protegido && activo ? "disabled" : ""}>
                <i class="fas ${activo ? "fa-toggle-on" : "fa-toggle-off"}"></i></button>`;
          }
          const bloquearBorrado = fila.protegido || enUso;
          html += `<button type="button" class="btn btn-outline-danger btn-eliminar" data-id="${escaparHtml(fila.id_registro)}"
              title="${bloquearBorrado ? "No se puede eliminar: está en uso o protegido" : "Eliminar"}" ${bloquearBorrado ? "disabled" : ""}>
              <i class="fas fa-trash-alt"></i></button></div>`;
          return html;
        },
      });
    }

    tabla = $("#tablaCatalogo").DataTable({
      data: [],
      columns: columnas,
      autoWidth: false,
      order: [[1, "asc"]],
      pageLength: 25,
      lengthMenu: [10, 25, 50, 100],
      layout: {
        topStart: "pageLength",
        topEnd: null,
        bottomStart: "info",
        bottomEnd: "paging",
      },
      language: {
        emptyTable: "No hay registros todavía.",
        zeroRecords: "No se encontraron registros con ese criterio.",
        info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
        infoEmpty: "Sin registros",
        infoFiltered: "(filtrado de _MAX_)",
        lengthMenu: "Mostrar _MENU_",
        paginate: { first: "«", previous: "‹", next: "›", last: "»" },
      },
      createdRow: function (fila, datos) {
        if (esquema.tieneEstado && String(datos.estado) !== "1") $(fila).addClass("text-muted");
      },
    });

    // Filtros propios (estado y uso), solo para esta tabla
    $.fn.dataTable.ext.search.push(function (settings, _data, _index, fila) {
      const nodo = new $.fn.dataTable.Api(settings).table().node();
      if (!nodo || nodo.id !== "tablaCatalogo") return true;
      const estado = $("#filtroEstadoCatalogo").val();
      const uso = $("#filtroUsoCatalogo").val();
      if (estado !== "" && String(fila.estado) !== estado) return false;
      if (uso === "usado" && !(Number(fila.en_uso) > 0)) return false;
      if (uso === "libre" && Number(fila.en_uso) > 0) return false;
      return true;
    });
  }

  function actualizarIndicadores() {
    const total = registros.length;
    const activos = registros.filter((r) => String(r.estado) === "1").length;
    const sinUso = registros.filter((r) => !(Number(r.en_uso) > 0)).length;
    $("#kpi_total").text(total);
    $("#kpi_activos").text(activos);
    $("#kpi_inactivos").text(total - activos);
    $("#kpi_sin_uso").text(esquema.usos.length ? sinUso : "—");
  }

  function cargarRegistros() {
    return peticion("listar", {}, "GET")
      .done(function (r) {
        registros = r.data || [];
        tabla.clear().rows.add(registros).draw(false);
        actualizarIndicadores();
      })
      .fail(function (xhr) {
        const m = mensajeError(xhr, "No se pudieron cargar los registros.");
        if (m) showMessage("Error", m, "error");
      });
  }

  // ---------------------------------------------------------------------
  // Formulario de crear / editar
  // ---------------------------------------------------------------------
  function construirCamposExtra() {
    const $contenedor = $("#camposExtraCatalogo").empty();
    esquema.campos.forEach(function (campo) {
      const id = "extra_" + campo.nombre;
      const requerido = campo.requerido ? ' <span class="text-danger">*</span>' : "";
      let control;
      switch (campo.tipo) {
        case "entero":
          control = `<input type="number" class="form-control" id="${id}" min="${campo.nombre === "dias" ? 1 : 0}" step="1" inputmode="numeric">`;
          break;
        case "decimal":
          control = `<input type="number" class="form-control" id="${id}" min="0" step="${(1 / Math.pow(10, campo.decimales)).toFixed(campo.decimales)}" inputmode="decimal">`;
          break;
        case "lista":
          control = `<select class="form-select" id="${id}"><option value="">Seleccione...</option>${campo.opciones
            .map((o) => `<option value="${escaparHtml(o)}">${escaparHtml(o)}</option>`)
            .join("")}</select>`;
          break;
        case "fecha":
          control = `<input type="date" class="form-control" id="${id}">`;
          break;
        case "texto_largo":
          control = `<textarea class="form-control" id="${id}" rows="3"></textarea>`;
          break;
        default:
          control = `<input type="text" class="form-control" id="${id}" maxlength="${campo.max || 255}">`;
      }
      const ayuda = campo.nombre === "dias"
        ? '<div class="form-text">Cantidad de días que representa este tipo (ej. 30 = mensual, 15 = quincenal, 7 = semanal).</div>'
        : "";
      $contenedor.append(`<div class="mb-3">
          <label for="${id}" class="form-label fw-semibold">${escaparHtml(campo.etiqueta)}${requerido}</label>
          ${control}
          <div class="invalid-feedback"></div>
          ${ayuda}
        </div>`);
    });
  }

  function leerFormulario() {
    const extras = {};
    esquema.campos.forEach((c) => (extras[c.nombre] = String($("#extra_" + c.nombre).val() ?? "").trim()));
    return {
      id: $("#idRegistroCatalogo").val(),
      nombre: $("#nombreRegistroCatalogo").val().replace(/\s+/g, " ").trim(),
      extras: extras,
    };
  }

  function actualizarContador() {
    const largo = $("#nombreRegistroCatalogo").val().length;
    $("#contadorNombreCatalogo").text(`${largo}/${esquema.maxNombre}`);
  }

  function marcarError($campo, mensaje) {
    $campo.addClass("is-invalid");
    $campo.siblings(".invalid-feedback").text(mensaje);
    if ($campo.is("#nombreRegistroCatalogo")) $("#errorNombreCatalogo").text(mensaje);
  }

  function limpiarErrores() {
    $("#formCatalogo .is-invalid").removeClass("is-invalid");
    $("#formCatalogo .invalid-feedback").text("");
  }

  function validarFormulario(datos) {
    limpiarErrores();
    let valido = true;
    const $nombre = $("#nombreRegistroCatalogo");

    if (datos.nombre.length < 2) {
      marcarError($nombre, "Escriba al menos 2 caracteres.");
      valido = false;
    } else {
      const repetido = registros.some(
        (r) => String(r.id_registro) !== String(datos.id) &&
          String(r.nombre_registro).trim().toLocaleLowerCase("es") === datos.nombre.toLocaleLowerCase("es"),
      );
      if (repetido) {
        marcarError($nombre, "Ya existe un registro con ese nombre.");
        valido = false;
      }
    }

    esquema.campos.forEach(function (campo) {
      const $c = $("#extra_" + campo.nombre);
      const valor = datos.extras[campo.nombre];
      if (valor === "") {
        if (campo.requerido) {
          marcarError($c, "Este campo es obligatorio.");
          valido = false;
        }
        return;
      }
      if (campo.tipo === "entero" && (!/^\d+$/.test(valor) || (campo.nombre === "dias" && Number(valor) <= 0))) {
        marcarError($c, campo.nombre === "dias" ? "Debe ser un número entero mayor que 0." : "Debe ser un número entero positivo.");
        valido = false;
      }
      if (campo.tipo === "decimal" && (isNaN(Number(valor)) || Number(valor) < 0)) {
        marcarError($c, "Debe ser un número positivo.");
        valido = false;
      }
    });

    if (!valido) $("#formCatalogo .is-invalid").first().trigger("focus");
    return valido;
  }

  function abrirFormulario(registro) {
    limpiarErrores();
    $("#formCatalogo")[0].reset();
    const editando = !!registro;
    $("#idRegistroCatalogo").val(editando ? registro.id_registro : "");
    $("#nombreRegistroCatalogo").val(editando ? registro.nombre_registro : "");
    esquema.campos.forEach(function (campo) {
      let valor = editando ? registro[campo.nombre] : campo.defecto;
      if (campo.tipo === "fecha" && valor) valor = String(valor).slice(0, 10);
      $("#extra_" + campo.nombre).val(valor ?? "");
    });

    $("#tituloModalCatalogo").html(
      `<i class="fas ${editando ? "fa-pen" : "fa-plus-circle"} me-2"></i>${editando ? "Editar" : "Nuevo"} ${escaparHtml(esquema.singular)}`,
    );

    const enUso = editando ? Number(registro.en_uso) || 0 : 0;
    $("#avisoUsoCatalogo")
      .toggleClass("d-none", enUso === 0)
      .html(`<i class="fas fa-exclamation-triangle me-1"></i> Este registro está en uso en <strong>${enUso}</strong> ${escaparHtml(esquema.usos.join(" / "))}. El cambio se verá reflejado en todos ellos.`);

    actualizarContador();
    datosOriginales = JSON.stringify(leerFormulario());
    modal.show();
  }

  // Avisar si se cierra el formulario con cambios sin guardar
  document.getElementById("modalCatalogo").addEventListener("hide.bs.modal", function (e) {
    if (guardando || this.dataset.confirmado === "1") {
      this.dataset.confirmado = "";
      return;
    }
    if (JSON.stringify(leerFormulario()) !== datosOriginales) {
      e.preventDefault();
      showConfirmationMessage("¿Descartar cambios?", "Hay cambios sin guardar en el formulario.", "warning", "Descartar", "Seguir editando")
        .then((ok) => {
          if (ok) {
            this.dataset.confirmado = "1";
            modal.hide();
          }
        });
    }
  });

  document.getElementById("modalCatalogo").addEventListener("shown.bs.modal", function () {
    $("#nombreRegistroCatalogo").trigger("focus");
  });

  $("#nombreRegistroCatalogo").on("input", function () {
    actualizarContador();
    $(this).removeClass("is-invalid");
    $("#errorNombreCatalogo").text("");
  });
  $("#camposExtraCatalogo").on("input change", ".is-invalid", function () {
    $(this).removeClass("is-invalid");
  });

  $("#formCatalogo").on("submit", function (e) {
    e.preventDefault();
    if (guardando) return;
    const datos = leerFormulario();
    if (!validarFormulario(datos)) return;

    guardando = true;
    const $btn = $("#btnGuardarCatalogo").prop("disabled", true)
      .html('<span class="spinner-border spinner-border-sm me-1"></span>Guardando...');

    peticion("guardar", datos)
      .done(function (r) {
        if (r.estatus >= 1) {
          modal.hide();
          notificar(r.mensaje);
          cargarRegistros();
        } else {
          marcarError($("#nombreRegistroCatalogo"), r.mensaje || "No se pudo guardar.");
        }
      })
      .fail(function (xhr) {
        const m = mensajeError(xhr, "No se pudo guardar el registro.");
        if (m) showMessage("Error", m, "error");
      })
      .always(function () {
        guardando = false;
        $btn.prop("disabled", false).html('<i class="fas fa-save me-1"></i>Guardar');
      });
  });

  // ---------------------------------------------------------------------
  // Acciones de la tabla
  // ---------------------------------------------------------------------
  function registroPorId(id) {
    return registros.find((r) => String(r.id_registro) === String(id));
  }

  $("#btnNuevoRegistro").on("click", () => abrirFormulario(null));

  $("#tablaCatalogo").on("click", ".btn-editar", function () {
    const r = registroPorId($(this).data("id"));
    if (r) abrirFormulario(r);
  });

  // Doble clic en la fila también abre la edición
  $("#tablaCatalogo").on("dblclick", "tbody tr", function () {
    if (!puedeEditar) return;
    const fila = tabla.row(this).data();
    if (fila) abrirFormulario(fila);
  });

  $("#tablaCatalogo").on("click", ".btn-estado", function () {
    const r = registroPorId($(this).data("id"));
    const nuevo = String($(this).data("estado"));
    if (!r) return;
    const enUso = Number(r.en_uso) || 0;
    const texto = nuevo === "1"
      ? `"${r.nombre_registro}" volverá a aparecer en las opciones del sistema.`
      : `"${r.nombre_registro}" dejará de aparecer en las opciones nuevas.` +
        (enUso > 0 ? ` Los ${enUso} ${esquema.usos.join(" / ")} que ya lo usan no se afectan.` : "");

    showConfirmationMessage(nuevo === "1" ? "¿Activar registro?" : "¿Desactivar registro?", texto, "question", nuevo === "1" ? "Activar" : "Desactivar", "Cancelar")
      .then(function (ok) {
        if (!ok) return;
        peticion("cambiarEstado", { id: r.id_registro, estado: nuevo })
          .done(function (res) {
            if (res.estatus >= 1) {
              notificar(res.mensaje);
              cargarRegistros();
            } else {
              showMessage("No se pudo cambiar el estado", res.mensaje, "warning");
            }
          })
          .fail(function (xhr) {
            const m = mensajeError(xhr, "No se pudo cambiar el estado.");
            if (m) showMessage("Error", m, "error");
          });
      });
  });

  $("#tablaCatalogo").on("click", ".btn-eliminar", function () {
    const r = registroPorId($(this).data("id"));
    if (!r) return;
    Swal.fire({
      title: "¿Eliminar registro?",
      html: `Se eliminará <strong>${escaparHtml(r.nombre_registro)}</strong> de forma permanente.<br><small class="text-muted">Esta acción no se puede deshacer.</small>`,
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#dc3545",
      cancelButtonColor: "#6c757d",
      confirmButtonText: '<i class="fas fa-trash-alt me-1"></i> Eliminar',
      cancelButtonText: "Cancelar",
      focusCancel: true,
    }).then(function (res) {
      if (!res.isConfirmed) return;
      peticion("eliminar", { id: r.id_registro })
        .done(function (resp) {
          if (resp.estatus >= 1) {
            notificar(resp.mensaje);
            cargarRegistros();
          } else {
            showMessage("No se pudo eliminar", resp.mensaje, "warning");
          }
        })
        .fail(function (xhr) {
          const m = mensajeError(xhr, "No se pudo eliminar el registro.");
          if (m) showMessage("Error", m, "error");
        });
    });
  });

  // ---------------------------------------------------------------------
  // Filtros
  // ---------------------------------------------------------------------
  let temporizador;
  $("#filtroCatalogo").on("input", function () {
    clearTimeout(temporizador);
    const valor = this.value;
    temporizador = setTimeout(() => tabla.search(valor).draw(), 200);
  });
  $("#filtroEstadoCatalogo, #filtroUsoCatalogo").on("change", () => tabla.draw());
  $("#btnLimpiarCatalogo").on("click", function () {
    $("#filtroCatalogo, #filtroEstadoCatalogo, #filtroUsoCatalogo").val("");
    tabla.search("").draw();
  });

  // ---------------------------------------------------------------------
  // Exportar e imprimir (lo que se ve filtrado en pantalla)
  // ---------------------------------------------------------------------
  function datosExportables() {
    const columnas = [{ t: "Código", v: (r) => r.id_registro }, { t: esquema.etiqueta, v: (r) => r.nombre_registro }];
    esquema.campos.forEach((c) => columnas.push({ t: c.etiqueta, v: (r) => r[c.nombre] ?? "" }));
    if (esquema.tieneFecha) columnas.push({ t: "Creado", v: (r) => formatoFecha(r.fecha_creacion) });
    if (esquema.usos.length) columnas.push({ t: "En uso", v: (r) => Number(r.en_uso) || 0 });
    if (esquema.tieneEstado) columnas.push({ t: "Estado", v: (r) => (String(r.estado) === "1" ? "Activo" : "Inactivo") });
    const filas = tabla.rows({ search: "applied", order: "applied" }).data().toArray();
    return { columnas, filas };
  }

  $("#btnExportarCsv").on("click", function () {
    const { columnas, filas } = datosExportables();
    if (!filas.length) return notificar("No hay datos para exportar.", "info");
    const celda = (v) => `"${String(v ?? "").replace(/"/g, '""')}"`;
    const lineas = [columnas.map((c) => celda(c.t)).join(",")]
      .concat(filas.map((f) => columnas.map((c) => celda(c.v(f))).join(",")));
    const blob = new Blob(["﻿" + lineas.join("\r\n")], { type: "text/csv;charset=utf-8" });
    const enlace = document.createElement("a");
    enlace.href = URL.createObjectURL(blob);
    enlace.download = `${catalogo}_${fechaISO(new Date())}.csv`;
    document.body.appendChild(enlace);
    enlace.click();
    setTimeout(() => {
      URL.revokeObjectURL(enlace.href);
      enlace.remove();
    }, 500);
  });

  $("#btnImprimir").on("click", function () {
    const { columnas, filas } = datosExportables();
    if (!filas.length) return notificar("No hay datos para imprimir.", "info");
    const ventana = window.open("", "_blank");
    if (!ventana) return showMessage("Ventana bloqueada", "Permita las ventanas emergentes para imprimir.", "info");
    const encabezado = columnas.map((c) => `<th>${escaparHtml(c.t)}</th>`).join("");
    const cuerpo = filas.map((f) => `<tr>${columnas.map((c) => `<td>${escaparHtml(c.v(f))}</td>`).join("")}</tr>`).join("");
    ventana.document.write(`<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">
      <title>${escaparHtml(esquema.titulo)}</title>
      <style>
        body{font-family:Arial,Helvetica,sans-serif;margin:24px;color:#222}
        h2{margin:0 0 4px} small{color:#666}
        table{width:100%;border-collapse:collapse;margin-top:16px;font-size:13px}
        th,td{border:1px solid #ccc;padding:6px 8px;text-align:left}
        th{background:#f1f3f5}
      </style></head><body>
      <h2>CrediGest — ${escaparHtml(esquema.titulo)}</h2>
      <small>Generado el ${escaparHtml(new Date().toLocaleString("es-DO"))} · ${filas.length} registro(s)</small>
      <table><thead><tr>${encabezado}</tr></thead><tbody>${cuerpo}</tbody></table>
      </body></html>`);
    ventana.document.close();
    ventana.focus();
    ventana.print();
  });

  // Atajo: "N" abre un registro nuevo (si no se está escribiendo en un campo)
  $(document).on("keydown", function (e) {
    if (!puedeEditar || e.ctrlKey || e.metaKey || e.altKey) return;
    if ($(e.target).is("input, textarea, select") || $(".modal.show").length) return;
    if (e.key === "n" || e.key === "N") {
      e.preventDefault();
      abrirFormulario(null);
    }
  });

  // ---------------------------------------------------------------------
  // Inicio
  // ---------------------------------------------------------------------
  peticion("esquema", {}, "GET")
    .done(function (r) {
      if (!r.estatus) {
        showMessage("Error", r.mensaje || "No se pudo cargar el catálogo.", "error");
        return;
      }
      esquema = r;
      $("#nombreRegistroCatalogo").attr("maxlength", esquema.maxNombre);
      $("#etiquetaNombreCatalogo").text(esquema.etiqueta);
      $("#contenedorFiltroEstado").toggle(esquema.tieneEstado);
      if (!esquema.usos.length) $("#filtroUsoCatalogo").closest("[class*=col-]").hide();
      if (esquema.usos.length) {
        $("#subtituloCatalogo").text(`Administre las opciones disponibles. Se usan en: ${esquema.usos.join(", ")}.`);
      }
      construirCamposExtra();
      construirTabla();
      cargarRegistros();
    })
    .fail(function (xhr) {
      const m = mensajeError(xhr, "No se pudo cargar el catálogo.");
      if (m) showMessage("Error", m, "error");
    });
});
