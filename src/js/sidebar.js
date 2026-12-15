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

  $("#btnToggleSidebar").on("click", function () {
    if (esMovil()) {
      $sidebar.hasClass("abierto") ? cerrarMovil() : abrirMovil();
    } else {
      $sidebar.toggleClass("oculto");
      setTimeout(ajustarTablas, 320);
    }
  });

  $backdrop.on("click", cerrarMovil);
  $("#btnCerrarSidebar").on("click", cerrarMovil);

  $(document).on("keydown", function (e) {
    if (e.key === "Escape" && $sidebar.hasClass("abierto")) cerrarMovil();
  });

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
    const $submenu = $(this).closest(".collapse");
    if ($submenu.length) {
      $submenu.addClass("show");
      $sidebar.find(`[href="#${$submenu.attr("id")}"]`).attr("aria-expanded", "true").removeClass("collapsed");
    }
  });

  if (parametrosActuales.has("renovar")) {
    $sidebar.find(".nav-link.active").removeClass("active");
    $sidebar.find('[data-vista="prestamos-renovaciones"]').addClass("active");
  }

  const $listaMenu = $sidebar.find(".nav").first();
  const posicionGuardada = parseInt(sessionStorage.getItem("posicionMenu"), 10);
  if (posicionGuardada > 0) $listaMenu.scrollTop(posicionGuardada);
  const enlaceActivo = $sidebar.find(".nav-link.active").get(0);
  if (enlaceActivo && $listaMenu.length) {
    const caja = $listaMenu.get(0).getBoundingClientRect();
    const item = enlaceActivo.getBoundingClientRect();
    if (item.top < caja.top || item.bottom > caja.bottom) {
      enlaceActivo.scrollIntoView({ block: "center" });
    }
  }
  $(window).on("pagehide", function () {
    sessionStorage.setItem("posicionMenu", String($listaMenu.scrollTop() || 0));
  });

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
