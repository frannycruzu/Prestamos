$(function () {
  const $form = $("#formExpedienteCliente");
  if (!$form.length) return;

  const $limitInput = $("#limite_credito");
  const $modalForm = $("#formModalGarante");
  const $modal = $("#modalNuevoGaranteRapido");
  const $searchModal = $("#modalBuscarGarante");
  const phones = [];
  const relatives = [];
  const references = [];
  const guarantors = [];
  let submitAttempted = false;
  let guarantorSearchResults = [];

  const optionalGroups = [
    {
      ids: [
        "tmp_fam_nombre",
        "tmp_fam_parentesco",
        "tmp_fam_telefono",
        "tmp_fam_direccion",
      ],
      phoneIndex: 2,
      records: relatives,
      createRecord: function (values) {
        return {
          nombre: values[0],
          parentesco: values[1],
          telefono: normalizarTelefono(values[2]),
          direccion: values[3],
          cercano: $("#tmp_fam_cercano").prop("checked"),
        };
      },
    },
    {
      ids: ["tmp_ref_nombre", "tmp_ref_telefono"],
      phoneIndex: 1,
      records: references,
      createRecord: function (values) {
        return {
          nombre: values[0],
          telefono: normalizarTelefono(values[1]),
        };
      },
    },
  ];

  const listTables = [
    {
      selector: "#tablaFamiliares tbody",
      records: relatives,
      cells: (relative) => [
        relative.nombre,
        relative.parentesco,
        formatearTelefono(relative.telefono),
        relative.direccion,
        relative.cercano ? "Sí" : "No",
      ],
      centeredCells: [4],
    },
    {
      selector: "#tablaReferencias tbody",
      records: references,
      cells: (reference) => [
        reference.nombre,
        formatearTelefono(reference.telefono),
      ],
    },
    {
      selector: "#tablaGarantes tbody",
      records: guarantors,
      cells: (guarantor) => [
        guarantor.documento,
        guarantor.nombre,
        guarantor.telefono || "—",
        guarantor.fecha_asignacion || "Pendiente de guardar",
      ],
    },
  ];

  const fields = {
    personal: [
      "tipos_documentos_id",
      "numero_documento",
      "nombres_cliente",
      "apellidos_clientes",
      "fecha_nacimiento",
      "estado_civil",
      "nacionalidades_id",
      "direccion",
    ],
    clientPersonal: ["correo"],
    clientOptionalPersonal: ["referencia_direccion"],
    employment: [
      "empresa",
      "cargo",
      "tiempo_laborando",
      "sueldo",
      "telefono_empresa",
      "direccion_empresa",
    ],
  };

  // Obtiene el valor de un campo jQuery o de un campo identificado por ID
  function value(field) {
    const $field = typeof field === "string" ? $("#" + field) : field;
    const result = $field.val();
    return result == null ? "" : String(result).trim();
  }

  function normalizarTelefono(text) {
    return String(text || "").replace(/\D/g, "");
  }

  function normalizarSueldo(text) {
    return String(text || "").replace(/\D/g, "");
  }

  // Indica si el perfil seleccionado corresponde a un cliente
  function isClient() {
    return $("#perfilCliente").prop("checked");
  }

  // Actualiza las clases visuales de validación del campo
  function setFieldValidity($field, valid, shouldShow) {
    if (!$field.length || $field.prop("disabled")) return valid;
    if (shouldShow) {
      $field.toggleClass("is-valid", valid);
      $field.toggleClass("is-invalid", !valid);
    } else {
      $field.removeClass("is-valid is-invalid");
    }
    return valid;
  }

  // Valida requeridos, formatos y límites específicos de cada campo
  function validateInput($field, required, shouldShow) {
    if (!$field.length || $field.prop("disabled")) return true;

    const raw = value($field);
    const element = $field[0];
    let valid = !required || raw !== "";

    if (valid && raw !== "" && $field.attr("type") === "email") {
      valid = element.validity.valid;
    }
    if (valid && raw !== "" && $field.hasClass("documento")) {
      const selectorId = $field.attr("id") === "numero_documento"
        ? "tipos_documentos_id"
        : "modal_garante_tipos_documentos_id";
      valid = documentoValido(
        raw,
        esOpcionCedula($("#" + selectorId).find(":selected")[0]) ? "Cédula" : "Otro",
      );
    }
    if (valid && raw !== "" && $field.hasClass("solo-letras")) {
      valid = nombreValido(raw);
    }
    if (valid && raw !== "" && $field.hasClass("solo-numeros")) {
      valid = numeroValido(raw);
    }
    if (valid && raw !== "" && $field.attr("type") === "number") {
      valid =
        element.validity.valid &&
        Number.isFinite(Number(raw)) &&
        Number(raw) >= Number($field.attr("min") || 0);
    }
    if (valid && raw !== "" && $field.hasClass("telefono")) {
      valid = validarTelefono(normalizarTelefono(raw));
    }
    if (valid && raw !== "" && $field.attr("id") === "sueldo") {
      const salary = normalizarSueldo(raw);
      valid =
        numeroValido(salary) &&
        Number.isSafeInteger(Number(salary));
    }
    if (valid && $field.attr("id") === "tiempo_laborando") {
      const year = Number(raw);
      valid = year >= 1960 && year <= new Date().getFullYear();
    }
    if (valid && $field.attr("id") === "limite_credito") {
      valid = Number(raw.replace(/,/g, "")) > 0;
    }
    return setFieldValidity($field, valid, shouldShow);
  }

  // Valida un grupo de campos y devuelve si todos son válidos
  function validateFields(ids, required, shouldShow) {
    return ids.reduce(function (valid, id) {
      return validateInput($("#" + id), required, shouldShow) && valid;
    }, true);
  }

  // Refleja el resultado de validación en el botón de una pestaña
  function updateTabState(buttonId, valid, enabled) {
    const $button = $("#" + buttonId);
    if (!$button.length) return;

    const showState = submitAttempted && enabled;
    const invalid = showState && !valid;
    $button.toggleClass("text-danger", invalid);
    $button.toggleClass("border-danger", invalid);
    $button.toggleClass("text-success", showState && valid);
    $button.attr("aria-invalid", invalid ? "true" : "false");
    $button.attr("title", invalid ? "Falta completar esta sección" : "");
  }

  // Comprueba los teléfonos guardados y el teléfono que se está ingresando
  function validatePhoneTab(show) {
    const $number = $("#tmp_numero_telefono");
    const stagedNumber = value($number);
    const stagedDigits = normalizarTelefono(stagedNumber);
    const savedPhoneValid =
      phones.length > 0 &&
      phones.filter((phone) => phone.principal).length === 1 &&
      phones.every((phone) => validarTelefono(phone.numero));
    const stagedPhoneValid =
      stagedDigits === "" ||
      (validarTelefono(stagedDigits) &&
        !phones.some((phone) => phone.numero === stagedDigits));
    const valid =
      savedPhoneValid ||
      (phones.length === 0 && stagedPhoneValid && stagedDigits !== "");

    setFieldValidity(
      $number,
      validarTelefono(stagedDigits) &&
        !phones.some((phone) => phone.numero === stagedDigits),
      (show || $("#tab-telefonos").hasClass("active")) && stagedDigits !== "",
    );
    updateTabState("tab-telefonos-btn", valid, true);
    return valid;
  }

  // Valida los borradores opcionales de familiares y referencias
  function validateReferenceTab() {
    if (!isClient()) {
      updateTabState("tab-referencias-btn", true, false);
      return true;
    }

    let valid = true;

    optionalGroups.forEach(function (group) {
      const $inputs = group.ids.map((id) => $("#" + id));
      const values = $inputs.map(value);
      const hasDraft = values.some(Boolean);
      const groupValid =
        !hasDraft ||
        (
          values.every(Boolean) &&
          validarTelefono(normalizarTelefono(values[group.phoneIndex]))
        );

      $inputs.forEach(function ($input, index) {
        const fieldValid =
          values[index] !== "" &&
          (
            index !== group.phoneIndex ||
            validarTelefono(normalizarTelefono(values[index]))
          );
        setFieldValidity($input, fieldValid, submitAttempted || hasDraft);
      });
      valid = groupValid && valid;
    });

    updateTabState("tab-referencias-btn", valid, true);
    return valid;
  }

  // Exige al menos un garante cuando el perfil es de cliente
  function validateGuarantorTab() {
    const valid = !isClient() || guarantors.length > 0;
    updateTabState("tab-garantes-btn", valid, isClient());
    return valid;
  }

  // Combina la validación de todas las secciones del expediente
  function validateMainForm(show) {
    const client = isClient();
    const personalValid =
      validateFields(fields.personal, true, show) &&
      validateFields(fields.clientPersonal, client, show) &&
      validateFields(fields.clientOptionalPersonal, false, show);
    const employmentValid = validateFields(fields.employment, true, show);
    const creditValid = client
      ? validateInput($limitInput, true, show)
      : true;
    const phoneValid = validatePhoneTab(show);
    const referencesValid = validateReferenceTab();
    const guarantorValid = validateGuarantorTab();

    updateTabState("tab-personales-btn", personalValid, true);
    updateTabState("tab-laboral-btn", employmentValid, true);

    return (
      personalValid &&
      employmentValid &&
      creditValid &&
      phoneValid &&
      referencesValid &&
      guarantorValid
    );
  }

  // Abre la primera pestaña inválida y enfoca su primer campo pendiente
  function showFirstInvalidTab() {
    const tabs = [
      [
        "tab-personales-btn",
        fields.personal.concat(isClient() ? fields.clientPersonal : []),
      ],
      ["tab-telefonos-btn", []],
      ["tab-laboral-btn", fields.employment],
      ["tab-referencias-btn", []],
      ["tab-garantes-btn", []],
    ];
    const invalidTab = tabs.find(function (tab) {
      const $button = $("#" + tab[0]);
      return (
        $button.length &&
        !$button.closest(".nav-item").hasClass("d-none") &&
        $button.attr("aria-invalid") === "true"
      );
    });

    if (!invalidTab) return;
    bootstrap.Tab.getOrCreateInstance($("#" + invalidTab[0])[0]).show();

    const $firstInvalid = invalidTab[1]
      .map((id) => $("#" + id))
      .find(($field) => $field.length && $field.hasClass("is-invalid"));
    if ($firstInvalid) {
      $firstInvalid.trigger("focus");
    } else if (invalidTab[0] === "tab-telefonos-btn") {
      $("#tmp_numero_telefono").trigger("focus");
    }
  }

  // Activa campos y secciones según se registre un cliente o un garante
  function setProfile() {
    const client = isClient();
    if (
      !client &&
      $("#tab-referencias.active, #tab-garantes.active").length
    ) {
      bootstrap.Tab.getOrCreateInstance($("#tab-personales-btn")[0]).show();
    }

    $("#contenedorLimiteCredito").toggleClass("d-none", !client);
    $limitInput.prop("disabled", !client).prop("required", client);
    $(".solo-cliente").toggleClass("d-none", !client);
    $(
      "#tab-referencias input, #tab-referencias select, #tab-referencias textarea, " +
      "#tab-garantes input, #tab-garantes select, #tab-garantes textarea, #tab-garantes button",
    ).prop("disabled", !client);
    $(".solo-garante").toggleClass("d-none", client);
    $(".req-cliente").toggleClass("d-none", !client);

    fields.clientPersonal.forEach(function (id) {
      const $field = $("#" + id);
      $field.prop("disabled", !client).prop("required", client);
      if (!client) $field.removeClass("is-valid is-invalid");
    });
    fields.clientOptionalPersonal.forEach(function (id) {
      const $field = $("#" + id);
      $field.prop("disabled", !client);
      if (!client) $field.removeClass("is-valid is-invalid");
    });
    fields.employment.forEach(function (id) {
      $("#" + id).prop("required", true);
    });

    validateMainForm(submitAttempted);
  }

  // Añade una celda de texto a una fila, opcionalmente con una clase CSS
  function appendTextCell($row, text, className) {
    const $cell = $("<td>").text(text == null ? "" : String(text));
    if (className) $cell.addClass(className);
    $row.append($cell);
    return $cell;
  }

  // Añade a la fila el botón de acción para quitar su registro
  function appendRemoveButton($row, onClick) {
    const $button = $("<button>")
      .attr({
        type: "button",
        "aria-label": "Quitar registro",
      })
      .addClass("btn btn-outline-danger btn-sm")
      .append($("<i>").addClass("fa-solid fa-trash"))
      .on("click", onClick);
    appendTextCell($row, "", "text-center").append($button);
  }

  // Dibuja la tabla de teléfonos, permitiendo elegir el principal o quitarlo
  function renderPhones() {
    const $body = $("#tablaTelefonos tbody").empty();

    phones.forEach(function (phone, index) {
      const $row = $("<tr>");
      appendTextCell($row, phone.tipo);
      appendTextCell($row, formatearTelefono(phone.numero));

      const $principal = $("<td>").addClass("text-center");
      const $radio = $("<input>")
        .attr({
          type: "radio",
          name: "telefono_principal",
          "aria-label": "Teléfono principal",
        })
        .prop("checked", phone.principal)
        .on("change", function () {
          phones.forEach((item, itemIndex) => {
            item.principal = itemIndex === index;
          });
          renderPhones();
          validatePhoneTab(true);
        });
      $principal.append($radio);
      $row.append($principal);

      appendRemoveButton($row, function () {
        phones.splice(index, 1);
        renderPhones();
        validatePhoneTab(submitAttempted);
      });
      $body.append($row);
    });

    $("#badgeTelefonos").text(phones.length);
    validatePhoneTab(submitAttempted);
  }

  // Redibuja las tablas de familiares, referencias y garantes
  function renderListTables() {
    listTables.forEach(function (table) {
      const $body = $(table.selector).empty();
      table.records.forEach(function (record, index) {
        const $row = $("<tr>");
        table.cells(record).forEach(function (cell, cellIndex) {
          appendTextCell(
            $row,
            cell,
            table.centeredCells && table.centeredCells.includes(cellIndex)
              ? "text-center"
              : "",
          );
        });
        appendRemoveButton($row, function () {
          table.records.splice(index, 1);
          renderListTables();
        });
        $body.append($row);
      });
    });

    $("#badgeGarantes").text(guarantors.length);
    validateGuarantorTab();
  }

  // Normaliza y agrega un teléfono único, asignando el principal si corresponde
  function addPhone(phone, shouldRender) {
    const number = normalizarTelefono(phone.numero);
    if (!validarTelefono(number) || phones.some((item) => item.numero === number)) {
      return false;
    }

    const makePrincipal = phone.principal || phones.length === 0;
    if (makePrincipal) phones.forEach((item) => (item.principal = false));
    phones.push({
      tipo: phone.tipo,
      numero: number,
      principal: makePrincipal,
    });
    if (shouldRender !== false) renderPhones();
    return true;
  }

  // Valida y agrega un registro opcional desde sus campos temporales
  function addOptionalRecord(group, allowEmpty, render) {
    const values = group.ids.map(value);
    const hasDraft = values.some(Boolean);
    if (!hasDraft && allowEmpty) return true;

    const valid =
      values.every(Boolean) &&
      nombreValido(values[0]) &&
      validarTelefono(normalizarTelefono(values[group.phoneIndex]));
    group.ids.forEach(function (id, index) {
      const fieldValid =
        Boolean(values[index]) &&
        (
          index !== group.phoneIndex ||
          validarTelefono(normalizarTelefono(values[index]))
        );
      setFieldValidity($("#" + id), fieldValid, true);
    });
    if (!valid) return false;

    group.records.push(group.createRecord(values));
    group.ids.forEach((id) => $("#" + id).val(""));
    if (render) renderListTables();
    return true;
  }

  // Reemplaza las opciones de un selector con los registros recibidos
  function populateSelect($select, rows, idField, labelField) {
    $select.empty().append(
      $("<option>").val("").text("Seleccione..."),
    );
    rows.forEach(function (row) {
      $select.append(
        $("<option>").val(row[idField]).text(
          row[labelField] + (row.estado !== undefined && String(row.estado) === "0" ? " (inactivo)" : ""),
        ),
      );
    });
  }

  // Solicita los catálogos y los carga en los selectores del formulario
  function loadCatalogs() {
    return $.getJSON("../ajax/Clientes.php", { getCatalogosCliente: 1 })
      .then(function (response) {
        [
          [
            "#tipos_documentos_id",
            response.documentos,
            "id_tipo_documento",
            "nombre_documento",
          ],
          [
            "#nacionalidades_id",
            response.nacionalidades,
            "id_nacionalidad",
            "descripcion_nacionalidad",
          ],
          [
            "#modal_garante_tipos_documentos_id",
            response.documentos,
            "id_tipo_documento",
            "nombre_documento",
          ],
          [
            "#modal_garante_nacionalidades_id",
            response.nacionalidades,
            "id_nacionalidad",
            "descripcion_nacionalidad",
          ],
        ].forEach(function (catalog) {
          populateSelect(
            $(catalog[0]),
            catalog[1],
            catalog[2],
            catalog[3],
          );
        });
      });
  }

  // Aplica el formato correspondiente al tipo de documento seleccionado
  function formatDocument($input, $typeSelect) {
    const type = esOpcionCedula($typeSelect.find(":selected")[0]) ? "Cédula" : "Otro";
    const input = String($input.val() || "");

    if (type !== "Cédula") {
      $input
        .val(input.replace(/[^a-zA-Z0-9]/g, "").slice(0, 13))
        .attr("pattern", "[a-zA-Z0-9]{1,13}")
        .attr("inputmode", "text");
      return;
    }

    const digits = input.replace(/\D/g, "").slice(0, 11);
    const formatted = digits.length > 10
      ? digits.slice(0, 3) + "-" + digits.slice(3, 10) + "-" + digits.slice(10)
      : digits.length > 3
        ? digits.slice(0, 3) + "-" + digits.slice(3)
        : digits;
    $input
      .val(formatted)
      .attr("pattern", "[0-9]{3}-[0-9]{7}-[0-9]")
      .attr("inputmode", "numeric");
  }

  // Devuelve el documento sin separadores para enviarlo al servidor
  function normalizedDocument($input, $typeSelect) {
    formatDocument($input, $typeSelect);
    const type = esOpcionCedula($typeSelect.find(":selected")[0]) ? "Cédula" : "Otro";
    const input = String($input.val() || "");
    return type === "Cédula"
      ? input.replace(/\D/g, "")
      : input.replace(/[^a-zA-Z0-9]/g, "");
  }

  // Muestra los garantes encontrados y permite asociarlos al expediente
  function renderGuarantorSearch(rows) {
    const $body = $("#dtGarantesExistentes tbody").empty();

    rows.forEach(function (guarantor) {
      if (guarantors.some((item) => item.id === Number(guarantor.id_cliente))) {
        return;
      }

      const $row = $("<tr>");
      appendTextCell($row, guarantor.numero_documento);
      appendTextCell($row, guarantor.nombres_cliente);
      appendTextCell($row, guarantor.apellidos_clientes);
      appendTextCell($row, guarantor.telefono || "—");
      appendTextCell(
        $row,
        Number(guarantor.es_cliente) === 1 ? "Cliente" : "Solo garante",
      );

      const $button = $("<button>")
        .attr("type", "button")
        .addClass("btn btn-primary btn-sm")
        .text("Asociar")
        .on("click", function () {
          guarantors.push({
            id: Number(guarantor.id_cliente),
            documento: guarantor.numero_documento,
            nombre:
              guarantor.nombres_cliente + " " + guarantor.apellidos_clientes,
            telefono: guarantor.telefono,
          });
          renderListTables();
          bootstrap.Modal.getOrCreateInstance($searchModal[0]).hide();
          renderGuarantorSearch(guarantorSearchResults);
        });
      appendTextCell($row, "", "text-center").append($button);
      $body.append($row);
    });
  }

  // Busca garantes en el servidor usando el término ingresado
  function searchGuarantors() {
    return $.getJSON("../ajax/Clientes.php", {
      buscarGarantes: 1,
      termino: value("buscarGaranteTexto"),
      excluir: value("id_cliente"),
    }).then(function (response) {
      guarantorSearchResults = response.data || [];
      renderGuarantorSearch(guarantorSearchResults);
    });
  }

  // Instala una sola vez los filtros de letras y números en los campos
  function installInputFilters() {
    $(".solo-letras, .solo-numeros").each(function () {
      const $input = $(this);
      if ($input.attr("data-filtro-entrada-instalado") === "true") return;

      const type = $input.hasClass("solo-letras") ? "letras" : "numeros";
      $input.on("input", function () {
        const current = String($input.val() || "");
        const cursor = this.type === "number" ? null : this.selectionStart;
        const cleaned = sanitizarEntrada(current, type);
        if (cleaned === current) return;

        $input.val(cleaned);
        if (cursor !== null) {
          const cleanCursor = sanitizarEntrada(
            current.slice(0, cursor),
            type,
          ).length;
          this.setSelectionRange(cleanCursor, cleanCursor);
        }
      });
      $input.attr("data-filtro-entrada-instalado", "true");
    });
  }

  // Conecta el formateo del documento con la entrada y el cambio de tipo
  function installDocumentFormatting($input, $typeSelect) {
    $input.on("input", function () {
      formatDocument($input, $typeSelect);
    });
    $typeSelect.on("change", function () {
      formatDocument($input, $typeSelect);
    });
  }

  function installPhoneFormatting() {
    const $phoneInputs = $(
      "#tmp_numero_telefono, #telefono_empresa, " +
      "#tmp_fam_telefono, #tmp_ref_telefono",
    );
    $phoneInputs.on("input", function () {
      const input = this;
      const current = String($(input).val() || "");
      const digitsBeforeCursor = normalizarTelefono(
        current.slice(0, input.selectionStart),
      ).length;
      const formatted = formatearTelefono(current);
      $(input).val(formatted);

      let cursor = 0;
      let digitsSeen = 0;
      while (cursor < formatted.length && digitsSeen < digitsBeforeCursor) {
        if (/\d/.test(formatted[cursor])) digitsSeen++;
        cursor++;
      }
      input.setSelectionRange(cursor, cursor);
    });
    $phoneInputs.each(function () {
      $(this).val(formatearTelefono($(this).val()));
    });
  }

  function installSalaryFormatting() {
    const $salary = $("#sueldo");
    $salary.on("input", function () {
      const input = this;
      const current = String($salary.val() || "");
      const digitsBeforeCursor = normalizarSueldo(
        current.slice(0, input.selectionStart),
      ).length;
      const digits = normalizarSueldo(current).slice(0, 15);
      const formatted = digits.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
      $salary.val(formatted);

      let cursor = 0;
      let digitsSeen = 0;
      while (cursor < formatted.length && digitsSeen < digitsBeforeCursor) {
        if (/\d/.test(formatted[cursor])) digitsSeen++;
        cursor++;
      }
      input.setSelectionRange(cursor, cursor);
    });
    $salary.val(
      normalizarSueldo($salary.val()).replace(/\B(?=(\d{3})+(?!\d))/g, ","),
    );
  }

  // Valida, guarda y asocia el garante creado desde el modal rápido
  function submitQuickGuarantor(event) {
    event.preventDefault();
    $modalForm.addClass("was-validated");

    let valid = true;
    $modalForm.find("[required]").each(function () {
      valid = validateInput($(this), true, true) && valid;
    });
    if (!valid || !$modalForm[0].checkValidity()) {
      const $activeInvalid = $modalForm.find(".is-invalid").first();
      if ($activeInvalid.length) {
        const $pane = $activeInvalid.closest(".tab-pane");
        const $tab = $pane.length
          ? $('[data-bs-target="#' + $pane.attr("id") + '"]')
          : $();
        if ($tab.length) {
          bootstrap.Tab.getOrCreateInstance($tab[0]).show();
        }
        $activeInvalid.trigger("focus");
      }
      return;
    }

    const data = {
      tipos_documentos_id: value("modal_garante_tipos_documentos_id"),
      numero_documento: normalizedDocument(
        $("#modal_garante_numero_documento"),
        $("#modal_garante_tipos_documentos_id"),
      ),
      telefono: value("modal_garante_telefono"),
      tipo_telefono: value("modal_garante_tipo_telefono"),
      nombres_cliente: value("modal_garante_nombres_cliente"),
      apellidos_clientes: value("modal_garante_apellidos_clientes"),
      fecha_nacimiento: value("modal_garante_fecha_nacimiento"),
      estado_civil: value("modal_garante_estado_civil"),
      nacionalidades_id: value("modal_garante_nacionalidades_id"),
      direccion: value("modal_garante_direccion"),
      empresa: value("modal_garante_empresa"),
      cargo: value("modal_garante_cargo"),
      tiempo_laborando: value("modal_garante_tiempo_laborando"),
      sueldo: value("modal_garante_sueldo"),
      telefono_empresa: value("modal_garante_telefono_empresa"),
      direccion_empresa: value("modal_garante_direccion_empresa"),
    };

    $.ajax({
      type: "POST",
      url: "../ajax/Clientes.php",
      data: { crearGaranteRapido: 1, garante: JSON.stringify(data) },
      dataType: "json",
      success: function (response) {
        if (response.status !== "ok") {
          Swal.fire("No se pudo guardar", response.message, "error");
          return;
        }

        guarantors.push(response.garante);
        renderListTables();
        $modalForm[0].reset();
        $modalForm.removeClass("was-validated");
        $modalForm.find(".is-valid, .is-invalid")
          .removeClass("is-valid is-invalid");
        bootstrap.Modal.getOrCreateInstance($modal[0]).hide();
      },
      error: function (xhr) {
        const message = xhr.responseJSON && xhr.responseJSON.message
          ? xhr.responseJSON.message
          : "Ocurrió un error al guardar el garante.";
        Swal.fire("Error", message, "error");
      },
    });
  }

  // Valida y envía al servidor el expediente completo del cliente o garante
  function saveExpedient(event) {
    event.preventDefault();
    submitAttempted = true;

    const $pendingNumber = $("#tmp_numero_telefono");
    const pendingNumber = value($pendingNumber);
    const phoneDraftValid =
      !pendingNumber ||
      addPhone(
        {
          tipo: value("tmp_tipo_telefono"),
          numero: pendingNumber,
          principal: $("#tmp_principal_telefono").prop("checked"),
        },
        false,
      );
    if (phoneDraftValid && pendingNumber) $pendingNumber.val("");

    const optionalDraftsValid = optionalGroups.every(function (group) {
      return addOptionalRecord(group, true, false);
    });
    if (phoneDraftValid) renderPhones();
    if (optionalDraftsValid) {
      renderListTables();
    }

    if (!validateMainForm(true)) {
      showFirstInvalidTab();
      Swal.fire(
        "Formulario incompleto",
        "Revise las secciones marcadas en rojo y complete los datos requeridos.",
        "warning",
      );
      return;
    }
    if (!phoneDraftValid) {
      bootstrap.Tab.getOrCreateInstance($("#tab-telefonos-btn")[0]).show();
      Swal.fire(
        "Teléfono incompleto",
        "Complete o elimine el teléfono que está ingresando antes de guardar.",
        "warning",
      );
      return;
    }

    const client = isClient();
    const payload = {
      id_cliente: Number(value("id_cliente")),
      tipo_perfil: client ? "cliente" : "garante",
      estado: value("estado"),
      tipos_documentos_id: value("tipos_documentos_id"),
      numero_documento: normalizedDocument(
        $("#numero_documento"),
        $("#tipos_documentos_id"),
      ),
      nombres_cliente: value("nombres_cliente"),
      apellidos_clientes: value("apellidos_clientes"),
      fecha_nacimiento: value("fecha_nacimiento"),
      estado_civil: value("estado_civil"),
      nacionalidades_id: value("nacionalidades_id"),
      correo: value("correo"),
      direccion: value("direccion"),
      referencia_direccion: value("referencia_direccion"),
      limite_credito: client ? value("limite_credito").replace(/,/g, "") : null,
      empresa: Object.fromEntries(
        fields.employment.map((id) => [id, value(id)]),
      ),
      telefonos: phones,
      familiares: client ? relatives : [],
      referencias: client ? references : [],
      garantes: client ? guarantors.map((item) => item.id) : [],
    };
    payload.empresa.sueldo = normalizarSueldo(payload.empresa.sueldo);
    payload.empresa.telefono_empresa = normalizarTelefono(
      payload.empresa.telefono_empresa,
    );
    const $submitButton = $form.find('button[type="submit"]');
    $submitButton.prop("disabled", true);

    $.ajax({
      type: "POST",
      url: "../ajax/Clientes.php",
      data: { guardarExpediente: 1, expediente: JSON.stringify(payload) },
      dataType: "json",
      success: function (response) {
        if (response.status !== "ok") {
          Swal.fire("No se pudo guardar", response.message, "error");
          $submitButton.prop("disabled", false);
          return;
        }

        Swal.fire("Guardado", response.message, "success").then(function () {
          window.location.href = "consultarCliente.php";
        });
      },
      error: function (xhr) {
        const message = xhr.responseJSON && xhr.responseJSON.message
          ? xhr.responseJSON.message
          : "Ocurrió un error al guardar el expediente.";
        Swal.fire("Error", message, "error");
        $submitButton.prop("disabled", false);
      },
    });
  }

  // Formatea el límite de crédito con separadores y dos decimales.
  function installCreditFormatting() {
    $limitInput.on("input", function () {
      const raw = String($limitInput.val() || "")
        .replace(/[^0-9.]/g, "")
        .split(".");
      if (!raw[0]) {
        $limitInput.val("");
        return;
      }

      let integer = raw[0].replace(/^0+(?=\d)/, "");
      integer = integer.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
      $limitInput.val(
        raw.length > 1
          ? integer + "." + raw.slice(1).join("").slice(0, 2)
          : integer,
      );
    });

    $limitInput.on("blur", function () {
      const raw = String($limitInput.val() || "");
      const number = Number(raw.replace(/,/g, ""));
      if (raw && Number.isFinite(number)) {
        $limitInput.val(
          new Intl.NumberFormat("es-DO", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
          }).format(number),
        );
      }
    });
  }

  // Recupera un expediente existente y carga sus datos relacionados
  function loadExisting() {
    const id = Number(value("id_cliente"));
    if (!id) return Promise.resolve();

    return $.getJSON("../ajax/Clientes.php", {
      getDetalleCliente: 1,
      idCliente: id,
    }).then(function (response) {
      if (response.status !== "ok") {
        throw new Error(response.message || "No se pudo cargar el expediente.");
      }

      const client = response.cliente;
      $("#" + (client.limite_credito === null ? "perfilGarante" : "perfilCliente"))
        .prop("checked", true);
      [
        "tipos_documentos_id",
        "numero_documento",
        "nombres_cliente",
        "apellidos_clientes",
        "fecha_nacimiento",
        "estado_civil",
        "nacionalidades_id",
        "correo",
        "direccion",
        "referencia_direccion",
        "estado",
      ].forEach(function (idField) {
        const $field = $("#" + idField);
        if (
          $field.length &&
          client[idField] !== undefined &&
          client[idField] !== null
        ) {
          $field.val(client[idField]);
        }
      });

      formatDocument($("#numero_documento"), $("#tipos_documentos_id"));
      $limitInput.val(
        client.limite_credito === null ? "" : client.limite_credito,
      ).trigger("blur");

      if (response.empresa) {
        fields.employment.forEach(function (idField) {
          const $field = $("#" + idField);
          if ($field.length && response.empresa[idField] !== undefined) {
            const fieldValue = idField === "telefono_empresa"
              ? normalizarTelefono(response.empresa[idField])
              : response.empresa[idField];
            $field.val(fieldValue);
          }
        });
      }
      $("#sueldo").val(
        response.empresa
          ? normalizarSueldo(response.empresa.sueldo).replace(
            /\B(?=(\d{3})+(?!\d))/g,
            ",",
          )
          : "",
      );
      $("#telefono_empresa").val(
        formatearTelefono($("#telefono_empresa").val()),
      );

      response.telefonos.forEach(function (phone) {
        addPhone(
          {
            tipo: phone.tipo_telefono,
            numero: phone.numero,
            principal: Number(phone.principal) === 1,
          },
          false,
        );
      });
      relatives.push(...response.familiares.map((item) => {
        const $relationship = $("#tmp_fam_parentesco");
        if (!$relationship.find("option").filter(function () {
          return $(this).val() === item.parentesco;
        }).length) {
          $relationship.append(
            $("<option>").val(item.parentesco).text(item.parentesco),
          );
        }
        return {
          nombre: item.nombre,
          parentesco: item.parentesco,
          telefono: normalizarTelefono(item.telefono),
          direccion: item.direccion,
          cercano: Number(item.cercano) === 1,
        };
      }));
      references.push(...response.referencias.map((item) => ({
        nombre: item.nombre,
        telefono: normalizarTelefono(item.telefono),
      })));
      guarantors.push(...response.garantes.map((item) => ({
        id: Number(item.id_garante),
        documento: item.numero_documento,
        nombre: item.nombre_completo,
        telefono: item.telefono,
        fecha_asignacion: item.fecha_asignacion,
      })));

      renderPhones();
      renderListTables();
    });
  }

  // Registra los eventos e inicia la carga de catálogos y datos existentes
  function initialize() {
    installInputFilters();
    installCreditFormatting();
    installPhoneFormatting();
    installSalaryFormatting();
    installDocumentFormatting(
      $("#numero_documento"),
      $("#tipos_documentos_id"),
    );
    installDocumentFormatting(
      $("#modal_garante_numero_documento"),
      $("#modal_garante_tipos_documentos_id"),
    );

    $("#btnAgregarTelefono").on("click", function () {
      const $number = $("#tmp_numero_telefono");
      const number = value($number);
      const valid = validarTelefono(normalizarTelefono(number));
      setFieldValidity($number, valid, true);
      if (!valid) return;

      const $principal = $("#tmp_principal_telefono");
      const added = addPhone({
        tipo: value("tmp_tipo_telefono"),
        numero: number,
        principal: $principal.prop("checked"),
      });
      if (!added) {
        setFieldValidity($number, false, true);
        return;
      }

      $number.val("");
      $principal.prop("checked", phones.length === 0);
    });

    $("#btnAgregarFamiliar").on("click", function () {
      addOptionalRecord(optionalGroups[0], false, true);
    });
    $("#btnAgregarReferencia").on("click", function () {
      addOptionalRecord(optionalGroups[1], false, true);
    });

    $("#buscarGaranteTexto").on("input", searchGuarantors);
    $searchModal.on("shown.bs.modal", searchGuarantors);
    $modalForm.on("submit", submitQuickGuarantor);

    $form.on("input", "input, select, textarea", function () {
      validateMainForm(submitAttempted);
    });
    $form.on("focusout", "input, select, textarea", function () {
      const $field = $(this);
      const required = $field.prop("required");
      if (required || value($field) !== "") {
        validateMainForm(false);
        validateInput($field, required, true);
      }
    });
    $("#perfilCliente, #perfilGarante").on("change", setProfile);
    $form.on("submit", saveExpedient);

    setProfile();
    loadCatalogs()
      .then(loadExisting)
      .then(function () {
        setProfile();
        validateMainForm(false);
      })
      .catch(function (error) {
        Swal.fire(
          "Error de carga",
          error.message || "No se pudieron cargar los datos del expediente.",
          "error",
        );
      });
  }

  initialize();
});
