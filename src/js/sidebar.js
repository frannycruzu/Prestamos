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
  const rutaActual = window.location.pathname.replace(/\/+$/, "").toLowerCase();
  $sidebar.find(".nav-link[href]").each(function () {
    const href = $(this).attr("href");
    if (!href || href.charAt(0) === "#") return;
    const ruta = new URL(href, window.location.href).pathname.toLowerCase();
    if (ruta === rutaActual) {
      $(this).addClass("active");
    }
  });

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
