const regexClave = /^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/;
const regexCorreo = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;

// icon: success, error, warning, info, question
function showMessage(title, message = "", icon = "info", allowEnterKey = true) {
  return Promise.resolve(
    Swal.fire({
      title: title,
      text: message,
      icon: icon,
      showCancelButton: false,
      confirmButtonText: "Ok",
      confirmButtonColor: "#0d6efd",
      allowEnterKey: allowEnterKey,
    }).then((result) => {
      return result;
    }),
  );
}

function showConfirmationMessage(
  title,
  message,
  icon,
  yesText = "Yes",
  noText = "No",
) {
  return Promise.resolve(
    Swal.fire({
      title: title,
      text: message,
      icon: icon,
      showCancelButton: true,
      confirmButtonColor: "#007bff",
      cancelButtonColor: "#dc3545",
      confirmButtonText: `${yesText} <i class="fa-regular fa-thumbs-up"></i>`,
      cancelButtonText: `${noText} <i class="fas fa-circle-xmark"></i>`,
    }).then((result) => {
      if (result.isConfirmed) {
        return true;
      } else {
        return false;
      }
    }),
  );
}

function validarInputVacios(forulario) {
  let cont = 0;
  $.each(forulario, function (i, d) {
    if (!$(d).prop("disabled") && $(d).attr("type") !== "hidden") {
      if ($(d).val() == "" || $(d).val() == null) {
        $(d).addClass("is-invalid").removeClass("is-valid");
        cont++;
      } else {
        $(d).removeClass("is-invalid").addClass("is-valid");
      }
    }
  });

  if (cont > 0) {
    return false;
  } else {
    return true;
  }
}

function validarPass(texto) {
  return regexClave.test(texto);
}
function validarCorreo(texto) {
  return regexCorreo.test(texto);
}

// Elimina caracteres no permitidos para filtrar letras o números mientras se escribe
function sanitizarEntrada(texto, tipo) {
  if (tipo === "letras") {
    return texto.replace(/[^\p{L}\s'-]/gu, "");
  }
  if (tipo === "numeros") {
    return texto.replace(/\D/g, "");
  }
  return texto;
}

// Comprueba que un nombre contenga solo letras, espacios, apóstrofes o guiones
function nombreValido(texto) {
  return /^[\p{L}\s'-]+$/u.test(texto);
}

// Comprueba que el valor contenga únicamente dígitos
function numeroValido(texto) {
  return /^\d+$/.test(texto);
}

// Comprueba que un teléfono tenga entre 7 y 15 dígitos
function validarTelefono(texto) {
  return texto.length >= 7 && texto.length <= 15 && numeroValido(texto);
}

function formatearTelefono(texto) {
  const digits = String(texto || "").replace(/\D/g, "").slice(0, 15);
  if (digits.length <= 3) return digits;
  if (digits.length === 7) {
    return digits.slice(0, 3) + "-" + digits.slice(3);
  }
  if (digits.length <= 6) {
    return digits.slice(0, 3) + "-" + digits.slice(3);
  }
  return digits.slice(0, 3) + "-" + digits.slice(3, 6) + "-" + digits.slice(6);
}

// La Cédula es el tipo de documento con id 1 (aunque se le cambie el nombre en Tablas Auxiliares)
function esOpcionCedula(opcion) {
  if (!opcion) return false;
  return String(opcion.value) === "1" || opcion.text.replace(/\s*\(inactivo\)$/i, "").trim() === "Cédula";
}

// Aplica al documento el filtro, formato e indicaciones de entrada según su tipo
function validarTipoDocumento(input, selectorDocumento) {
  const opcion = selectorDocumento.options[selectorDocumento.selectedIndex];
  if (!esOpcionCedula(opcion)) {
    input.value = input.value.replace(/[^a-zA-Z0-9]/g, "").slice(0, 13);
    input.pattern = "[a-zA-Z0-9]{1,13}";
    input.inputMode = "text";
    return;
  }

  const documento = input.value.replace(/\D/g, "").slice(0, 11);
  input.pattern = "[0-9]{3}-[0-9]{7}-[0-9]";
  input.inputMode = "numeric";
  input.value =
    documento.length > 10
      ? `${documento.slice(0, 3)}-${documento.slice(3, 10)}-${documento.slice(10)}`
      : documento.length > 3
        ? `${documento.slice(0, 3)}-${documento.slice(3)}`
        : documento;
}

// Conecta el formato del documento a los cambios del campo y del tipo seleccionado
function instalarFormatoDocumento(input, selectorDocumento) {
  input.addEventListener("input", function () {
    validarTipoDocumento(input, selectorDocumento);
  });
  selectorDocumento.addEventListener("change", function () {
    validarTipoDocumento(input, selectorDocumento);
  });
}

// Devuelve el documento sin separadores para enviarlo o guardarlo.
function documentoNormalizado(input, selectorDocumento) {
  validarTipoDocumento(input, selectorDocumento);
  const opcion = selectorDocumento.options[selectorDocumento.selectedIndex];
  if (esOpcionCedula(opcion)) {
    return input.value.replace(/\D/g, "");
  }
  return input.value.replace(/[^a-zA-Z0-9]/g, "");
}

// Comprueba la estructura requerida para una cédula o un pasaporte
function documentoValido(documento, tipoDocumento) {
  if (tipoDocumento === "Cédula") {
    return /^\d{3}-\d{7}-\d$/.test(documento);
  }
  return /^[a-zA-Z0-9]{1,13}$/.test(documento);
}

// Agrega una sola vez filtros que eliminan caracteres no permitidos en campos de letras o números
function instalarFiltrosEntrada(root = document) {
  root
    .querySelectorAll(".solo-letras, .solo-numeros")
    .forEach(function (elemento) {
      if (elemento.dataset.filtroEntradaInstalado === "true") return;
      const tipo = elemento.classList.contains("solo-letras")
        ? "letras"
        : "numeros";
      elemento.addEventListener("input", function () {
        const valor = elemento.value;
        const cursor =
          elemento.type === "number" ? null : elemento.selectionStart;
        const limpio = sanitizarEntrada(valor, tipo);
        if (limpio === valor) return;
        elemento.value = limpio;
        if (cursor !== null) {
          const cursorLimpio = sanitizarEntrada(
            valor.slice(0, cursor),
            tipo,
          ).length;
          elemento.setSelectionRange(cursorLimpio, cursorLimpio);
        }
      });
      elemento.dataset.filtroEntradaInstalado = "true";
    });
}

function limpiarFormulario(f) {
  $(f)
    .find("input, select")
    .val("")
    .removeClass("is-valid")
    .removeClass("is-invalid");
}

function getTipoPrestamo() {
  return $.ajax({
    type: "POST",
    url: "../ajax/Prestamos.php",
    data: { getTipoPrestamo: 1 },
    dataType: "json",
  });
}

function getTipoAmortizacion() {
  return $.ajax({
    type: "POST",
    url: "../ajax/Prestamos.php",
    data: { getTipoAmortizacion: 1 },
    dataType: "json",
  });
}

function getTipoCuota() {
  return $.ajax({
    type: "POST",
    url: "../ajax/Prestamos.php",
    data: { getTipoCuota: 1 },
    dataType: "json",
  });
}

function getTipoPago() {
  return $.ajax({
    type: "POST",
    url: "../ajax/Prestamos.php",
    data: { getTipoPago: 1 },
    dataType: "json",
  });
}


function getFormasPago() {
  return $.ajax({
    type: "POST",
    url: "../ajax/Prestamos.php",
    data: { getFormasPago: 1 },
    dataType: "json",
  });
}

// Formatea el límite de crédito para mostrarlo en pesos sin cambiar su valor numérico
function formatearMoneda(data, type = "display") {
  if (data === null || data === undefined || data === "") {
    return "RD$ 0.00";
  }

  if (type !== "display") {
    return data;
  }

  return (
    "RD$ " +
    Number(data).toLocaleString("es-DO", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    })
  );
}

// Convierte "YYYY-MM-DD" (o "YYYY-MM-DD HH:MM:SS") en una fecha LOCAL.
// new Date("2026-01-15") la interpreta en UTC y en RD (UTC-4) muestra el día anterior.
function fechaLocal(valor) {
  if (valor instanceof Date) return new Date(valor.getTime());
  const m = String(valor || "").match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?/);
  if (!m) return new Date(valor);
  return new Date(+m[1], +m[2] - 1, +m[3], +(m[4] || 0), +(m[5] || 0), +(m[6] || 0));
}

// Devuelve la fecha como "YYYY-MM-DD" usando la hora local (no UTC)
function fechaISO(fecha) {
  const f = fechaLocal(fecha);
  return `${f.getFullYear()}-${String(f.getMonth() + 1).padStart(2, "0")}-${String(f.getDate()).padStart(2, "0")}`;
}

// Devuelve la fecha como "dd/mm/yyyy". Acepta un Date o un texto "YYYY-MM-DD".
function formatoFecha(fechaActual) {
  if (fechaActual === null || fechaActual === undefined || fechaActual === "") return "";
  const f = fechaLocal(fechaActual);
  if (isNaN(f.getTime())) return String(fechaActual);
  return `${String(f.getDate()).padStart(2, "0")}/${String(f.getMonth() + 1).padStart(2, "0")}/${f.getFullYear()}`;
}

// Escapa texto antes de insertarlo como HTML (evita romper la tabla o inyectar código)
function escaparHtml(texto) {
  return String(texto === null || texto === undefined ? "" : texto)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

// Si el servidor responde que la sesión expiró, se envía al usuario al login
$(document).ajaxError(function (evento, xhr) {
  if (xhr && xhr.status === 401) {
    Swal.fire({
      icon: "info",
      title: "Sesión expirada",
      text: "Su sesión terminó. Inicie sesión nuevamente.",
      confirmButtonText: "Ir al login",
    }).then(function () {
      const base = $('meta[name="base-url"]').attr("content") || "";
      window.location.href = base + "/login.php";
    });
  }
});
