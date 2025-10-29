<script>
    $(document).ready(function() {

        let camaraIdActual = null;
        let actividadesPermitidas = [];
        let prevSeleccionActividadesEst = [];
        let ignoreActividadChange = false;
        let modoEstablecimiento = 'create';
        let establecimientoEditandoId = null;

        const detalleEstablecimientoUrl = "{{ route('admin.detalle_establecimiento', ['id' => '__ID__']) }}";
        const eliminarEstablecimientoUrl = "{{ route('admin.eliminar_establecimiento', ['id' => '__ID__']) }}";
        const modificarEstablecimientoUrl = "{{ route('admin.modificar_establecimiento') }}";
        const registrarEstablecimientoUrl = "{{ route('admin.registrar_establecimiento') }}";
        const csrfToken = $('meta[name="csrf-token"]').attr('content');

        const actividadesCatalog = {};
        $('#actividad_economica_mod option, #actividad_economica_est option').each(function() {
            const val = $(this).val();
            if (val !== undefined && val !== null && val !== '') {
                actividadesCatalog[val] = $(this).text();
            }
        });

        function toggleEstablecimientosForm(showForm) {
            const $list = $('#establecimientos-list-view');
            const $form = $('#establecimientos-form-view');

            if (!$list.length || !$form.length) {
                return;
            }

            if (showForm) {
                $list.stop(true, true).fadeOut(200, function() {
                    $list.addClass('d-none');
                    $form.removeClass('d-none').hide().fadeIn(200);
                });
            } else {
                $form.stop(true, true).fadeOut(200, function() {
                    $form.addClass('d-none');
                    $list.removeClass('d-none').hide().fadeIn(200);
                });
            }
        }

        function setModoEstablecimiento(mode) {
            modoEstablecimiento = mode === 'edit' ? 'edit' : 'create';
            const isEdit = modoEstablecimiento === 'edit';

            $('#modo_establecimiento').val(modoEstablecimiento);
            $('#titulo-form-establecimiento').text(isEdit ? 'Editar Establecimiento' : 'Nuevo Establecimiento');
            $('#btn-guardar-establecimiento')
                .html(isEdit ? '<i class="fas fa-save"></i> Guardar Cambios' : '<i class="fas fa-save"></i> Guardar Establecimiento');
        }

        function resetEstablecimientoForm() {
            $('#establecimientos-form-view').find('input[type="text"], input[type="email"], textarea').not('#nuevo_camara_hidden').val('');
            $('#error-correo-est, #error-correo-contacto-est').addClass('d-none');

            $('#nuevo_pais').val('-1');
            $('#nuevo_provincia').empty().append('<option value="-1">Seleccionar</option>');
            $('#nuevo_canton').empty().append('<option value="-1">Seleccionar</option>');
            $('#nuevo_parroquia').empty().append('<option value="-1">Seleccionar</option>');

            $('#nuevo_estado').val('1');
            $('#nuevo_fecha_cese_actividades').val('');
            $('#nuevo_fecha_reinicio_actividades').val('');

            establecimientoEditandoId = null;
            $('#establecimiento_id_mod').val('');
            setModoEstablecimiento('create');

            ignoreActividadChange = true;
            $('#actividad_economica_est').val([]).trigger('change');
            ignoreActividadChange = false;
            const estMsApi = $('#actividad_economica_est').data('msApi');
            if (estMsApi && typeof estMsApi.close === 'function') {
                estMsApi.close();
            }
            prevSeleccionActividadesEst = [];
            $('#selectedList_est').empty();
            $('#actividad_economica_seleccionados_est').val('');
            $('#alerta-actividades-establecimiento').addClass('d-none');
        }

        function renderActividadesSeleccionadasEst() {
            const $select = $('#actividad_economica_est');
            const $list = $('#selectedList_est');
            if (!$select.length || !$list.length) {
                return;
            }

            const seleccionadas = $select.val() || [];
            $list.empty();

            seleccionadas.forEach(function(id) {
                const text = actividadesCatalog[id] || $select.find(`option[value="${id}"]`).text();
                if (!text) {
                    return;
                }
                $list.append(`
                    <span class="badge bg-primary me-2 selected-item" data-id="${id}">
                        ${text}
                        <span class="remove-item" role="button">&times;</span>
                    </span>
                `);
            });

            $('#actividad_economica_seleccionados_est').val(seleccionadas.join(','));
        }

        function actualizarOpcionesActividadesEst(allowedIds) {
            const $select = $('#actividad_economica_est');
            if (!$select.length) {
                return;
            }

            const allowedArray = (allowedIds || []).map(function(id) {
                const parsed = parseInt(id, 10);
                return Number.isNaN(parsed) ? null : parsed;
            }).filter(function(id) {
                return id !== null;
            });
            const allowedSet = new Set(allowedArray.map(id => String(id)));
            const hasAllowed = allowedSet.size > 0;

            $select.find('option').each(function() {
                const value = String(this.value);
                const isAllowed = hasAllowed && allowedSet.has(value);
                $(this).prop('disabled', !isAllowed);
                $(this).toggleClass('d-none', !isAllowed);
                if (!isAllowed && this.selected) {
                    this.selected = false;
                }
            });

            ignoreActividadChange = true;
            $select.trigger('change');
            ignoreActividadChange = false;
            prevSeleccionActividadesEst = $select.val() || [];
            renderActividadesSeleccionadasEst();

            const msApi = $select.data('msApi');
            if (msApi && typeof msApi.rebuild === 'function') {
                msApi.rebuild();
            }

            const $alert = $('#alerta-actividades-establecimiento');
            if (!hasAllowed) {
                $alert.removeClass('d-none');
            } else {
                $alert.addClass('d-none');
            }
        }

        function validarCorreo(valor) {
            if (!valor) {
                return false;
            }
            return /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[A-Za-z]{2,}$/.test(valor.trim());
        }

        function formatearFechaDMY(fechaISO) {
            if (!fechaISO || typeof fechaISO !== 'string') {
                return '';
            }
            const partes = fechaISO.split('-');
            if (partes.length !== 3) {
                return fechaISO;
            }
            const [anio, mes, dia] = partes;
            if (!anio || !mes || !dia) {
                return fechaISO;
            }
            return `${dia.padStart(2, '0')}/${mes.padStart(2, '0')}/${anio}`;
        }

        function normalizarTexto(valor) {
            return (valor || '').toString().trim().toUpperCase();
        }

        function cargarProvinciasNuevo(paisId, selectedId) {
            const $prov = $('#nuevo_provincia');
            const $cant = $('#nuevo_canton');
            const $parr = $('#nuevo_parroquia');

            $prov.empty().append('<option value="-1">Seleccionar</option>');
            $cant.empty().append('<option value="-1">Seleccionar</option>');
            $parr.empty().append('<option value="-1">Seleccionar</option>');

            if (!paisId || String(paisId) === '-1') {
                return $.Deferred().resolve();
            }

            return $.ajax({
                url: "{{ route('funciones_generales.get_provincias') }}",
                method: 'GET',
                data: {
                    id_pais: paisId
                }
            }).done(function(resp) {
                (resp.provincias || []).forEach(function(provincia) {
                    $prov.append(`<option value="${provincia.id}">${provincia.nombre}</option>`);
                });

                if (selectedId) {
                    $prov.val(String(selectedId));
                }
            });
        }

        function cargarCantonesNuevo(paisId, provinciaId, selectedId) {
            const $cant = $('#nuevo_canton');
            const $parr = $('#nuevo_parroquia');

            $cant.empty().append('<option value="-1">Seleccionar</option>');
            $parr.empty().append('<option value="-1">Seleccionar</option>');

            if (!paisId || String(paisId) === '-1' || !provinciaId || String(provinciaId) === '-1') {
                return $.Deferred().resolve();
            }

            return $.ajax({
                url: "{{ route('funciones_generales.get_cantones') }}",
                method: 'GET',
                data: {
                    id_pais: paisId,
                    id_provincia: provinciaId
                }
            }).done(function(resp) {
                (resp.cantones || []).forEach(function(canton) {
                    $cant.append(`<option value="${canton.id}">${canton.nombre}</option>`);
                });

                if (selectedId) {
                    $cant.val(String(selectedId));
                }
            });
        }

        function cargarParroquiasNuevo(paisId, provinciaId, cantonId, selectedId) {
            const $parr = $('#nuevo_parroquia');
            $parr.empty().append('<option value="-1">Seleccionar</option>');

            if (!paisId || String(paisId) === '-1' || !provinciaId || String(provinciaId) === '-1' || !cantonId || String(cantonId) === '-1') {
                return $.Deferred().resolve();
            }

            return $.ajax({
                url: "{{ route('funciones_generales.get_parroquias') }}",
                method: 'GET',
                data: {
                    id_pais: paisId,
                    id_provincia: provinciaId,
                    id_canton: cantonId
                }
            }).done(function(resp) {
                (resp.parroquias || []).forEach(function(parroquia) {
                    $parr.append(`<option value="${parroquia.id}">${parroquia.nombre}</option>`);
                });

                if (selectedId) {
                    $parr.val(String(selectedId));
                }
            });
        }

        function prepararFormularioNuevoEstablecimiento() {
            if (!camara_selected || !camara_selected.id) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'Debes seleccionar una cámara antes de registrar un establecimiento.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return false;
            }

            resetEstablecimientoForm();
            setModoEstablecimiento('create');

            const datoTrib = camara_selected.dato_tributario || {};
            const paisId = datoTrib.id_pais ?? '-1';
            const provinciaId = datoTrib.id_provincia ?? '-1';
            const cantonId = datoTrib.id_canton ?? '-1';
            const parroquiaId = datoTrib.id_parroquia ?? '-1';

            $('#nuevo_camara_hidden').val(camara_selected.id);
            $('#nuevo_nombre_camara').text(camara_selected.razon_social || '');
            $('#nuevo_pais').val(String(paisId));
            $('#nuevo_estado').val('1');

            return cargarProvinciasNuevo(paisId, provinciaId)
                .then(function() {
                    return cargarCantonesNuevo(paisId, provinciaId, cantonId);
                })
                .then(function() {
                    return cargarParroquiasNuevo(paisId, provinciaId, cantonId, parroquiaId);
                })
                .always(function() {
                    actualizarOpcionesActividadesEst(actividadesPermitidas);
                });
        }

        function prepararFormularioEditarEstablecimiento(establecimientoId) {
            if (!establecimientoId) {
                return;
            }

            Swal.fire({
                title: 'Cargando establecimiento',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: detalleEstablecimientoUrl.replace('__ID__', establecimientoId),
                method: 'GET'
            }).done(function(response) {
                resetEstablecimientoForm();
                setModoEstablecimiento('edit');

                establecimientoEditandoId = response.id;
                $('#establecimiento_id_mod').val(response.id);

                const camaraId = response.id_camara;
                $('#nuevo_camara_hidden').val(camaraId);
                $('#nuevo_nombre_camara').text(response.camara?.razon_social || camara_selected?.razon_social || '');

                $('#nuevo_nombre_comercial').val(response.nombre_comercial || '');
                $('#nuevo_fecha_inicio_actividades').val(formatearFechaDMY(response.fecha_inicio_actividades));
                $('#nuevo_fecha_cese_actividades').val(formatearFechaDMY(response.fecha_cese_actividades));
                $('#nuevo_fecha_reinicio_actividades').val(formatearFechaDMY(response.fecha_reinicio_actividades));
                $('#nuevo_estado').val(String(response.estado ?? 1));

                $('#nuevo_calle').val(response.calle || '');
                $('#nuevo_manzana').val(response.manzana || '');
                $('#nuevo_numero').val(response.numero || '');
                $('#nuevo_interseccion').val(response.interseccion || '');
                $('#nuevo_referencia').val(response.referencia || '');

                $('#nuevo_correo').val((response.correo || '').toLowerCase());
                $('#nuevo_telefono1').val(response.telefono1 || '');
                $('#nuevo_telefono2').val(response.telefono2 || '');
                $('#nuevo_telefono3').val(response.telefono3 || '');
                $('#nuevo_nombres_contacto').val(response.nombres_contacto || '');
                $('#nuevo_apellidos_contacto').val(response.apellidos_contacto || '');
                $('#nuevo_telefono_contacto').val(response.telefono_contacto || '');
                $('#nuevo_email_contacto').val((response.email_contacto || '').toLowerCase());

                const paisId = response.id_pais ?? '-1';
                const provinciaId = response.id_provincia ?? '-1';
                const cantonId = response.id_canton ?? '-1';
                const parroquiaId = response.id_parroquia ?? '-1';

                $('#nuevo_pais').val(String(paisId));

                cargarProvinciasNuevo(paisId, provinciaId)
                    .then(function() {
                        return cargarCantonesNuevo(paisId, provinciaId, cantonId);
                    })
                    .then(function() {
                        return cargarParroquiasNuevo(paisId, provinciaId, cantonId, parroquiaId);
                    })
                    .always(function() {
                        actualizarOpcionesActividadesEst(actividadesPermitidas);

                        let actividadesSeleccionadas = response.actividades_economicas;
                        if (typeof actividadesSeleccionadas === 'string') {
                            try {
                                actividadesSeleccionadas = JSON.parse(actividadesSeleccionadas);
                            } catch (_) {
                                actividadesSeleccionadas = [];
                            }
                        }
                        if (!Array.isArray(actividadesSeleccionadas)) {
                            actividadesSeleccionadas = [];
                        }

                        const allowedSet = new Set(actividadesPermitidas.map(id => String(id)));
                        const seleccionadas = actividadesSeleccionadas
                            .map(id => parseInt(id, 10))
                            .filter(id => !Number.isNaN(id))
                            .map(id => String(id))
                            .filter(id => allowedSet.size === 0 || allowedSet.has(id));

                        ignoreActividadChange = true;
                        $('#actividad_economica_est').val(seleccionadas).trigger('change');
                        ignoreActividadChange = false;
                        prevSeleccionActividadesEst = seleccionadas.slice();
                        renderActividadesSeleccionadasEst();

                        toggleEstablecimientosForm(true);
                    });
            }).fail(function(xhr) {
                Swal.close();
                let mensaje = 'No se pudo cargar la información del establecimiento.';
                if (xhr.responseJSON?.error) {
                    mensaje = xhr.responseJSON.error;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: mensaje,
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
            }).always(function() {
                Swal.close();
            });
        }

        function refrescarKPIs(camaraId) {
            if (!camaraId) {
                return $.Deferred().resolve();
            }

            return $.ajax({
                url: "{{ route('admin.detalle_camara', ':id') }}".replace(':id', camaraId),
                method: 'GET'
            }).done(function(resp) {
                $('#abiertos-count').text(resp.establecimientos?.abiertos ?? 0);
                $('#cerrados-count').text(resp.establecimientos?.cerrados ?? 0);
            });
        }

        async function guardarEstablecimiento() {
            const esEdicion = modoEstablecimiento === 'edit';
            const camaraId = camara_selected?.id || $('#nuevo_camara_hidden').val();

            if (!camaraId) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'Debes seleccionar una cámara antes de operar sobre establecimientos.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return;
            }

            if (esEdicion && !establecimientoEditandoId) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'No se identificó el establecimiento a editar.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return;
            }

            if (actividadesPermitidas.length === 0) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Sin actividades',
                    text: 'No puedes gestionar establecimientos hasta definir actividades económicas para la cámara.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return;
            }

            const camposRequeridos = [{
                    selector: '#nuevo_nombre_comercial',
                    mensaje: 'Debe ingresar el Nombre Comercial.'
                },
                {
                    selector: '#nuevo_fecha_inicio_actividades',
                    mensaje: 'Debe ingresar la Fecha de inicio de actividades.'
                },
                {
                    selector: '#nuevo_calle',
                    mensaje: 'Debe ingresar la Calle.'
                },
                {
                    selector: '#nuevo_manzana',
                    mensaje: 'Debe ingresar la Manzana.'
                },
                {
                    selector: '#nuevo_numero',
                    mensaje: 'Debe ingresar el Número.'
                },
                {
                    selector: '#nuevo_interseccion',
                    mensaje: 'Debe ingresar la Intersección.'
                },
                {
                    selector: '#nuevo_referencia',
                    mensaje: 'Debe ingresar la Referencia de ubicación.'
                },
                {
                    selector: '#nuevo_correo',
                    mensaje: 'Debe ingresar un correo válido.'
                },
                {
                    selector: '#nuevo_telefono1',
                    mensaje: 'Debe ingresar el Teléfono 1.'
                },
                {
                    selector: '#nuevo_nombres_contacto',
                    mensaje: 'Debe ingresar los nombres del contacto.'
                },
                {
                    selector: '#nuevo_apellidos_contacto',
                    mensaje: 'Debe ingresar los apellidos del contacto.'
                },
                {
                    selector: '#nuevo_telefono_contacto',
                    mensaje: 'Debe ingresar el teléfono del contacto.'
                },
                {
                    selector: '#nuevo_email_contacto',
                    mensaje: 'Debe ingresar el correo del contacto.'
                }
            ];

            for (const campo of camposRequeridos) {
                const $el = $(campo.selector);
                if (!$el.length) continue;
                if (!$el.val() || !$el.val().trim()) {
                    $el.focus();
                    await Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: campo.mensaje,
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    return;
                }
            }

            if ($('#nuevo_pais').val() === '-1') {
                $('#nuevo_pais').focus();
                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar un País.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return;
            }

            if ($('#nuevo_provincia').val() === '-1') {
                $('#nuevo_provincia').focus();
                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar una Provincia.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return;
            }

            if ($('#nuevo_canton').val() === '-1') {
                $('#nuevo_canton').focus();
                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar un Cantón.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return;
            }

            if ($('#nuevo_parroquia').val() === '-1') {
                $('#nuevo_parroquia').focus();
                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar una Parroquia.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return;
            }

            const correoPrincipal = $('#nuevo_correo').val();
            if (!validarCorreo(correoPrincipal)) {
                $('#error-correo-est').removeClass('d-none');
                $('#nuevo_correo').focus();
                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe registrar un correo con formato válido.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return;
            }
            $('#error-correo-est').addClass('d-none');

            const correoContacto = $('#nuevo_email_contacto').val();
            if (!validarCorreo(correoContacto)) {
                $('#error-correo-contacto-est').removeClass('d-none');
                $('#nuevo_email_contacto').focus();
                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe registrar un correo de contacto con formato válido.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return;
            }
            $('#error-correo-contacto-est').addClass('d-none');

            const actividadesSeleccionadas = $('#actividad_economica_est').val() || [];
            if (!actividadesSeleccionadas.length) {
                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar al menos una actividad económica.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return;
            }

            const nombreComercial = normalizarTexto($('#nuevo_nombre_comercial').val());
            const pais = $('#nuevo_pais').val();
            const provincia = $('#nuevo_provincia').val();
            const canton = $('#nuevo_canton').val();
            const parroquia = $('#nuevo_parroquia').val();
            const fechaInicio = $('#nuevo_fecha_inicio_actividades').val();
            const fechaCese = $('#nuevo_fecha_cese_actividades').val();
            const fechaReinicio = $('#nuevo_fecha_reinicio_actividades').val();
            const estado = $('#nuevo_estado').val();

            const payload = esEdicion ? {
                establecimiento_id: establecimientoEditandoId,
                camaraHiddenMod: camaraId,
                nombre_comercial_mod: nombreComercial,
                fecha_inicio_actividades_mod: fechaInicio,
                pais_mod: pais,
                provincia_mod: provincia,
                canton_mod: canton,
                parroquia_mod: parroquia,
                calle_mod: normalizarTexto($('#nuevo_calle').val()),
                manzana_mod: normalizarTexto($('#nuevo_manzana').val()),
                numero_mod: normalizarTexto($('#nuevo_numero').val()),
                interseccion_mod: normalizarTexto($('#nuevo_interseccion').val()),
                referencia_mod: normalizarTexto($('#nuevo_referencia').val()),
                correo_mod: normalizarTexto(correoPrincipal),
                telefono1_mod: normalizarTexto($('#nuevo_telefono1').val()),
                telefono2_mod: normalizarTexto($('#nuevo_telefono2').val()),
                telefono3_mod: normalizarTexto($('#nuevo_telefono3').val()),
                nombres_contacto_mod: normalizarTexto($('#nuevo_nombres_contacto').val()),
                apellidos_contacto_mod: normalizarTexto($('#nuevo_apellidos_contacto').val()),
                telefono_contacto_mod: normalizarTexto($('#nuevo_telefono_contacto').val()),
                email_contacto_mod: normalizarTexto(correoContacto),
                estado_mod: estado,
                actividad_economica_seleccionados_mod: actividadesSeleccionadas.join(',')
            } : {
                camaraHidden: camaraId,
                nombre_comercial: nombreComercial,
                fecha_inicio_actividades: fechaInicio,
                pais: pais,
                provincia: provincia,
                canton: canton,
                parroquia: parroquia,
                calle: normalizarTexto($('#nuevo_calle').val()),
                manzana: normalizarTexto($('#nuevo_manzana').val()),
                numero: normalizarTexto($('#nuevo_numero').val()),
                interseccion: normalizarTexto($('#nuevo_interseccion').val()),
                referencia: normalizarTexto($('#nuevo_referencia').val()),
                correo: normalizarTexto(correoPrincipal),
                telefono1: normalizarTexto($('#nuevo_telefono1').val()),
                telefono2: normalizarTexto($('#nuevo_telefono2').val()),
                telefono3: normalizarTexto($('#nuevo_telefono3').val()),
                nombres_contacto: normalizarTexto($('#nuevo_nombres_contacto').val()),
                apellidos_contacto: normalizarTexto($('#nuevo_apellidos_contacto').val()),
                telefono_contacto: normalizarTexto($('#nuevo_telefono_contacto').val()),
                email_contacto: normalizarTexto(correoContacto),
                actividad_economica_seleccionados: actividadesSeleccionadas.join(',')
            };

            if (esEdicion) {
                if (fechaCese) {
                    payload.fecha_cese_actividades_mod = fechaCese;
                }
                if (fechaReinicio) {
                    payload.fecha_reinicio_actividades_mod = fechaReinicio;
                }
            }

            Swal.fire({
                title: esEdicion ? 'Actualizando establecimiento' : 'Guardando establecimiento',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: esEdicion ? modificarEstablecimientoUrl : registrarEstablecimientoUrl,
                method: 'POST',
                data: payload,
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                }
            }).done(async function(res) {
                Swal.close();

                const mensajeExito = res?.success
                    || res?.response?.msg
                    || (esEdicion ? 'Establecimiento actualizado correctamente.' : 'Establecimiento registrado correctamente.');

                await Swal.fire({
                    icon: 'success',
                    title: 'Éxito',
                    text: mensajeExito,
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });

                toggleEstablecimientosForm(false);
                resetEstablecimientoForm();
                cargarTablaEstablecimientosModal(camaraId);
                refrescarKPIs(camaraId);
            }).fail(async function(xhr) {
                Swal.close();
                let mensaje = esEdicion
                    ? 'Ocurrió un error al actualizar el establecimiento.'
                    : 'Ocurrió un error al registrar el establecimiento.';

                if (xhr.status === 400 || xhr.status === 422) {
                    mensaje = xhr.responseJSON?.error || mensaje;
                } else if (xhr.responseJSON?.error) {
                    mensaje = xhr.responseJSON.error;
                } else if (xhr.responseText) {
                    try {
                        mensaje = JSON.parse(xhr.responseText).error || mensaje;
                    } catch (_) {
                        mensaje = xhr.responseText;
                    }
                }

                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: mensaje,
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
            });
        }

        function cargarTablaEstablecimientosModal(camaraId) {
            const $table = $('#tabla-establecimientos-mod');
            if (!$table.length) {
                return;
            }
            camaraIdActual = camaraId;

            const $tbody = $table.find('tbody');
            const $empty = $('#tabla-establecimientos-mod-empty');
            const $note = $('#tabla-establecimientos-mod-note');

            $tbody.empty();
            $note.addClass('d-none').text('');
            $table.addClass('d-none');

            if (!camaraId) {
                $empty.removeClass('d-none').text('Selecciona una cámara para visualizar sus establecimientos.');
                return;
            }

            $empty.removeClass('d-none').text('Cargando establecimientos…');

            $.ajax({
                url: "{{ route('admin.obtener_listado_establecimientos_camara') }}",
                method: 'GET',
                data: {
                    id_camara: camaraId,
                    length: 100,
                    start: 0,
                    draw: 1
                },
                success: function(resp) {
                    const registros = (resp && Array.isArray(resp.data)) ? resp.data : [];
                    const total = resp?.recordsFiltered ?? resp?.recordsTotal ?? registros.length;

                    if (!registros.length) {
                        $empty.removeClass('d-none').text('No hay establecimientos registrados para esta cámara.');
                        return;
                    }

                    $empty.addClass('d-none');

                    registros.forEach(function(item) {
                        const accionesOriginal = item.btn || '';
                        const accionesHtml = accionesOriginal
                            .replace(/open-modal/g, 'btn-edit-establecimiento')
                            .replace(/delete-establecimiento/g, 'btn-delete-establecimiento');
                        const idMatch = accionesHtml.match(/data-id="([^"]+)"/);
                        const rowIdAttr = idMatch ? ` data-establecimiento-id="${idMatch[1]}"` : '';

                        $tbody.append(`
                            <tr${rowIdAttr}>
                                <td>${item.fecha_inicio_actividades || ''}</td>
                                <td>${item.secuencial || ''}</td>
                                <td>${item.nombre_comercial || ''}</td>
                                <td class="text-break">${item.direccion || ''}</td>
                                <td class="text-break">${item.correo || ''}</td>
                                <td>${item.estado || ''}</td>
                                <td class="text-center">${accionesHtml || '<span class="text-muted">—</span>'}</td>
                            </tr>
                        `);
                    });

                    if (total > registros.length) {
                        $note.removeClass('d-none').text(`Se muestran los primeros ${registros.length} establecimientos de ${total}. Usa el módulo dedicado para revisar el listado completo.`);
                    }

                    $table.removeClass('d-none');
                },
                error: function() {
                    $tbody.empty();
                    $table.addClass('d-none');
                    $empty.removeClass('d-none').text('No se pudo cargar los establecimientos. Intenta nuevamente.');
                }
            });
        }

        $('#btn-show-establecimiento-form').on('click', function() {
            prepararFormularioNuevoEstablecimiento()?.then(function() {
                toggleEstablecimientosForm(true);
            });
        });

        $('#btn-regresar-establecimientos').on('click', function() {
            resetEstablecimientoForm();
            toggleEstablecimientosForm(false);
        });

        $('#btn-guardar-establecimiento').on('click', function() {
            guardarEstablecimiento();
        });

        $(document).on('click', '.btn-edit-establecimiento', function(e) {
            e.preventDefault();
            const id = $(this).data('id');
            prepararFormularioEditarEstablecimiento(id);
        });

        $(document).on('click', '.btn-delete-establecimiento', async function(e) {
            e.preventDefault();
            const id = $(this).data('id');
            if (!id) {
                return;
            }

            const result = await Swal.fire({
                title: '¿Eliminar establecimiento?',
                text: 'Esta acción no se puede deshacer.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Aceptar',
                cancelButtonText: 'Cancelar',
                allowOutsideClick: false
            });

            if (!result.isConfirmed) {
                return;
            }

            Swal.fire({
                title: 'Eliminando establecimiento',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: eliminarEstablecimientoUrl.replace('__ID__', id),
                type: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                }
            }).done(async function(res) {
                Swal.close();
                await Swal.fire({
                    icon: 'success',
                    title: 'Éxito',
                    text: res?.message || 'Establecimiento eliminado correctamente.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                const camaraId = camaraIdActual || camara_selected?.id || $('#nuevo_camara_hidden').val();
                cargarTablaEstablecimientosModal(camaraId);
                refrescarKPIs(camaraId);
            }).fail(async function(xhr) {
                Swal.close();
                let mensaje = 'No se pudo eliminar el establecimiento.';
                if (xhr.status === 403) {
                    mensaje = xhr.responseJSON?.message || 'No tiene permisos para eliminar este registro.';
                } else if (xhr.responseJSON?.error) {
                    mensaje = xhr.responseJSON.error;
                } else if (xhr.responseText) {
                    try {
                        mensaje = JSON.parse(xhr.responseText).error || mensaje;
                    } catch (_) {
                        mensaje = xhr.responseText;
                    }
                }

                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: mensaje,
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
            });
        });

        $('#nuevo_pais').on('change', function() {
            const paisId = $(this).val();
            cargarProvinciasNuevo(paisId);
        });

        $('#nuevo_provincia').on('change', function() {
            const paisId = $('#nuevo_pais').val();
            const provinciaId = $(this).val();
            cargarCantonesNuevo(paisId, provinciaId);
        });

        $('#nuevo_canton').on('change', function() {
            const paisId = $('#nuevo_pais').val();
            const provinciaId = $('#nuevo_provincia').val();
            const cantonId = $(this).val();
            cargarParroquiasNuevo(paisId, provinciaId, cantonId);
        });

        $('#actividad_economica_est').on('change', function() {
            if (ignoreActividadChange) {
                return;
            }
            const seleccionadas = $(this).val() || [];
            if (seleccionadas.length > 5) {
                ignoreActividadChange = true;
                $(this).val(prevSeleccionActividadesEst).trigger('change');
                ignoreActividadChange = false;
                Swal.fire({
                    icon: 'warning',
                    title: 'Máximo permitido',
                    text: 'Solo puedes seleccionar hasta 5 actividades económicas.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                return;
            }

            prevSeleccionActividadesEst = seleccionadas.slice();
            renderActividadesSeleccionadasEst();
        });

        $(document).on('click', '#selectedList_est .remove-item', function() {
            const id = $(this).closest('.selected-item').data('id');
            const $select = $('#actividad_economica_est');
            if (!$select.length) {
                return;
            }
            const seleccionadas = $select.val() || [];
            const nuevas = seleccionadas.filter(function(item) {
                return String(item) !== String(id);
            });

            ignoreActividadChange = true;
            $select.val(nuevas).trigger('change');
            ignoreActividadChange = false;

            prevSeleccionActividadesEst = nuevas.slice();
            renderActividadesSeleccionadasEst();
        });

        if ($.fn.datepicker) {
            $('#nuevo_fecha_inicio_actividades, #nuevo_fecha_cese_actividades, #nuevo_fecha_reinicio_actividades').datepicker({
                format: 'dd/mm/yyyy',
                autoclose: true,
                todayHighlight: true,
                language: 'es'
            });
        }

        /***********************************************************************************
         *                                                                                 *
         *                   CARGA DE DATOS EN EL MODAL DE EDICION                         *
         *                                                                                 *
         * *********************************************************************************/


        $(document).on('click', '.open-modal', function() {
            console.log('Click en botón editar capturado');
            var button = $(this);
            var camaraId = button.data('id');

            console.log('Cargo ID:', camaraId);

            Swal.fire({
                title: 'Cargando información de Cámara',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            // Limpiar visuales y datos anteriores
            $('#selectedList_mod').empty();
            $('#actividad_economica_mod').val(null).trigger('change');
            $('#hiddenSelectedItemsMod').val('');
            window.selectedItemsMod = [];
            window.totalSeleccionadosMod = 0;

            $.ajax({
                url: "{{ route('admin.detalle_camara', ':id') }}".replace(':id', camaraId),
                method: 'GET',
                success: async function(response) {
                    camara_selected = response;
                    camaraIdActual = camaraId;
                    console.log('Datos recibidos:', response);

                    toggleEstablecimientosForm(false);

                    // Cargar datos en campos
                    $('#camara_id').val(response.id);
                    (function() {
                        const raw = response.created_at || '';
                        let formatted = '';
                        if (raw) {
                            const dt = new Date(raw);
                            if (!Number.isNaN(dt.getTime())) {
                                const dia = String(dt.getDate()).padStart(2, '0');
                                const mes = String(dt.getMonth() + 1).padStart(2, '0');
                                const año = dt.getFullYear();
                                const hora = String(dt.getHours()).padStart(2, '0');
                                const minuto = String(dt.getMinutes()).padStart(2, '0');
                                formatted = `${dia}/${mes}/${año} ${hora}:${minuto}`;
                            }
                        }
                        $('#fecha_registro_camara_mod').val(formatted);
                    })();
                    $('#fecha_ingreso_mod').val(response.fecha_ingreso.split('-').reverse()
                        .join('/'));
                    $('#ruc_mod').val(response.ruc);
                    $('#razon_social_mod').val(response.razon_social);
                    $('#tipo_institucion_mod').val(response.tipo_institucion || '');
                    $('#numero_resolucion_acuerdo_mod').val(response.numero_resolucion_acuerdo || '');
                    (function() {
                        const ministerioNombre = (response.ministerio_emisor_resolucion || '').toString().trim();
                        const ministerioId = response.ministerio_emisor_resolucion_id || '';
                        const $select = $('#ministerio_emisor_resolucion_mod');
                        const api = $select.data('msApi');

                        if (ministerioId && $select.find(`option[value="${CSS.escape(ministerioId)}"]`).length) {
                            $select.val(String(ministerioId)).trigger('change');
                            if (api && typeof api.rebuild === 'function') {
                                api.rebuild();
                            }
                            return;
                        }

                        if (ministerioNombre) {
                            const ministerioUpper = ministerioNombre.toUpperCase();
                            const matchOption = $select.find('option').filter(function() {
                                return $(this).text().trim().toUpperCase() === ministerioUpper;
                            }).first();
                            let selectedValue = '';
                            if (matchOption.length) {
                                selectedValue = matchOption.val();
                            } else {
                                selectedValue = `__dyn_${Date.now()}`;
                                $select.append(
                                    `<option value="${selectedValue}">${ministerioNombre}</option>`
                                );
                            }
                            $select.val(selectedValue).trigger('change');
                            if (api && typeof api.rebuild === 'function') {
                                api.rebuild();
                            }
                        } else {
                            $select.val('').trigger('change');
                            if (api && typeof api.rebuild === 'function') {
                                api.rebuild();
                            }
                        }
                    })();
                    $('#cedula_representante_legal_mod').val(response
                        .cedula_representante_legal);
                    $('#representante_legal_mod').val(response.representante_legal);
                    $('#telefono_representante_legal_mod').val(response
                        .telefono_representante_legal);
                    $('#correo_representante_legal_mod').val(response
                        .correo_representante_legal.toLowerCase());
                    $('#cargo_representante_legal_mod').val(response
                        .cargo_representante_legal);
                    $('#direccion_representante_legal_mod').val(response
                        .direccion_representante_legal);

                    $('#tipo_regimen_mod').val(response.dato_tributario.tipo_regimen);
                    $('#agente_retencion_mod').val(response.dato_tributario
                        .agente_retencion);
                    $('#contribuyente_especial_mod').val(response.dato_tributario
                        .contribuyente_especial);
                    $('#pais_mod').val(response.dato_tributario.id_pais).trigger('change');

                    // Establecimientos
                    $('#abiertos-count').text(response.establecimientos?.abiertos ?? 0);
                    $('#cerrados-count').text(response.establecimientos?.cerrados ?? 0);
                    cargarTablaEstablecimientosModal(camaraId);

                    // Establecer fechas
                    $('#fecha_registro_mod').datepicker('setDate', convertirAFecha(response
                        .dato_tributario.fecha_registro_sri));
                    $('#fecha_constitucion_mod').datepicker('setDate', convertirAFecha(
                        response.dato_tributario.fecha_constitucion));

                    // Calcular antigüedad
                    var hoy = new Date();
                    const fechaConstitucionDate = convertirAFecha($(
                        '#fecha_constitucion_mod').val());
                    if (!isNaN(fechaConstitucionDate.getTime())) {
                        var years = hoy.getFullYear() - fechaConstitucionDate.getFullYear();
                        var months = hoy.getMonth() - fechaConstitucionDate.getMonth();
                        if (months < 0) {
                            years--;
                            months += 12;
                        }
                        $('#anios_creacion_mod').val(`${years} años, ${months} meses`);
                    }

                    // Cargar ubicación
                    const paisId = response.dato_tributario.id_pais;
                    const provinciaId = response.dato_tributario.id_provincia;
                    const cantonId = response.dato_tributario.id_canton;
                    const parroquiaId = response.dato_tributario.id_parroquia;

                    $.ajax({
                        url: "{{ route('funciones_generales.get_provincias') }}",
                        method: 'GET',
                        data: {
                            id_pais: paisId
                        },
                        success: function(respProv) {
                            const $provincia = $('#provincia_mod');
                            $provincia.empty().append(
                                '<option value="-1">Seleccionar</option>');
                            respProv.provincias.forEach(p => {
                                $provincia.append(
                                    `<option value="${p.id}">${p.nombre}</option>`
                                );
                            });
                            $provincia.val(provinciaId).trigger('change');

                            $.ajax({
                                url: "{{ route('funciones_generales.get_cantones') }}",
                                method: 'GET',
                                data: {
                                    id_pais: paisId,
                                    id_provincia: provinciaId
                                },
                                success: function(respCanton) {
                                    const $canton = $(
                                        '#canton_mod');
                                    $canton.empty().append(
                                        '<option value="-1">Seleccionar</option>'
                                    );
                                    respCanton.cantones.forEach(
                                        c => {
                                            $canton.append(
                                                `<option value="${c.id}">${c.nombre}</option>`
                                            );
                                        });
                                    $canton.val(cantonId).trigger(
                                        'change');

                                    $.ajax({
                                        url: "{{ route('funciones_generales.get_parroquias') }}",
                                        method: 'GET',
                                        data: {
                                            id_pais: paisId,
                                            id_provincia: provinciaId,
                                            id_canton: cantonId
                                        },
                                        success: function(
                                            respParroquia
                                        ) {
                                            const
                                                $parroquia =
                                                $(
                                                    '#parroquia_mod'
                                                );
                                            $parroquia
                                                .empty()
                                                .append(
                                                    '<option value="-1">Seleccionar</option>'
                                                );
                                            respParroquia
                                                .parroquias
                                                .forEach(
                                                    parroquia => {
                                                        $parroquia
                                                            .append(
                                                                `<option value="${parroquia.id}">${parroquia.nombre}</option>`
                                                            );
                                                    });
                                            $parroquia
                                                .val(
                                                    parroquiaId
                                                );
                                        }
                                    });
                                }
                            });
                        }
                    });

                    // Dirección
                    $('#calle_mod').val(response.dato_tributario.calle);
                    $('#manzana_mod').val(response.dato_tributario.manzana);
                    $('#numero_mod').val(response.dato_tributario.numero);
                    $('#interseccion_mod').val(response.dato_tributario.interseccion);
                    $('#referencia_mod').val(response.dato_tributario.referencia);

                    // Logo
                    const dropzoneEdit = window.logoDropzones ? window.logoDropzones['#logo-dropzone-mod'] : null;
                    if (dropzoneEdit) {
                        if (response.logo) {
                            const logoFullPath = "{{ asset('storage') }}/" + response.logo;
                            dropzoneEdit.setPreview(logoFullPath);
                        } else {
                            dropzoneEdit.reset();
                        }
                    }

                    // ACTIVIDADES ECONÓMICAS
                    let actividadesEconomicas = response.dato_tributario
                        .actividades_economicas;

                    if (typeof actividadesEconomicas === 'string') {
                        try {
                            actividadesEconomicas = JSON.parse(actividadesEconomicas);
                        } catch (e) {
                            actividadesEconomicas = [];
                        }
                    }

                    if (Array.isArray(actividadesEconomicas)) {
                        actividadesEconomicas.forEach(function(id) {
                            id = parseInt(id);
                            const optionText = $(
                                `#actividad_economica_mod option[value="${id}"]`
                            ).text();

                            if (!selectedItemsMod.includes(id)) {
                                selectedItemsMod.push(id);
                                window.totalSeleccionadosMod++;
                            }

                            $('#selectedList_mod').append(`
                        <span class="badge bg-primary me-2 selected-item" data-id="${id}">
                            ${optionText} <span class="remove-item" style="cursor: pointer;">&times;</span>
                        </span>
                    `);

                            $(`#actividad_economica_mod option[value="${id}"]`)
                                .prop('selected', true);
                        });

                        syncHiddenInput('mod');
                        $('#actividad_economica_mod').val(null).trigger('change');
                    }

                    actividadesPermitidas = [];
                    if (Array.isArray(actividadesEconomicas)) {
                        actividadesPermitidas = actividadesEconomicas.map(function(id) {
                            return parseInt(id);
                        }).filter(function(id) {
                            return !Number.isNaN(id);
                        });
                    }
                    actualizarOpcionesActividadesEst(actividadesPermitidas);

                    // Documentos
                    const endpoints = {
                        'escritura-container': "{{ route('admin.get_escrituras_camara') }}",
                        'estatuto-container': "{{ route('admin.get_estatutos_camara') }}",
                        'nombramiento-container': "{{ route('admin.get_nombramientos_camara') }}",
                        'ruc-container': "{{ route('admin.get_ruc_camara') }}",
                        'varios-container': "{{ route('admin.get_varios_camara') }}"
                    };

                    for (let [containerId, url] of Object.entries(endpoints)) {
                        $.ajax({
                            url: url,
                            type: "GET",
                            data: {
                                camara_id: camaraId
                            },
                            success: function(response) {
                                let container = $(`#${containerId}`);
                                container.empty();
                                if (!response.length) {
                                    container.append(
                                        `<div class="row"><div class="col-md-12">No hay Documentos cargados</div></div><div class="row"><div class="col-md-12">&nbsp;</div></div>`
                                    );
                                } else {
                                    response.forEach(item => {
                                        container.append(`
                                    <div class="row"><div class="col-md-12">${item.titulo}</div></div>
                                    <div class="row">
                                        <div class="col-md-3">&nbsp;</div>
                                        <div class="col-md-6 boton-container"><button type="button" class="btn btn-info" onclick="showFile('${item.id}')">Ver</button></div>
                                        <div class="col-md-4">&nbsp;</div>
                                    </div>
                                    <div class="row"><div class="col-md-12">&nbsp;</div></div>
                                `);
                                    });
                                }
                            }
                        });
                    }

                    Swal.close();
                    $('#ModalModificarCamara').modal('show');
                },
                error: function(xhr) {
                    console.error(xhr.responseText);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al momento de Cargar la Cámara',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                }
            });
        });



        /***********************************************************************************
         *                                                                                 *
         *                         VALIDACION Y ENVIO DE DATOS                             *
         *                         PARA LA EDICION DE LA CAMARA                            *
         *                                                                                 *
         * *********************************************************************************/


        $('#btn-modificar-camara').on('click', async function(e) {
            e.preventDefault();

            if ($('#fecha_ingreso_mod').val() == "") {
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Fecha de Inscripción/Afiliación de la Cámara',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#fecha_ingreso_mod').focus();
                return;
            }

            if (!/^\d{13}$/.test($('#ruc_mod').val())) {
                $("#error-ruc-mod").show();
                //alert('El RUC debe tener 13 dígitos');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'El RUC debe tener 13 dígitos',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#ruc_mod').focus();
                return;
            }

            if ($('#razon_social_mod').val() == "") {
                //alert('Debe ingresar la Razón Social');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Razón Social',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#razon_social_mod').focus();
                return;
            }

            if (!/^\d{10}$/.test($('#cedula_representante_legal_mod').val())) {
                $("#error-cedula-mod").show();
                //alert('La Cédula del Representante Legal debe tener 10 dígitos');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'La Cédula del Representante Legal debe tener 10 dígitos',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#cedula_representante_legal_mod').focus();
                return;
            }

            if ($('#representante_legal_mod').val() == "") {
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar el Nombre completo del Representante Legal',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#representante_legal_mod').focus();
                return;
            }

            if ($('#telefono_representante_legal_mod').val() == "") {
                //alert('Debe ingresar el Teléfono del Representante Legal');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar el Teléfono del Representante Legal',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#telefono_representante_legal_mod').focus();
                return;
            }


            if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test($(
                    '#correo_representante_legal_mod').val())) {
                $("#error-correo-mod").show();
                //alert('Debe registrar un correo con formato válido');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe registrar un correo con formato válido',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#correo_representante_legal_mod').focus();
                return;
            }

            if ($('#cargo_representante_legal_mod').val() == "") {
                //alert('Debe ingresar el Cargo del Representante Legal');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar el Cargo del Representante Legal',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#cargo_representante_legal_mod').focus();
                return;
            }

            if ($('#direccion_representante_legal_mod').val() == "") {
                //alert('Debe ingresar la Dirección del Representante Legal');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Dirección del Representante Legal',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#direccion_representante_legal_mod').focus();
                return;
            }

            if ($('#tipo_regimen_mod').val() == "-1") {
                //alert('Debe seleccionar un Tipo de Régimen');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar un Tipo de Régimen',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#tipo_regimen_mod').focus();
                return;
            }

            if ($('#fecha_registro_mod').val() == "") {
                //alert('Debe ingresar la Fecha de Registro de la Cámara');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Fecha de Registro de la Cámara',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#fecha_registro_mod').focus();
                return;
            }

            if ($('#fecha_constitucion_mod').val() == "") {
                //alert('Debe ingresar la Fecha de Constitución de la Cámara');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Fecha de Constitución de la Cámara',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#fecha_constitucion_mod').focus();
                return;
            }

            // Validación de que la Fecha de Constitución sea menor a la Fecha de Registro
            var fechaConstitucion = $('#fecha_constitucion_mod').val();
            var fechaRegistro = $('#fecha_registro_mod').val();

            if (fechaConstitucion && fechaRegistro) {
                // Convertir las fechas al formato correcto
                var fechaConstitucionDate = convertirAFecha(fechaConstitucion);
                var fechaRegistroDate = convertirAFecha(fechaRegistro);


                // Validar si las fechas son válidas
                if (!isNaN(fechaConstitucionDate.getTime()) && !isNaN(fechaRegistroDate
                        .getTime())) {
                    if (fechaConstitucionDate >= fechaRegistroDate) {
                        //alert('La Fecha de Constitución debe ser menor a la Fecha de Registro');
                        await Swal.fire({
                            target: document.getElementById('ModalModificarCamara'),
                            icon: 'error',
                            title: 'Error',
                            text: 'La Fecha de Constitución debe ser menor a la Fecha de Registro',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        $('#error-fecha-constitucion-mod').show();
                        $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                        $('#fecha_constitucion_mod').focus();
                        return;
                    }
                }
            }

            if ($('#agente_retencion_mod').val() == "-1") {
                //alert('Debe indicar si la Cámara es o no un Agente de Retención');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe indicar si la Cámara es o no un Agente de Retención',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#agente_retencion_mod').focus();
                return;
            }

            if ($('#contribuyente_especial_mod').val() == "-1") {
                //alert('Debe indicar si la Cámara es o no un Contribuyente Especial');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe indicar si la Cámara es o no un Contribuyente Especial',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#contribuyente_especial_mod').focus();
                return;
            }

            if ($('#pais_mod').val() == "-1") {
                //alert('Debe seleccionar el País');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar el País',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#pais_mod').focus();
                return;
            }

            if ($('#provincia_mod').val() == "-1") {
                //alert('Debe seleccionar la Provincia');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar la Provincia',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#provincia_mod').focus();
                return;
            }

            if ($('#canton_mod').val() == "-1") {
                //alert('Debe seleccionar el Cantón');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar el Cantón',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#canton_mod').focus();
                return;
            }

            if ($('#parroquia_mod').val() == "-1") {
                //alert('Debe seleccionar la Parroquia');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar la Parroquia',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#parroquia_mod').focus();
                return;
            }

            if ($('#calle_mod').val() == "") {
                //alert('Debe ingresar la Calle en la Dirección Tributaria');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Calle en la Dirección Tributaria',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#calle_mod').focus();
                return;
            }

            if ($('#manzana_mod').val() == "") {
                //alert('Debe ingresar la Manzana en la Dirección Tributaria');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Manzana en la Dirección Tributaria',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#manzana_mod').focus();
                return;
            }

            if ($('#numero_mod').val() == "") {
                //alert('Debe ingresar el Número en la Dirección Tributaria');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar el Número en la Dirección Tributaria',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#numero_mod').focus();
                return;
            }

            if ($('#interseccion_mod').val() == "") {
                //alert('Debe ingresar la Intersección en la Dirección Tributaria');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Intersección en la Dirección Tributaria',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#interseccion_mod').focus();
                return;
            }

            if ($('#referencia_mod').val() == "") {
                //alert('Debe ingresar la Referencia en la Dirección Tributaria');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Referencia en la Dirección Tributaria',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#referencia_mod').focus();
                return;
            }

            // === VALIDACIÓN de Actividades Económicas directo del select ===
            const seleccionadas = $('#selectedList_mod .selected-item')
                .map((i, el) => String($(el).data('id')))
                .get();

            // Validación
            if (seleccionadas.length === 0) {
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar al menos una Actividad Económica',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                return;
            }


            $('#hiddenSelectedItemsMod').val(seleccionadas.join(','));

            const formData = new FormData(document.getElementById('ModalModificarCamara'));
            formData.delete('actividad_economica_mod[]');
            seleccionadas.forEach(id => formData.append('actividad_economica_mod[]', id));

            console.log('IDs desde badges:', seleccionadas);
            console.log('FormData:', Array.from(formData.entries()));

            Swal.fire({
                target: document.getElementById('ModalModificarCamara'),
                title: 'Enviando datos para modificación de Cámara',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                    url: "{{ route('admin.modificar_camara') }}",
                    type: "POST",
                    dataType: "json", // esperamos JSON
                    data: formData,
                    cache: false,
                    contentType: false,
                    processData: false,
                    timeout: 20000, // 20s por si acaso
                    headers: {
                        'X-CSRF-TOKEN': $('input[name="_token"]').val() || $(
                            'meta[name="csrf-token"]').attr('content')
                    }
                })
                .done(async function(res) {
                    Swal.close();
                    // Si por alguna razón vino texto, intenta parsear
                    if (typeof res === 'string') {
                        try {
                            res = JSON.parse(res);
                        } catch (e) {
                            res = {
                                success: false,
                                message: res
                            };
                        }
                    }

                    const ok = !!res.success;
                    await Swal.fire({
                        icon: ok ? 'success' : 'warning',
                        title: ok ? 'Éxito' : 'Atención',
                        text: res.message || (ok ? 'Operación completada.' :
                            'No se pudo completar la operación.'),
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    window.location.href = window.location.href.split('?')[0] +
                        '?noCache=' + new Date().getTime();
                })
                .fail(async function(xhr) {
                    Swal.close();
                    let msg = 'Ocurrió un error inesperado.';
                    if (xhr.status === 419) msg =
                        'Sesión expirada (419). Recarga la página.';
                    else if (xhr.responseJSON?.error) msg = xhr.responseJSON.error;
                    else if (xhr.responseText) {
                        try {
                            msg = JSON.parse(xhr.responseText).error || xhr.responseText;
                        } catch {
                            msg = xhr.responseText;
                        }
                    }

                    await Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                });

        });




        /**********************************************************************************
         *                                                                                 *
         *                         EVENTOS PARA LOS SELECTORES                             *
         *                         DE UBICACION EN LOS MODALES DE CAMARA                   *
         *                                                                                 *
         * *********************************************************************************/

        // ========== FORMULARIO CREAR ==========
        $('#pais').change(function() {
            let paisId = $(this).val();
            if (paisId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_provincias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId
                    },
                    success: function(response) {
                        let $provinciaSelect = $('#provincia');
                        let $cantonSelect = $('#canton');
                        let $parroquiaSelect = $('#parroquia');
                        $provinciaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $cantonSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.provincias.forEach(provincia => {
                            $provinciaSelect.append(
                                `<option value=${provincia.id}>${provincia.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar las provincias.');
                    }
                });
            }
        });

        $('#provincia').change(function() {
            let paisId = $('#pais').val();
            let provinciaId = $(this).val();
            if (paisId != -1 && provinciaId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_cantones') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId
                    },
                    success: function(response) {
                        let $cantonSelect = $('#canton');
                        let $parroquiaSelect = $('#parroquia');
                        $cantonSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.cantones.forEach(canton => {
                            $cantonSelect.append(
                                `<option value=${canton.id}>${canton.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar los cantones.');
                    }
                });
            }
        });

        $('#canton').change(function() {
            let paisId = $('#pais').val();
            let provinciaId = $('#provincia').val();
            let cantonId = $(this).val();
            if (paisId != -1 && provinciaId != -1 && cantonId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_parroquias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId,
                        id_canton: cantonId
                    },
                    success: function(response) {
                        let $parroquiaSelect = $('#parroquia');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.parroquias.forEach(parroquia => {
                            $parroquiaSelect.append(
                                `<option value=${parroquia.id}>${parroquia.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar las parroquias.');
                    }
                });
            }
        });


        // ========== FORMULARIO MODIFICAR ==========
        $('#pais_mod').change(function() {
            let paisId = $(this).val();
            if (paisId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_provincias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId
                    },
                    success: function(response) {
                        let $provinciaSelect = $('#provincia_mod');
                        let $cantonSelect = $('#canton_mod');
                        let $parroquiaSelect = $('#parroquia_mod');
                        $provinciaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $cantonSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.provincias.forEach(provincia => {
                            $provinciaSelect.append(
                                `<option value=${provincia.id}>${provincia.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar las provincias.');
                    }
                });
            }
        });

        $('#provincia_mod').change(function() {
            let paisId = $('#pais_mod').val();
            let provinciaId = $(this).val();
            if (paisId != -1 && provinciaId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_cantones') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId
                    },
                    success: function(response) {
                        let $cantonSelect = $('#canton_mod');
                        let $parroquiaSelect = $('#parroquia_mod');
                        $cantonSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.cantones.forEach(canton => {
                            $cantonSelect.append(
                                `<option value=${canton.id}>${canton.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar los cantones.');
                    }
                });
            }
        });

        $('#canton_mod').change(function() {
            let paisId = $('#pais_mod').val();
            let provinciaId = $('#provincia_mod').val();
            let cantonId = $(this).val();
            if (paisId != -1 && provinciaId != -1 && cantonId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_parroquias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId,
                        id_canton: cantonId
                    },
                    success: function(response) {
                        let $parroquiaSelect = $('#parroquia_mod');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.parroquias.forEach(parroquia => {
                            $parroquiaSelect.append(
                                `<option value=${parroquia.id}>${parroquia.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar las parroquias.');
                    }
                });
            }
        });

    });
</script>


<script>
    /*----------------------------------------------------
                 EVENTO AJAX PARA ELIMINAR UNA CAMARA
                 ACTUALMENTE NO ESTA OPERATIVO YA QUE
                 NO TENEMOS BOTON DE ELIMINAR EN EL FRONT
        ----------------------------------------------------*/
    $(function() {
        // Instancia del DataTable
        const dt = $('#dataTable').DataTable();

        // Delegación: el contenido se dibuja dinámicamente
        $(document).on('click', '.btn-eliminar', async function() {
            const $btn = $(this);
            const id = $btn.data('id');

            // Confirmación
            const {
                isConfirmed
            } = await Swal.fire({
                icon: 'warning',
                title: 'Eliminar registro',
                html: 'Esta acción no se puede deshacer. ¿Deseas continuar?',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                focusCancel: true,
                allowOutsideClick: false
            });
            if (!isConfirmed) return;

            // Bloquear botón para evitar doble click
            $btn.prop('disabled', true);

            // Loader (sin await)
            Swal.fire({
                title: 'Eliminando...',
                text: 'Por favor espere',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                    url: "#".replace(':id', id),
                    type: "POST",
                    dataType: "json",
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    timeout: 20000
                })
                .done(async function(res) {
                    Swal.close();

                    // Normaliza respuesta
                    if (typeof res === 'string') {
                        try {
                            res = JSON.parse(res);
                        } catch {
                            res = {
                                success: false,
                                message: res
                            };
                        }
                    }

                    const ok = !!res.success;
                    await Swal.fire({
                        icon: ok ? 'success' : 'warning',
                        title: ok ? 'Eliminado' : 'Atención',
                        text: res.message || (ok ? 'Registro eliminado.' :
                            'No se pudo eliminar.'),
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });

                    if (ok) {
                        // Recarga DataTable sin resetear paginación
                        dt.ajax.reload(null, false);
                    }
                })
                .fail(async function(xhr) {
                    Swal.close();
                    let msg = 'Error eliminando el registro.';
                    if (xhr.status === 404) msg = xhr.responseJSON?.error ||
                        'Cámara no encontrada.';
                    else if (xhr.status === 409) msg = xhr.responseJSON?.error ||
                        'No se puede eliminar por dependencias.';
                    else if (xhr.responseJSON?.error) msg = xhr.responseJSON.error;
                    else if (xhr.responseText) {
                        try {
                            msg = JSON.parse(xhr.responseText).error || xhr.responseText;
                        } catch {
                            msg = xhr.responseText;
                        }
                    }

                    await Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                })
                .always(function() {
                    $btn.prop('disabled', false);
                });
        });
    });
</script>
