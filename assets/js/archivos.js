/**
 * Modulo Archivos: carga multiple con AJAX y FormData.
 *
 * El navegador solo avisa (formato, tamaño, cantidad); la decision final
 * la toma siempre el servidor en api/subir_archivos.
 */
(function () {
    const modulo = document.getElementById('modulo-archivos');
    if (!modulo || !window.jQuery) return;

    const $ = window.jQuery;
    const base = modulo.dataset.base;
    const token = modulo.dataset.token;
    const MAX_ARCHIVOS = parseInt(modulo.dataset.max, 10);
    const MAX_BYTES = parseInt(modulo.dataset.bytes, 10);
    const EXTENSIONES = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'docx'];

    const $form = $('#form-archivos');
    const $input = $('#archivos');
    const $zona = $('.zona-carga');
    const $seleccion = $('#seleccion');
    const $lista = $('#seleccion-lista');
    const $aviso = $('#seleccion-aviso');
    const $progreso = $('#progreso');
    const $resultado = $('#resultado');
    const $btnSubir = $('#btn-subir');
    const $btnLimpiar = $('#btn-limpiar');

    // Los archivos elegidos se guardan aparte para poder sumar mas de una vez
    let elegidos = [];

    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) =>
        ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function peso(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1024 / 1024).toFixed(1) + ' MB';
    }

    const extension = (nombre) => (nombre.split('.').pop() || '').toLowerCase();

    function claseFormato(ext) {
        if (ext === 'pdf') return 'pdf';
        if (ext === 'docx') return 'docx';
        return 'img';
    }

    // Motivo por el que el servidor rechazaria el archivo, o '' si todo bien
    function problema(archivo) {
        const ext = extension(archivo.name);
        if (!EXTENSIONES.includes(ext)) return 'Formato no permitido';
        if (archivo.size > MAX_BYTES) return 'Supera los 5 MB';
        if (archivo.size === 0) return 'Archivo vacío';
        return '';
    }

    // ------------------------------------------------------------ selección
    function dibujarSeleccion() {
        $resultado.addClass('hidden').empty();
        $progreso.addClass('hidden');

        if (elegidos.length === 0) {
            $seleccion.addClass('hidden');
            $btnSubir.prop('disabled', true);
            $btnLimpiar.prop('disabled', true);
            return;
        }

        let total = 0;
        $lista.empty();
        elegidos.forEach(function (f) {
            total += f.size;
            const motivo = problema(f);
            const ext = extension(f.name);
            $lista.append(
                '<li class="' + (motivo ? 'invalido' : '') + '">' +
                '<span class="insignia-formato ' + claseFormato(ext) + '">' + esc(ext || '?') + '</span>' +
                '<span class="nombre" title="' + esc(f.name) + '">' + esc(f.name) + '</span>' +
                (motivo ? '<span class="motivo">' + motivo + '</span>' : '') +
                '<span class="peso">' + peso(f.size) + '</span></li>'
            );
        });

        $('#seleccion-total').text(elegidos.length);
        $('#seleccion-peso').text(peso(total));
        $seleccion.removeClass('hidden');
        $btnLimpiar.prop('disabled', false);

        // Mas de 10: no se permite la operacion
        if (elegidos.length > MAX_ARCHIVOS) {
            $aviso.text('Solo se pueden subir ' + MAX_ARCHIVOS + ' archivos por operación. Quite ' +
                (elegidos.length - MAX_ARCHIVOS) + ' para continuar.').removeClass('hidden');
            $btnSubir.prop('disabled', true);
            return;
        }

        const rechazados = elegidos.filter((f) => problema(f)).length;
        if (rechazados > 0) {
            $aviso.text(rechazados + ' archivo(s) marcado(s) en rojo serán rechazados por el servidor.')
                .removeClass('hidden');
        } else {
            $aviso.addClass('hidden');
        }
        $btnSubir.prop('disabled', false);
    }

    function agregar(lista) {
        Array.from(lista).forEach(function (f) { elegidos.push(f); });
        $input.val('');
        dibujarSeleccion();
    }

    $input.on('change', function () { agregar(this.files); });

    $btnLimpiar.on('click', function () {
        elegidos = [];
        $input.val('');
        dibujarSeleccion();
    });

    // Arrastrar y soltar sobre la zona de carga
    $zona.on('dragover dragenter', function (e) { e.preventDefault(); $zona.addClass('arrastrando'); });
    $zona.on('dragleave drop', function (e) { e.preventDefault(); $zona.removeClass('arrastrando'); });
    $zona.on('drop', function (e) { agregar(e.originalEvent.dataTransfer.files); });

    // ------------------------------------------------------------- envío
    $form.on('submit', function (e) {
        e.preventDefault();
        if (elegidos.length === 0 || elegidos.length > MAX_ARCHIVOS) return;

        const datos = new FormData();
        datos.append('csrf_token', token);
        elegidos.forEach(function (f) { datos.append('archivos[]', f, f.name); });

        $btnSubir.prop('disabled', true);
        $btnLimpiar.prop('disabled', true);
        $resultado.addClass('hidden').empty();
        $progreso.removeClass('hidden');
        $('#progreso-barra').css('width', '0');
        $('#progreso-porcentaje').text('0%');
        $('#progreso-texto').text('Subiendo archivos…');

        $.ajax({
            url: base + 'api/subir_archivos',
            type: 'POST',
            data: datos,
            processData: false,   // FormData ya viene armado
            contentType: false,   // el navegador pone el multipart con su boundary
            dataType: 'json',
            xhr: function () {
                const xhr = $.ajaxSettings.xhr();
                if (xhr.upload) {
                    xhr.upload.addEventListener('progress', function (ev) {
                        if (!ev.lengthComputable) return;
                        const p = Math.round((ev.loaded / ev.total) * 100);
                        $('#progreso-barra').css('width', p + '%');
                        $('#progreso-porcentaje').text(p + '%');
                        if (p >= 100) $('#progreso-texto').text('Procesando en el servidor…');
                    });
                }
                return xhr;
            },
        }).done(function (r) {
            mostrarResultado(r);
        }).fail(function (xhr) {
            const r = xhr.responseJSON || { ok: false, mensaje: 'No se pudo completar la carga. Inténtelo de nuevo.', resultados: [] };
            mostrarResultado(r);
        }).always(function () {
            $('#progreso-texto').text('Carga finalizada');
        });
    });

    function mostrarResultado(r) {
        const hayError = !r.ok || (r.resultados || []).some((x) => !x.ok);
        let html = '<p class="mb-2 text-sm font-medium ' + (hayError ? 'text-slate-700' : 'text-green-700') + '">' + esc(r.mensaje) + '</p>';

        if ((r.resultados || []).length) {
            html += '<ul class="resultado-lista">';
            r.resultados.forEach(function (x) {
                html += '<li class="' + (x.ok ? 'ok' : 'err') + '"><span>' + (x.ok ? '✔' : '✖') + '</span><span><strong>' +
                    esc(x.nombre) + '</strong> — ' + esc(x.mensaje) + '</span></li>';
            });
            html += '</ul>';
        }

        $resultado.html(html).removeClass('hidden');
        elegidos = [];
        $seleccion.addClass('hidden');
        $btnSubir.prop('disabled', true);
        $btnLimpiar.prop('disabled', true);
        cargarLista();
    }

    // ------------------------------------------------------------ listado
    const $cuerpo = $('#tabla-archivos tbody');

    function filaVacia(texto) {
        return '<tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">' + texto + '</td></tr>';
    }

    function cargarLista() {
        const q = $.trim($('#buscar-archivo').val());
        $.getJSON(base + 'api/listar_archivos', q ? { q: q } : {}).done(function (r) {
            $('#total-archivos').text(r.data.length);
            if (!r.data.length) {
                $cuerpo.html(filaVacia(q ? 'Ningún archivo coincide con la búsqueda.' : 'Todavía no hay archivos registrados.'));
                return;
            }

            $cuerpo.html(r.data.map(function (a) {
                const vista = base + 'archivos?ver=' + a.id_archivo;
                const miniatura = a.es_imagen
                    ? '<img src="' + vista + '" alt="" class="miniatura-archivo" loading="lazy">'
                    : '<span class="icono-documento ' + esc(a.extension) + '">' + esc(a.extension) + '</span>';
                const puedeVer = a.es_imagen || a.extension === 'pdf';

                return '<tr>' +
                    '<td><div class="flex items-center gap-3">' + miniatura +
                    '<span class="min-w-0 break-all font-medium text-slate-800">' + esc(a.nombre_original) + '</span></div></td>' +
                    '<td class="text-xs uppercase text-slate-500">' + esc(a.extension) + '</td>' +
                    '<td class="text-right text-xs text-slate-500">' + esc(a.tamanio_fmt) + '</td>' +
                    '<td class="text-xs text-slate-500">' + esc(a.fecha_fmt) + '</td>' +
                    '<td class="text-xs text-slate-500">' + esc(a.usuario) + '</td>' +
                    '<td class="text-right"><div class="flex justify-end gap-1.5">' +
                    (puedeVer ? '<a href="' + vista + '" target="_blank" rel="noopener" class="btn-secundario btn-sm">Ver</a>' : '') +
                    '<a href="' + base + 'archivos?descargar=' + a.id_archivo + '" class="btn-secundario btn-sm">Descargar</a>' +
                    '<button type="button" class="btn-peligro btn-sm" data-eliminar="' + a.id_archivo +
                    '" data-nombre="' + esc(a.nombre_original) + '">Eliminar</button>' +
                    '</div></td></tr>';
            }).join(''));
        }).fail(function () {
            $cuerpo.html(filaVacia('No se pudo cargar la lista. Actualice la página.'));
        });
    }

    $('#buscar-archivo').on('input', (function () {
        let t;
        return function () { clearTimeout(t); t = setTimeout(cargarLista, 250); };
    })());

    // Eliminar: borra el registro y el archivo físico
    $cuerpo.on('click', '[data-eliminar]', function () {
        const id = $(this).data('eliminar');
        const nombre = $(this).data('nombre');
        if (!window.confirm('¿Eliminar «' + nombre + '»? Se borrará también el archivo del servidor.')) return;

        $.post(base + 'api/eliminar_archivo', { id: id, csrf_token: token }, null, 'json')
            .done(function (r) {
                $resultado.html('<p class="text-sm font-medium text-green-700">' + esc(r.mensaje) + '</p>').removeClass('hidden');
                cargarLista();
            })
            .fail(function (xhr) {
                const r = xhr.responseJSON || { mensaje: 'No se pudo eliminar el archivo.' };
                $resultado.html('<p class="text-sm font-medium text-red-600">' + esc(r.mensaje) + '</p>').removeClass('hidden');
            });
    });

    cargarLista();
})();
