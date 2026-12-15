// Comportamiento del menú lateral y de la barra superior (común a todas las páginas)
$(function () {
  const $sidebar = $("#sidebar");
  const $backdrop = $("#sidebarBackdrop");
  const esMovil = () => window.matchMedia("(max-width: 991.98px)").matches;

  function abrirMovil() {
    $sidebar.addClass("abierto");
    $backdrop.addClass("visible");
    $("body").addClass("sidebar-abierto");
  }

  function cerrarMovil() {
    $sidebar.removeClass("abierto");
    $backdrop.removeClass("visible");
    $("body").removeClass("sidebar-abierto");
  }

  // Botón hamburguesa: en escritorio oculta/muestra la columna; en móvil abre el panel
  $("#btnToggleSidebar").on("click", function () {
    if (esMovil()) {
      $sidebar.hasClass("abierto") ? cerrarMovil() : abrirMovil();
    } else {
      $sidebar.toggleClass("oculto");
      // Recalcula el ancho de las tablas visibles al terminar la animación
      setTimeout(ajustarTablas, 320);
    }
  });

  $backdrop.on("click", cerrarMovil);
  $("#btnCerrarSidebar").on("click", cerrarMovil);

  $(document).on("keydown", function (e) {
    if (e.key === "Escape" && $sidebar.hasClass("abierto")) cerrarMovil();
  });

  // Al pasar de móvil a escritorio se limpia el estado del panel flotante
  $(window).on("resize", function () {
    if (!esMovil()) cerrarMovil();
    clearTimeout(window.__timerAjusteTablas);
    window.__timerAjusteTablas = setTimeout(ajustarTablas, 200);
  });

  function ajustarTablas() {
    if ($.fn.dataTable) {
      $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    }
  }

  // Marca como activa la opción del menú que corresponde a la página actual
  // Si el enlace lleva parámetros (?catalogo=...), también deben coincidir.
  const rutaActual = window.location.pathname.replace(/\/+$/, "").toLowerCase();
  const parametrosActuales = new URLSearchParams(window.location.search);
  $sidebar.find(".nav-link[href]").each(function () {
    const href = $(this).attr("href");
    if (!href || href.charAt(0) === "#") return;
    const destino = new URL(href, window.location.href);
    if (destino.pathname.toLowerCase() !== rutaActual) return;
    let coincide = true;
    destino.searchParams.forEach(function (valor, clave) {
      if (parametrosActuales.get(clave) !== valor) coincide = false;
    });
    if (!coincide) return;
    $(this).addClass("active");
    // Abre el submenú que contiene la opción activa
    const $submenu = $(this).closest(".collapse");
    if ($submenu.length) {
      $submenu.addClass("show");
      $sidebar.find(`[href="#${$submenu.attr("id")}"]`).attr("aria-expanded", "true").removeClass("collapsed");
    }
  });

  // Al renovar se usa la pantalla de Apertura, pero en el menú se marca "Renovaciones"
  if (parametrosActuales.has("renovar")) {
    $sidebar.find(".nav-link.active").removeClass("active");
    $sidebar.find('[data-vista="prestamos-renovaciones"]').addClass("active");
  }

  // Fecha actual en la barra superior
  const $fecha = $("#fechaActual");
  if ($fecha.length) {
    const texto = new Date().toLocaleDateString("es-DO", {
      weekday: "long",
      year: "numeric",
      month: "long",
      day: "numeric",
    });
    $fecha.text(texto.charAt(0).toUpperCase() + texto.slice(1));
  }
});
