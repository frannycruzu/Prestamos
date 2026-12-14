$(document).ready(function () {
    $('#btnToggleSidebar').on('click', function () {
        $('#sidebar').toggleClass('oculto');
        $('#content').toggleClass('expandido');

        // Opcional: Recalcular el ancho de DataTables si hay una tabla visible en pantalla
        setTimeout(function () {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        }, 310);
    });
});