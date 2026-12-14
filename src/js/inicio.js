$(document).ready(function () {
  const esAdmin = $("#rol_usuario_actual").val() === "Administrador";

  // const formatoRD = (valor) => {
  //     return 'RD$ ' + Number(valor || 0).toLocaleString('es-DO', {
  //         minimumFractionDigits: 2,
  //         maximumFractionDigits: 2
  //     });
  // };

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
      if (res.vencidas.length === 0) {
        htmlVencidas = `<tr><td colspan="7" class="text-center text-muted py-3">No hay cuotas vencidas actualmente.</td></tr>`;
      } else {
        res.vencidas.forEach((v) => {
          htmlVencidas += `
                        <tr>
                            <td class="fw-bold">#${v.numero_prestamo}</td>
                            <td>${v.cliente}</td>
                            <td>${v.telefono || "-"}</td>
                            <td class="text-center">${v.numero_cuota}</td>
                            <td class="text-center"><span class="badge bg-danger">${v.dias_atraso} d</span></td>
                            <td class="text-end fw-bold text-danger">${formatearMoneda(v.balance)}</td>
                            <td class="text-center">
                                <a href="recibos/cobrar.php?prestamo_id=${v.id_prestamos}" class="btn btn-outline-success btn-xs py-0 px-2" title="Registrar Cobro">
                                    <i class="fa-solid fa-dollar-sign"></i>
                                </a>
                            </td>
                        </tr>`;
        });
      }
      $("#tbodyCuotasVencidas").html(htmlVencidas);

      // 3. Renderizar Tabla de Próximos Vencimientos
      let htmlProximos = "";
      if (res.proximos.length === 0) {
        htmlProximos = `<tr><td colspan="4" class="text-center text-muted py-3">Sin cobros programados en los próximos 3 días.</td></tr>`;
      } else {
        res.proximos.forEach((p) => {
          htmlProximos += `
                        <tr>
                            <td>${p.fecha_pago}</td>
                            <td>${p.cliente} <small class="text-muted">(#${p.numero_prestamo})</small></td>
                            <td class="text-end fw-semibold">${formatearMoneda(p.balance)}</td>
                            <td class="text-center">
                                <a href="recibos/cobrar.php?prestamo_id=${p.id_prestamos}" class="btn btn-outline-primary btn-xs py-0 px-2">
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
        renderizarUltimosRecibos(res.admin.ultimos_recibos, formatearMoneda);
      }
    },
  });

  function renderizarGraficosAdmin(adminData) {
    // Gráfico de Barras: Desembolsos vs Cobros
    const labelsMes = adminData.flujo_mensual.map((item) => item.mes);
    const dataDesembolsos = adminData.flujo_mensual.map((item) =>
      parseFloat(item.total_desembolso),
    );
    const dataCobros = adminData.flujo_mensual.map((item) =>
      parseFloat(item.total_cobro),
    );

    new Chart(document.getElementById("graficoFlujoMensual"), {
      type: "bar",
      data: {
        labels: labelsMes,
        datasets: [
          {
            label: "Desembolsado (RD$)",
            data: dataDesembolsos,
            backgroundColor: "#0d6efd",
            borderRadius: 4,
          },
          {
            label: "Cobrado (RD$)",
            data: dataCobros,
            backgroundColor: "#198754",
            borderRadius: 4,
          },
        ],
      },
      options: {
        responsive: true,
        scales: { y: { beginAtZero: true } },
      },
    });

    // Gráfico de Dona: Estado de Cuotas
    const ec = adminData.estados_cuotas;
    new Chart(document.getElementById("graficoEstadoCuotas"), {
      type: "doughnut",
      data: {
        labels: ["Al Día / Pendientes", "Pagadas", "Vencidas"],
        datasets: [
          {
            data: [ec.al_dia || 0, ec.pagadas || 0, ec.vencidas || 0],
            backgroundColor: ["#ffc107", "#198754", "#dc3545"],
          },
        ],
      },
      options: {
        responsive: true,
        plugins: { legend: { position: "bottom" } },
      },
    });
  }

  function renderizarUltimosRecibos(recibos) {
    let html = "";
    recibos.forEach((r) => {
      html += `
                <tr>
                    <td class="fw-bold">#${r.numero_recibo}</td>
                    <td>${r.fecha}</td>
                    <td>${r.cliente}</td>
                    <td>#${r.numero_prestamo}</td>
                    <td>${r.tipo_pago} <small class="text-muted">(${r.forma_pago})</small></td>
                    <td class="text-end fw-bold text-success">${formatearMoneda(r.monto_recibo)}</td>
                    <td>${r.cajero}</td>
                </tr>`;
    });
    
    $("#tbodyUltimosRecibos").html(html);
  }
});
