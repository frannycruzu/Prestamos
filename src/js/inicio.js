$(document).ready(function () {
  const esAdmin = $("#rol_usuario_actual").val() === "Administrador";
  const e = escaparHtml;

  $.ajax({
    type: "POST",
    url: "ajax/Inicio.php",
    data: { cargarResumenGeneral: 1 },
    dataType: "json",
    success: function (res) {
      if (res.status !== "ok") return;

      // 1. Llenar KPIs
      const k = res.kpis;
      if (esAdmin) {
        $("#kpi_cartera_activa").text(formatearMoneda(k.cartera_activa));
        $("#kpi_prestamos_activos").text(
          `${k.total_activos} préstamo(s) activo(s)`,
        );
      }
      $("#kpi_recaudado_hoy").text(formatearMoneda(k.recaudado_hoy));
      $("#kpi_recibos_hoy").text(`${k.recibos_hoy} recibo(s) emitido(s)`);

      $("#kpi_proyectado_hoy").text(formatearMoneda(k.proyectado_hoy));
      $("#kpi_cuotas_hoy").text(`${k.cuotas_hoy} cuota(s) programada(s)`);

      $("#kpi_monto_vencido").text(formatearMoneda(k.monto_vencido));
      $("#kpi_cuotas_vencidas").text(`${k.cuotas_vencidas} cuota(s) en atraso`);

      // 2. Renderizar Tabla de Cuotas Vencidas
      let htmlVencidas = "";
      if (!res.vencidas || res.vencidas.length === 0) {
        htmlVencidas = `<tr><td colspan="7" class="text-center text-muted py-3">No hay cuotas vencidas actualmente.</td></tr>`;
      } else {
        res.vencidas.forEach((v) => {
          htmlVencidas += `
                        <tr>
                            <td class="fw-bold">#${e(v.numero_prestamo)}</td>
                            <td>${e(v.cliente)}</td>
                            <td>${v.telefono ? `<a href="tel:${e(v.telefono)}" class="text-decoration-none">${e(formatearTelefono(v.telefono))}</a>` : "-"}</td>
                            <td class="text-center">${e(v.numero_cuota)}</td>
                            <td class="text-center"><span class="badge bg-danger">${e(v.dias_atraso)} d</span></td>
                            <td class="text-end fw-bold text-danger">${formatearMoneda(v.balance)}</td>
                            <td class="text-center">
                                <a href="Caja/cobrosPrestamos.php?prestamo_id=${encodeURIComponent(v.id_prestamos)}" class="btn btn-outline-success btn-xs" title="Registrar Cobro">
                                    <i class="fa-solid fa-dollar-sign"></i>
                                </a>
                            </td>
                        </tr>`;
        });
      }
      $("#tbodyCuotasVencidas").html(htmlVencidas);

      // 3. Renderizar Tabla de Próximos Vencimientos
      let htmlProximos = "";
      if (!res.proximos || res.proximos.length === 0) {
        htmlProximos = `<tr><td colspan="4" class="text-center text-muted py-3">Sin cobros programados en los próximos 3 días.</td></tr>`;
      } else {
        res.proximos.forEach((p) => {
          htmlProximos += `
                        <tr>
                            <td>${formatoFecha(p.fecha_pago)}</td>
                            <td>${e(p.cliente)} <small class="text-muted">(#${e(p.numero_prestamo)})</small></td>
                            <td class="text-end fw-semibold">${formatearMoneda(p.balance)}</td>
                            <td class="text-center">
                                <a href="Caja/cobrosPrestamos.php?prestamo_id=${encodeURIComponent(p.id_prestamos)}" class="btn btn-outline-primary btn-xs" title="Ir a cobrar">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </td>
                        </tr>`;
        });
      }
      $("#tbodyProximosCobros").html(htmlProximos);

      // 4. Gráficos y Bitácora (Solo Administrador)
      if (esAdmin && res.admin) {
        renderizarGraficosAdmin(res.admin);
        renderizarUltimosRecibos(res.admin.ultimos_recibos || []);
      }
    },
  });

  function nombreMes(yyyymm) {
    const [anio, mes] = String(yyyymm).split("-");
    const f = new Date(+anio, +mes - 1, 1);
    const txt = f.toLocaleDateString("es-DO", { month: "short", year: "numeric" });
    return txt.charAt(0).toUpperCase() + txt.slice(1);
  }

  function renderizarGraficosAdmin(adminData) {
    if (typeof Chart === "undefined") return;
    const porMes = {};
    (adminData.flujo_mensual || []).forEach((item) => (porMes[item.mes] = item));
    const hoy = new Date();
    const flujo = [];
    for (let i = 5; i >= 0; i--) {
      const f = new Date(hoy.getFullYear(), hoy.getMonth() - i, 1);
      const clave = `${f.getFullYear()}-${String(f.getMonth() + 1).padStart(2, "0")}`;
      flujo.push(porMes[clave] || { mes: clave, total_desembolso: 0, total_cobro: 0 });
    }

    // Gráfico de Barras: Desembolsos vs Cobros
    new Chart(document.getElementById("graficoFlujoMensual"), {
      type: "bar",
      data: {
        labels: flujo.map((item) => nombreMes(item.mes)),
        datasets: [
          {
            label: "Desembolsado (RD$)",
            data: flujo.map((item) => parseFloat(item.total_desembolso) || 0),
            backgroundColor: "#0d6efd",
            borderRadius: 4,
          },
          {
            label: "Cobrado (RD$)",
            data: flujo.map((item) => parseFloat(item.total_cobro) || 0),
            backgroundColor: "#198754",
            borderRadius: 4,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: {
            beginAtZero: true,
            ticks: { callback: (v) => "RD$ " + Number(v).toLocaleString("en-US") },
          },
        },
        plugins: {
          legend: { position: "bottom" },
          tooltip: {
            callbacks: {
              label: (ctx) => `${ctx.dataset.label}: ${formatearMoneda(ctx.parsed.y)}`,
            },
          },
        },
      },
    });

    // Gráfico de Dona: Estado de Cuotas
    const ec = adminData.estados_cuotas || {};
    new Chart(document.getElementById("graficoEstadoCuotas"), {
      type: "doughnut",
      data: {
        labels: ["Al Día / Pendientes", "Pagadas", "Vencidas"],
        datasets: [
          {
            data: [
              parseInt(ec.al_dia) || 0,
              parseInt(ec.pagadas) || 0,
              parseInt(ec.vencidas) || 0,
            ],
            backgroundColor: ["#ffc107", "#198754", "#dc3545"],
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: "bottom" } },
      },
    });
  }

  function renderizarUltimosRecibos(recibos) {
    let html = "";
    if (recibos.length === 0) {
      html = `<tr><td colspan="7" class="text-center text-muted py-3">Aún no hay recibos emitidos.</td></tr>`;
    }
    recibos.forEach((r) => {
      html += `
                <tr>
                    <td class="fw-bold">#${e(r.numero_recibo)}</td>
                    <td>${formatoFecha(r.fecha)}</td>
                    <td>${e(r.cliente)}</td>
                    <td>#${e(r.numero_prestamo)}</td>
                    <td>${e(r.tipo_pago)} <small class="text-muted">(${e(r.forma_pago)})</small></td>
                    <td class="text-end fw-bold text-success">${formatearMoneda(r.monto_recibo)}</td>
                    <td>${e(r.cajero)}</td>
                </tr>`;
    });

    $("#tbodyUltimosRecibos").html(html);
  }
});
