/**
 * Tabla de Productos con jQuery DataTables.
 * Los datos llegan por AJAX desde api/listar_productos (JSON).
 */
(function () {
    const tabla = document.getElementById('tabla-productos');
    if (!tabla || !window.jQuery || !jQuery.fn.dataTable) return;

    const base = tabla.dataset.base;
    const verKardex = tabla.dataset.kardex === '1';
    const esAdmin = tabla.dataset.admin === '1';
    const filtros = tabla.dataset.filtros;

    const icono = (trazo) =>
        '<svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" ' +
        'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + trazo + '"/></svg>';

    // Escapa el texto que viene de la base de datos antes de meterlo en el HTML
    const esc = (texto) =>
        String(texto ?? '').replace(/[&<>"']/g, (c) =>
            ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const columnas = [
        {
            data: 'nombre',
            render: function (nombre, tipo, p) {
                if (tipo !== 'display') return nombre + ' ' + p.codigo_barras;
                const miniatura = p.imagen
                    ? '<img src="' + base + 'assets/img/productos/' + esc(p.imagen) +
                      '" alt="" class="h-10 w-10 rounded-lg object-cover ring-1 ring-slate-200">'
                    : '<span class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-400">' +
                      '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2 3 7v10l9 5 9-5V7l-9-5z"/></svg></span>';
                return '<div class="flex items-center gap-3">' + miniatura +
                    '<div class="min-w-0"><p class="font-medium text-slate-800">' + esc(nombre) + '</p>' +
                    '<p class="text-xs text-slate-400">' + esc(p.codigo_barras) + '</p></div></div>';
            },
        },
        { data: 'categoria', className: 'text-slate-500', render: (c, t) => (t === 'display' ? esc(c) : c) },
        { data: 'precio_compra', className: 'text-right', render: (v, t, p) => (t === 'display' ? esc(p.precio_compra_fmt) : v) },
        {
            data: 'precio_venta',
            className: 'text-right font-semibold text-slate-800',
            render: (v, t, p) => (t === 'display' ? esc(p.precio_venta_fmt) : v),
        },
        {
            data: 'stock',
            className: 'text-center',
            render: function (stock, tipo, p) {
                if (tipo !== 'display') return Number(stock);
                const bajo = Number(p.stock) <= Number(p.stock_minimo);
                return '<span class="' + (bajo ? 'badge-rojo' : 'badge-verde') + '">' + Number(p.stock) + ' ' +
                    esc(String(p.unidad_medida).toLowerCase()) + '</span>' +
                    '<p class="mt-0.5 text-[11px] text-slate-400">mín. ' + Number(p.stock_minimo) + '</p>';
            },
        },
        {
            data: 'estado',
            className: 'text-center',
            render: function (estado, tipo) {
                if (tipo !== 'display') return Number(estado);
                return Number(estado) === 1
                    ? '<span class="badge-verde">Activo</span>'
                    : '<span class="badge-gris">Inactivo</span>';
            },
        },
    ];

    if (verKardex) {
        columnas.push({
            data: null,
            orderable: false,
            searchable: false,
            className: 'text-right whitespace-nowrap',
            render: function (v, tipo, p) {
                let html = '<a href="' + base + 'inventario?id_producto=' + Number(p.id_producto) +
                    '" class="btn-secundario btn-sm">' + icono('M14 3H5v18h14V8ZM14 3v5h5M8 12h8M8 16h6') + '<span>Kardex</span></a> ';

                if (esAdmin) {
                    const activo = Number(p.estado) === 1;
                    html += '<button type="button" class="btn-secundario btn-sm js-editar" data-id="' + Number(p.id_producto) + '">' +
                        icono('m4 16 12-12 4 4L8 20H4ZM14 6l4 4') + '<span>Editar</span></button> ' +
                        '<button type="button" class="' + (activo ? 'btn-peligro' : 'btn-exito') + ' btn-sm js-estado" ' +
                        'data-id="' + Number(p.id_producto) + '" data-estado="' + (activo ? 0 : 1) + '">' +
                        icono(activo ? 'M6 6l12 12M6 18 18 6' : 'M5 12l4 4L19 6') +
                        '<span>' + (activo ? 'Desactivar' : 'Activar') + '</span></button>';
                }
                return html;
            },
        });
    }

    // Los errores se muestran en la tabla (ver abajo), no con la alerta del navegador
    DataTable.ext.errMode = 'none';

    const dt = new DataTable(tabla, {
        ajax: {
            url: tabla.dataset.url + (filtros ? '?' + filtros : ''),
            dataSrc: 'data',
        },
        columns: columnas,
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50],
        order: [[0, 'asc']],
        language: {
            search: 'Buscar en la tabla:',
            lengthMenu: 'Mostrar _MENU_ registros',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ productos',
            infoEmpty: 'Sin productos para mostrar',
            infoFiltered: '(filtrado de _MAX_ productos)',
            emptyTable: 'No hay productos registrados con esos filtros.',
            zeroRecords: 'No se encontraron productos que coincidan con la búsqueda.',
            loadingRecords: 'Cargando productos…',
            paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' },
        },
    });

    // Mismo aspecto que el resto del sistema: lista desplegable propia (select.js) y campo estándar
    const contenedor = dt.table().container();
    contenedor.querySelector('.dt-length select').classList.add('campo');
    contenedor.querySelector('.dt-search input').classList.add('campo');
    if (window.SelectPersonalizado) window.SelectPersonalizado.inicializar(contenedor);

    // Si el endpoint falla (sesión vencida, JSON inválido), se avisa en la propia tabla
    jQuery(tabla).on('error.dt', function (e, settings, codigo, mensaje) {
        console.error('DataTables:', mensaje);
        jQuery(tabla).find('tbody').html(
            '<tr><td colspan="' + columnas.length + '" class="px-4 py-10 text-center text-red-600">' +
            'No se pudieron cargar los productos. Actualice la página e inténtelo de nuevo.</td></tr>');
    });

    if (esAdmin) {
        jQuery(tabla).on('click', '.js-editar', function () {
            const id = Number(this.dataset.id);
            const producto = dt.rows().data().toArray().find((p) => Number(p.id_producto) === id);
            if (producto && typeof editar === 'function') editar(producto);
        });

        jQuery(tabla).on('click', '.js-estado', function () {
            document.getElementById('estado-id').value = this.dataset.id;
            document.getElementById('estado-valor').value = this.dataset.estado;
            document.getElementById('form-estado').submit();
        });
    }
})();
