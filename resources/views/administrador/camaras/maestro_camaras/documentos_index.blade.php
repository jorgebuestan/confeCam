@extends('layouts.app')


@section('pagename', 'Documentos de Cámara')

@section('content')
    <div class="container mt-3">
        <h2>Documentos de {{ $camara->razon_social ?? 'Cámara' }}</h2>

        <div class="d-flex align-items-center justify-content-end gap-2 mb-3">
            <button type="button" class="btn btn-secondary" id="btn-regresar">
                <i class="fas fa-arrow-left"></i>&nbsp;Regresar
            </button>
        </div>
        @can('Camaras - Archivos Camaras - Ver')
            <div class="doc-table">
                <div class="doc-table-header">
                    Adjunta los siguientes Documentos para el Socio
                </div>

                <div class="doc-table-body">
                    <div class="row gy-4">
                        @foreach ($tiposDocumento as $tipo)
                            <div class="col-lg-6">
                                <div class="doc-group">
                                    <div class="doc-label text-uppercase">{{ $tipo->descripcion }}</div>
                                    <div class="doc-panel">
                                        <div class="doc-panel-header">
                                            @can('Camaras - Archivos Camaras - Agregar')
                                                <button type="button" class="btn btn-primary btn-sm btn-agregar-archivo-grid"
                                                    data-id="{{ $tipo->id }}" data-nombre="{{ $tipo->descripcion }}">
                                                    Agregar
                                                </button>
                                            @endcan
                                            <span class="doc-counter">
                                                <span id="counter-{{ $tipo->id }}">0</span> Documento(s) cargado(s)
                                            </span>
                                        </div>

                                        <div class="doc-panel-body">
                                            <div class="doc-list" id="list-{{ $tipo->id }}" data-tipo="{{ $tipo->id }}">
                                                <div class="doc-empty">Sin documentos cargados.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endcan
    </div>

    {{-- Modal único para subir documento de cámara --}}
    @include('administrador.camaras.documentos_camaras', [
        'camaraId' => $camara->id ?? ($camaraId ?? null),
    ])
@endsection


@push('scripts')
    <script>
        console.log('[docs/page] scripts cargados (vista que guarda)');

        $('#ModalDocumentoCamara').attr('data-save-mode', 'ajax'); // flag modo AJAX SOLO en esta vista
        window.CAMARA_ID = {{ $camara->id }}; // id de la cámara para el POST
        console.log('[docs/page] CAMARA_ID =', window.CAMARA_ID);

        // Diagnóstico: cuando se abra el modal, confirma que el botón existe
        $(document).on('shown.bs.modal', '#ModalDocumentoCamara', function() {
            console.log('[docs/page] modal shown, #md_btn_guardar length =', $('#md_btn_guardar').length);
        });

        // Handler único (con namespace)
        $(document).off('click.docModalGuardarPage', '#md_btn_guardar');
        $(document).on('click.docModalGuardarPage', '#md_btn_guardar', function() {
            const $btn = $('#md_btn_guardar');
            const oldHtml = $btn.html();
            const modalEl = document.getElementById('ModalDocumentoCamara');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);

            try {
                console.log('[docs/page] click Guardar');

                // 1) Datos
                const camaraId = String(window.CAMARA_ID || '');
                const tipoDoc = $('#md_tipoDoc').val();
                const nombre = ($('#md_nombreArchivo').val() || '').trim();
                const file = ($('#md_file')[0]?.files || [])[0] || null;

                console.log('[docs/page] datos => camaraId=', camaraId, 'tipoDoc=', tipoDoc, 'nombre=', nombre,
                    'file?', !!file);

                if (!nombre) {
                    return Swal.fire({
                        icon: 'warning',
                        title: 'Falta el nombre',
                        text: 'Ingrese el nombre del archivo.'
                    });
                }
                if (!file) {
                    return Swal.fire({
                        icon: 'warning',
                        title: 'Falta el archivo',
                        text: 'Seleccione un archivo.'
                    });
                }

                // 2) URL & CSRF
                const urlGuardar =
                    $('#ModalDocumentoCamara').data('urlGuardar') ||
                    $('#ModalDocumentoCamara').attr('data-url-guardar') || '';
                const csrf = $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val() || '';

                console.log('[docs/page] urlGuardar =', urlGuardar);
                console.log('[docs/page] csrf =', csrf ? '(ok)' : '(VACÍO)');

                if (!urlGuardar) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Config faltante',
                        text: 'No hay URL de guardado configurada.'
                    });
                    return;
                }
                if (!csrf) {
                    Swal.fire({
                        icon: 'error',
                        title: 'CSRF faltante',
                        text: 'Token CSRF no encontrado.'
                    });
                    return;
                }

                // 3) FormData
                const fd = new FormData();
                fd.append('_token', csrf);
                fd.append('id_camara', camaraId);
                fd.append('tipoDoc', tipoDoc);
                fd.append('nombreArchivo', nombre);
                fd.append('file', file);

                const replace = $('#md_replace').val() || '0';
                const replaceId = $('#md_replace_id').val();
                fd.append('replace', replace);
                if (replace === '1' && replaceId) fd.append('replace_id', replaceId);

                console.log('[docs/page] FD keys:', Array.from(fd.keys()));

                // 4) UI bloquea botón
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Guardando…');
                Swal.fire({
                    title: 'Subiendo archivo',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                // 5) AJAX
                $.ajax({
                    url: urlGuardar,
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': csrf
                    },
                    success: function(data, textStatus, xhr) {
                        Swal.close();
                        console.log('[docs/page] ajax status =', xhr.status);
                        console.log('[docs/page] ajax body =', data);

                        // refrescar grilla si existe
                        if (typeof cargarGrupo === 'function') {
                            try {
                                cargarGrupo(Number(tipoDoc));
                            } catch (e) {
                                console.warn('[docs/page] cargarGrupo falló:', e);
                            }
                        }

                        // Cierra modal ANTES del toast de éxito
                        modal.hide();

                        // Limpia inputs
                        $('#md_nombreArchivo').val('');
                        $('#md_file').val('');
                        $('#md_replace').val('0');
                        $('#md_replace_id').val('');

                        Swal.fire({
                            icon: 'success',
                            title: '¡Éxito!',
                            text: data?.message || 'Documento guardado correctamente.'
                        });
                    },
                    error: function(xhr) {
                        Swal.close();
                        console.error('[docs/page] AJAX error:', xhr);
                        let msg = 'No se pudo guardar el documento.';
                        if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg
                        });
                    },
                    complete: function() {
                        console.log('[docs/page] ajax complete -> reset botón');
                        $btn.prop('disabled', false).html(oldHtml);
                    }
                });

            } catch (err) {
                console.error('[docs/page] Error general:', err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: err?.message || 'Error inesperado.'
                });
                $btn.prop('disabled', false).html(oldHtml);
            }
        });

        // Reset de seguridad al cerrar modal
        $('#ModalDocumentoCamara').on('hidden.bs.modal', function() {
            console.log('[docs/page] modal hidden -> reset form');
            $('#md_nombreArchivo').val('');
            $('#md_file').val('');
            $('#md_replace').val('0');
            $('#md_replace_id').val('');
            $('#md_btn_guardar').prop('disabled', false).html('Guardar');
        });
    </script>
@endpush

@push('styles')
    <style>
        /* ===== Panel tabla (fondo blanco con header) ===== */
        .doc-table {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
        }

        .doc-table-header {
            background: #f8fafc;
            border-bottom: 1px solid #e5e7eb;
            padding: 14px 18px;
            font-weight: 700;
            color: #1f2937;
            font-size: 18px;
        }

        .doc-table-body {
            padding: 16px 18px 20px;
        }

        /* ===== Layout de cada grupo ===== */
        .doc-group {
            display: flex;
            gap: 18px;
            align-items: flex-start;
        }

        .doc-label {
            width: 150px;
            min-width: 150px;
            font-weight: 700;
            color: #111827;
            letter-spacing: .02em;
        }

        /* Caja derecha */
        .doc-panel {
            flex: 1;
            background: #fff;
            border: 1px solid #e5e5e5;
            border-radius: 10px;
            padding: 12px;
        }

        .doc-panel-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }

        .doc-panel-header .doc-counter {
            margin-left: auto;
            font-weight: 500;
            color: #4a4a4a;
        }

        .doc-panel-body {
            padding: 6px 2px 2px;
        }

        /* ===== Lista de archivos ===== */
        .doc-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .doc-empty {
            color: #6b7280;
            padding: 6px 2px;
        }

        /* ===== Card de archivo: alto consistente y sin desbordes ===== */
        :root {
            --doc-card-h: 56px;
            /* alto fijo; ajusta si lo quieres más alto/bajo */
        }

        .doc-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 8px 10px;
            background: #fff;
            min-height: var(--doc-card-h);
            width: 100%;
            box-sizing: border-box;
            overflow: hidden;
        }

        /* Lado izquierdo: icono + nombre */
        .doc-file-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            /* imprescindible para que text-overflow funcione */
        }

        .doc-icon {
            font-size: 22px;
            /* tamaño de icono */
            line-height: 1;
        }

        /* Nombre: permitir cortes en palabras largas/underscores y mantener clamp */
        .doc-name {
            color: #374151;
            font-size: 14px;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            overflow-wrap: anywhere;
            word-break: break-word;
            max-width: 100%;
        }

        /* Lado derecho: acciones */
        .doc-file-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
            /* que no se achiquen los botones */
        }

        /* El contenedor de lista tampoco debe permitir overflow horizontal */
        .doc-list,
        .doc-panel,
        .doc-panel-body {
            max-width: 100%;
            overflow-x: hidden;
        }

        /* La columna izquierda puede encogerse; imprescindible para elipsis */
        .doc-file-left {
            min-width: 0;
            flex: 1 1 auto;
            /* deja que se adapte */
        }




        /* Botones: que no se encojan ni rompan línea por presión */
        .doc-file-actions {
            flex-shrink: 0;
            white-space: nowrap;
            /* evita que "Ver" y "Eliminar" salten línea */
        }

        /* Si no hay acciones, oculta el contenedor para que no ocupe espacio */
        .doc-card.no-actions .doc-file-actions {
            display: none;
        }


        /* Responsive: en pantallas chicas*/
        @media (max-width: 992px) {
            .doc-group {
                flex-direction: column;
            }

            .doc-label {
                width: auto;
                min-width: 0;
            }

            .doc-name {
                max-width: 100%;
            }
        }

        /* (Opcional) Si en móviles quieres permitir que los botones bajen */
        @media (max-width: 576px) {
            .doc-file-actions {
                white-space: normal;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        // Permisos hacia el front (los mismos nombres que usas en Blade)
        window.PERMISOS_DOCS = {
            ver: @json(Auth::user()->can('Camaras - Archivos Camaras - Ver')),
            eliminar: @json(Auth::user()->can('Camaras - Archivos Camaras - Eliminar')),
        };

        // Endpoint para eliminar (ajusta si tu ruta tiene otro nombre/path)
        // Si no tienes nombre de ruta, puedes usar url('/administrador/camara/documentos/eliminar/__ID__')
        window.DOCS_ENDPOINTS = {
            destroy: "{{ route('admin.documentos_eliminar', ['id' => '__ID__']) }}"
        };
        console.log('[docs/page] DOCS_ENDPOINTS =', window.DOCS_ENDPOINTS);
    </script>
@endpush

@push('scripts')
    <script>
        // Variables de contexto
        window.CAMARA_ID = {{ $camara->id }};
        window.TIPOS_SINGLE = {!! json_encode($tiposSingle ?? [1, 2, 5, 6]) !!};

        // Regresar
        document.getElementById('btn-regresar')
            .addEventListener('click', () => window.location.href = "{{ route('admin.maestro_camaras') }}");

        // Mapea extensión → icono
        function iconoPorExtension(ext) {
            ext = (ext || '').toLowerCase();
            if (ext === 'pdf') return 'far fa-file-pdf text-danger';
            if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext)) return 'far fa-file-image text-info';
            if (['xls', 'xlsx', 'csv'].includes(ext)) return 'far fa-file-excel text-success';
            if (['doc', 'docx'].includes(ext)) return 'far fa-file-word text-primary';
            if (['ppt', 'pptx'].includes(ext)) return 'far fa-file-powerpoint text-warning';
            return 'far fa-file';
        }

        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"'`=\/]/g, s => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
            '`': '&#96;',
                '=': '&#61;',
                '/': '&#47;'
            } [s]));
        }

        // Genera la tarjeta HTML de un documento
        function tarjetaDoc(doc) {
            const icono = iconoPorExtension(doc.ext);
            const hrefVer = doc.public_url || doc.url || '';
            const tipoId = Number(doc.tipo_id);
            const nombre = escapeHtml(doc.nombre || 'Documento');
            const perms = window.PERMISOS_DOCS || {};

            const actions = [];
            if (perms.ver && hrefVer) {
                actions.push(
                    `<a href="${hrefVer}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-info">Ver</a>`
                );
            }
            if (perms.eliminar) {
                actions.push(
                    `<button type="button" class="btn btn-sm btn-danger js-doc-delete" data-id="${doc.id}" data-tipo="${tipoId}">Eliminar</button>`
                );
            }

            const actionsHtml = actions.length ? actions.join(' ') : '<span class="text-muted">—</span>';
            const noActionsClass = actions.length ? '' : ' no-actions';

            return `
    <div class="doc-card${noActionsClass}" data-doc-id="${doc.id}">
      <div class="doc-file-left">
        <i class="${icono} doc-icon"></i>
        <div class="doc-name" title="${nombre}">${nombre}</div>
      </div>
      <div class="doc-file-actions">
        ${actionsHtml}
      </div>
    </div>
  `;
        }


        // Actualiza contador y placeholder vacío
        function refrescarEstadoGrupo(tipoId) {
            const list = document.getElementById(`list-${tipoId}`);
            const cards = list.querySelectorAll('.doc-card');
            const empty = list.querySelector('.doc-empty');
            document.getElementById(`counter-${tipoId}`).textContent = String(cards.length);
            if (cards.length === 0) {
                if (!empty) {
                    const e = document.createElement('div');
                    e.className = 'col-12 text-muted doc-empty';
                    e.textContent = 'Sin documentos cargados.';
                    list.appendChild(e);
                }
            } else if (empty) {
                empty.remove();
            }
        }

        // Carga inicial de TODOS los tipos (sin selector)
        async function cargarGrupo(tipoId) {
            const list = document.getElementById(`list-${tipoId}`);
            list.innerHTML = `<div class="col-12 text-muted">Cargando...</div>`;
            try {
                const res = await fetch(
                    `{{ route('admin.camara.docs.porTipo', ['camara' => $camara->id]) }}?tipo_id=${tipoId}`);
                const data = await res.json();

                list.innerHTML = '';
                if (!data.items || !data.items.length) {
                    list.innerHTML = `<div class="col-12 text-muted doc-empty">Sin documentos cargados.</div>`;
                } else {
                    data.items.forEach(doc => list.insertAdjacentHTML('beforeend', tarjetaDoc(doc)));
                }
                refrescarEstadoGrupo(tipoId);
            } catch (err) {
                console.error('Error cargando documentos:', err);
                list.innerHTML = `<div class="col-12 text-danger">Error al cargar documentos.</div>`;
                document.getElementById(`counter-${tipoId}`).textContent = '0';
            }
        }

        // Cargar todos los grupos al entrar
        document.addEventListener('DOMContentLoaded', () => {
            @foreach ($tiposDocumento as $tipo)
                cargarGrupo({{ $tipo->id }});
            @endforeach
        });

        // Handler para el grid de documentos
        $(document).off('click.gridDocs', '.btn-agregar-archivo-grid');
        $(document).on('click.gridDocs', '.btn-agregar-archivo-grid', function() {
            const tipoId = $(this).data('id');
            const oblig = $(this).data('nombre') || '—';

            $('#md_tipoDoc').val(tipoId);
            $('#md_nombreArchivo').val('');
            $('#md_file').val('');
            $('#md_titulo_modal').text(`Subir documento: ${oblig}`);
            $('#md_obligacion_nombre').text(oblig);

            new bootstrap.Modal(document.getElementById('ModalDocumentoCamara')).show();
        });

        $('#ModalDocumentoCamara').on('hidden.bs.modal', function() {
            $('#md_nombreArchivo').val('');
            $('#md_file').val('');
            $('#md_replace_id').val('');
        });
    </script>
@endpush

@push('scripts')
    <script>
        $(function() {
            // asegura que se ejecute cuando el DOM ya está listo
            $('#ModalDocumentoCamara').attr('data-save-mode', 'ajax');
            window.CAMARA_ID = {{ $camara->id }};
            console.log('[docs/page] CAMARA_ID inicializado =', window.CAMARA_ID);
        });
    </script>
@endpush


@push('scripts')
    <script>
        // Handler único para eliminar (con permisos y endpoint dinámico)
        $(document).off('click.docsDelete', '.js-doc-delete');
        $(document).on('click.docsDelete', '.js-doc-delete', function() {
            const $btn = $(this);
            const id = $btn.data('id');
            const tipoId = $btn.data('tipo');

            if (!window.PERMISOS_DOCS?.eliminar) {
                return Swal.fire({
                    icon: 'warning',
                    title: 'Sin permiso',
                    text: 'No tienes permisos para eliminar documentos.',
                    confirmButtonText: 'Entendido'
                });
            }

            const urlTpl = window.DOCS_ENDPOINTS?.destroy || '';
            const url = urlTpl.replace('__ID__', id);
            const oldTxt = $btn.html();

            console.log('[docs/del] click -> id=', id, 'tipoId=', tipoId, 'url=', url);

            Swal.fire({
                title: '¿Está seguro?',
                text: 'El documento se eliminará permanentemente.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
            }).then((result) => {
                if (!result.isConfirmed) return;

                // UI feedback
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Eliminando…');

                $.ajax({
                    url: url,
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        console.log('[docs/del] DONE ', 'res=', res);

                        Swal.fire({
                            icon: res?.success === false ? 'warning' : 'success',
                            title: res?.success === false ? 'Atención' : 'Eliminado',
                            text: res?.message || 'Documento eliminado correctamente.',
                            confirmButtonText: 'OK'
                        });

                        // Refrescar SOLO el grupo afectado
                        if (typeof cargarGrupo === 'function') {
                            console.log('[docs/del] recargando grupo', tipoId);
                            try {
                                cargarGrupo(tipoId);
                            } catch (e) {
                                console.warn('[docs/del] cargarGrupo falló:', e);
                            }
                        } else {
                            console.log('[docs/del] cargarGrupo no existe en esta vista');
                        }
                    },
                    error: function(xhr) {
                        console.error('[docs/del] FAIL:', xhr);
                        let msg = 'No se pudo eliminar el documento.';
                        if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;
                        else if (xhr.responseJSON?.error) msg = xhr.responseJSON.error;

                        const icon = xhr?.status === 403 ? 'error' : 'error';
                        const title = xhr?.status === 403 ? 'Acceso denegado' : 'Error';
                        Swal.fire({
                            icon,
                            title,
                            text: msg,
                            confirmButtonText: 'OK'
                        });
                    },
                    complete: function() {
                        console.log('[docs/del] COMPLETE -> reset botón');
                        $btn.prop('disabled', false).html(oldTxt);
                    }
                });
            });
        });
    </script>
@endpush
