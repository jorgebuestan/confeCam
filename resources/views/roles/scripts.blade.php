@push('scripts')
    <script>
        /*-----------------------------------------------------
            MODALES DE CREACIÓN Y EDICIÓN DE ROLES + AJAX
            Maneja la creación, edición y eliminación de roles
        -------------------------------------------------------*/

        $(function() {
            // ====== Rutas (ajusta si cambian tus names/paths) ======
            const ROUTES = {
                store: "{{ route('roles.store') }}",
                update: (id) => "{{ url('roles') }}/" + id,
                destroy: (id) => "{{ url('roles') }}/" + id,
            };
            const CSRF = $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]:first').val();

            // ======================================================
            // CREAR ROL  (POST /roles)  => { name, permissions[] }
            // ======================================================
            $('#createRoleForm').off('submit').on('submit', function(e) {
                e.preventDefault();

                const name = ($('#createRoleName').val() || '')
                    .trim(); // Asegúrate de tener este id en el input del modal create
                const perms = $('#createRoleModal .perm-checkbox:checked').map((_, el) => el.value).get();

                console.log('[STORE] Enviando datos:', {
                    name,
                    permissions: perms
                });

                $.ajax({
                    type: 'POST',
                    url: ROUTES.store,
                    data: {
                        _token: CSRF,
                        name,
                        permissions: perms
                    },
                    success: function() {
                        console.log('[STORE] Respuesta OK');
                        Swal.fire({
                            icon: 'success',
                            title: 'Rol creado',
                            text: 'El nuevo rol ha sido creado correctamente.',
                            confirmButtonText: 'OK'

                        }).then(() => {
                            $('#createRoleModal').modal('hide');
                            $('#createRoleForm')[0].reset();
                            location.reload(); // si quieres refrescar la página
                        });
                    },
                    error: function(xhr) {
                        console.log('[STORE] Error:', xhr.responseJSON);
                        const errs = xhr.responseJSON?.errors;
                        const msg = errs ? Object.values(errs).map(e => `<li>${e}</li>`).join(
                                '') :
                            (xhr.responseJSON?.message || 'Error al crear el rol.');
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            html: `<ul class="text-start m-0">${msg}</ul>`
                        });
                    }
                });
            });

            // ======================================================
            // EDITAR ROL (Modal)  Precarga + Filtro + Contador
            // ======================================================
            const $editModal = $('#editRoleModal');
            const $editSearch = $('#edit-perm-search');
            const $editCount = $('#edit-perm-count');

            function editUpdateCount() {
                $editCount.text($editModal.find('.perm-checkbox-edit:checked').length);
            }

            function editApplyFilter() {
                const q = ($editSearch.val() || '').toLowerCase();
                $editModal.find('.permission-submodule').each(function() {
                    const show = this.textContent.toLowerCase().includes(q);
                    $(this).toggle(show);
                });
                $editModal.find('.permission-module').each(function() {
                    const anyVisible = $(this).find('.permission-submodule:visible').length > 0;
                    $(this).toggle(anyVisible);
                });
            }

            // Precarga al abrir (usa data-id, data-name, data-permission-ids)
            $editModal.off('show.bs.modal').on('show.bs.modal', function(e) {
                const btn = e.relatedTarget;
                if (!btn) return;

                const roleId = btn.getAttribute('data-id') || '';
                const roleName = btn.getAttribute('data-name') || '';
                let ids = [];
                try {
                    ids = JSON.parse(btn.getAttribute('data-permission-ids') || '[]');
                } catch {}

                $('#editRoleId').val(roleId);
                $('#editRoleName').val(roleName);

                const set = new Set(ids.map(v => String(v)));
                $editModal.find('.perm-checkbox-edit').prop('checked', false).each(function() {
                    if (set.has(String(this.value))) this.checked = true;
                });

                // reset filtro + contador + mostrar todo
                $editSearch.val('');
                $editModal.find('.permission-submodule, .permission-module').show();
                editApplyFilter();
                editUpdateCount();
            });

            // Contador en tiempo real y filtro
            $editModal.off('change', '.perm-checkbox-edit')
                .on('change', '.perm-checkbox-edit', editUpdateCount);

            $editSearch.off('input').on('input', editApplyFilter);

            // ======================================================
            // EDITAR ROL  (PUT /roles/{id}) => { name, permissions[] }
            // ======================================================
            $('#editRoleForm').off('submit').on('submit', function(e) {
                e.preventDefault();

                const roleId = $('#editRoleId').val();
                const name = ($('#editRoleName').val() || '').trim();
                const perms = $editModal.find('.perm-checkbox-edit:checked').map((_, el) => el.value).get();

                console.log('[UPDATE] Rol ID:', roleId, 'Payload:', {
                    name,
                    permissions: perms
                });

                $.ajax({
                    type: 'POST', // usamos POST con _method=PUT
                    url: ROUTES.update(roleId),
                    data: {
                        _token: CSRF,
                        _method: 'PUT',
                        name,
                        permissions: perms
                    },
                    success: function() {
                        console.log('[UPDATE] Rol actualizado OK');
                        Swal.fire({
                            icon: 'success',
                            title: 'Rol actualizado',
                            text: 'Los cambios se guardaron correctamente.',
                            confirmButtonText: 'OK'
                        }).then(() => {
                            $('#editRoleModal').modal('hide');
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        console.log('[UPDATE] Error:', xhr.responseJSON);
                        const errs = xhr.responseJSON?.errors;
                        const msg = errs ? Object.values(errs).map(e => `<li>${e}</li>`).join(
                                '') :
                            (xhr.responseJSON?.message || 'Error al actualizar el rol.');
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            html: `<ul class="text-start m-0">${msg}</ul>`
                        });
                    }
                });
            });

            // ======================================================
            // ELIMINAR ROL (DELETE /roles/{id})
            // ======================================================
            $(document).off('click', '.delete-role-btn').on('click', '.delete-role-btn', function() {
                const roleId = $(this).data('id');

                Swal.fire({
                    title: '¿Eliminar rol?',
                    text: 'Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((r) => {
                    if (!r.isConfirmed) return;

                    console.log('[DESTROY] Eliminando rol ID:', roleId);

                    $.ajax({
                        type: 'POST', // DELETE con _method
                        url: ROUTES.destroy(roleId),
                        data: {
                            _token: CSRF,
                            _method: 'DELETE'
                        },
                        success: function(res) {
                            console.log('[DESTROY] Rol eliminado OK', res);
                            Swal.fire({
                                icon: 'success',
                                title: 'Rol eliminado',
                                text: res?.message || 'El rol fue eliminado.',
                                confirmButtonText: 'OK'
                            }).then(() => {
                                location.reload();
                            });
                        },
                        error: function(xhr) {
                            console.log('[DESTROY] Error:', xhr.responseJSON);
                            Swal.fire({
                                icon: 'error',
                                title: 'Error al eliminar',
                                text: xhr.responseJSON?.message ||
                                    'Ocurrió un error.'
                            });
                        }
                    });
                });
            });
        });


        /*----------------------------------------------------
                  PAGINACIÓN Y BÚSQUEDA (client-side)
              Maneja la paginación y búsqueda  de roles
              en el frontend
         ----------------------------------------------------*/

        (function() {
            const $container = document.getElementById('contenedorRoles');
            const $search = document.getElementById('buscadorRoles');
            const $pageSizeSel = document.getElementById('selectPorPagina');
            const $pager = document.getElementById('paginacionRoles');

            if (!$container || !$pager || !$pageSizeSel) return;

            // Estado
            let q = ''; // término de búsqueda
            let pageSize = parseInt($pageSizeSel.value || '2', 10);
            let currentPage = 1;

            // Helpers
            const getCards = () => Array.from($container.querySelectorAll('.rol-card'));
            const text = (el) => (el?.textContent || '').toLowerCase();

            function filterCards() {
                const cards = getCards();
                if (!q) {
                    cards.forEach(c => c.dataset._match = '1');
                    return cards;
                }

                const needle = q.toLowerCase();
                cards.forEach(card => {
                    // Búsqueda por nombre de rol (data-nombre) o por contenido visible
                    const byName = (card.getAttribute('data-nombre') || '').includes(needle);
                    const byContent = text(card).includes(needle);
                    const matches = byName || byContent;
                    card.dataset._match = matches ? '1' : '0';
                });
                return cards;
            }

            function paginate() {
                const cards = getCards().filter(c => c.dataset._match === '1');
                const total = cards.length;
                const pages = Math.max(1, Math.ceil(total / pageSize));

                // clamp currentPage
                if (currentPage > pages) currentPage = pages;
                if (currentPage < 1) currentPage = 1;

                // Mostrar/ocultar según página
                const start = (currentPage - 1) * pageSize;
                const end = start + pageSize;

                getCards().forEach(c => c.style.display = 'none');
                cards.slice(start, end).forEach(c => c.style.display = '');

                // Construir paginación
                renderPager(pages);

                // Mensaje si no hay resultados
                renderEmptyMessage(total === 0);
            }

            function renderPager(pages) {
                const ul = $pager;
                ul.innerHTML = '';

                // Prev
                ul.appendChild(makePageItem('«', currentPage > 1, () => {
                    currentPage--;
                    paginate();
                }));

                // Números (simple, máximo 7 visibles con rango)
                const maxBtns = 7;
                let start = Math.max(1, currentPage - Math.floor(maxBtns / 2));
                let end = Math.min(pages, start + maxBtns - 1);
                if (end - start + 1 < maxBtns) start = Math.max(1, end - maxBtns + 1);

                for (let i = start; i <= end; i++) {
                    ul.appendChild(makePageItem(i, true, () => {
                        currentPage = i;
                        paginate();
                    }, i === currentPage));
                }

                // Next
                ul.appendChild(makePageItem('»', currentPage < pages, () => {
                    currentPage++;
                    paginate();
                }));
            }

            function makePageItem(label, enabled, onClick, active = false) {
                const li = document.createElement('li');
                li.className = 'page-item' + (active ? ' active' : '') + (!enabled ? ' disabled' : '');
                const a = document.createElement('a');
                a.className = 'page-link';
                a.href = '#';
                a.textContent = String(label);
                if (enabled) {
                    a.addEventListener('click', (e) => {
                        e.preventDefault();
                        onClick();
                    });
                } else {
                    a.addEventListener('click', (e) => e.preventDefault());
                }
                li.appendChild(a);
                return li;
            }

            function renderEmptyMessage(empty) {
                // crea/quita un mensajito cuando no hay coincidencias
                let emptyEl = document.getElementById('roles-empty-msg');
                if (empty) {
                    if (!emptyEl) {
                        emptyEl = document.createElement('div');
                        emptyEl.id = 'roles-empty-msg';
                        emptyEl.className = 'alert alert-light text-center mt-3';
                        emptyEl.textContent = 'No se encontraron roles o permisos para tu búsqueda.';
                        $container.parentElement.appendChild(emptyEl);
                    }
                } else if (emptyEl) {
                    emptyEl.remove();
                }
            }

            // Eventos
            $search?.addEventListener('input', function() {
                q = (this.value || '').trim();
                currentPage = 1;
                filterCards();
                paginate();
            });

            $pageSizeSel.addEventListener('change', function() {
                pageSize = parseInt(this.value || '2', 10) || 2;
                currentPage = 1;
                paginate();
            });

            // Init
            filterCards();
            paginate();
        })();

        /*----------------------------------------------------
                MODAL DE CREACION 
         ----------------------------------------------------*/
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('createRoleModal');
            if (!modal) return;

            const search = document.getElementById('perm-search');
            const counter = document.getElementById('perm-count');

            const qsa = (sel) => Array.from(modal.querySelectorAll(sel));

            function updateCount() {
                counter.textContent = qsa('.perm-checkbox:checked').length;
            }

            function applyFilter() {
                const q = (search.value || '').toLowerCase();
                qsa('.permission-submodule').forEach(sub => {
                    sub.style.display = sub.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
                qsa('.permission-module').forEach(mod => {
                    const visible = qsa('.permission-submodule', mod).some(el => el.style.display !==
                        'none');
                    mod.style.display = visible ? '' : 'none';
                });
            }

            // Reset al cerrar
            modal.addEventListener('hidden.bs.modal', () => {
                qsa('.perm-checkbox').forEach(c => c.checked = false);
                counter.textContent = '0';
                search.value = '';
                qsa('.permission-submodule, .permission-module').forEach(el => el.style.display = '');
            });

            modal.addEventListener('change', e => {
                if (e.target.classList.contains('perm-checkbox')) updateCount();
            });
            search.addEventListener('input', applyFilter);
        });

        /*----------------------------------------------------
                MODAL DE EDICIÓN 
         ----------------------------------------------------*/

        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('editRoleModal');
            if (!modal) return;

            const nameInp = document.getElementById('editRoleName');
            const idInp = document.getElementById('editRoleId');
            const search = document.getElementById('edit-perm-search');
            const countEl = document.getElementById('edit-perm-count');

            const qsA = (sel, root = modal) => Array.from(root.querySelectorAll(sel));

            function updateCount() {
                const n = qsA('.perm-checkbox-edit:checked').length;
                if (countEl) countEl.textContent = n;
            }

            function applyFilter() {
                const q = (search.value || '').toLowerCase();
                const subs = qsA('.permission-submodule');
                const mods = qsA('.permission-module');
                subs.forEach(box => box.style.display = q === '' || box.textContent.toLowerCase().includes(q) ? '' :
                    'none');
                mods.forEach(m => {
                    const visible = qsA('.permission-submodule', m).some(el => el.style.display !== 'none');
                    m.style.display = visible ? '' : 'none';
                });
            }

            // Precarga: usa show.bs.modal para tener e.relatedTarget
            modal.addEventListener('show.bs.modal', (e) => {
                const btn = e.relatedTarget;
                if (!btn) return;

                // Datos básicos
                const roleId = btn.getAttribute('data-id') || '';
                const roleName = btn.getAttribute('data-name') || '';
                idInp.value = roleId;
                nameInp.value = roleName;

                // Desmarcar todo
                qsA('.perm-checkbox-edit').forEach(c => c.checked = false);

                // Recuperar IDs desde data-*
                let ids = [];
                try {
                    ids = JSON.parse(btn.getAttribute('data-permission-ids') || '[]');
                } catch (err) {
                    ids = [];
                }

                console.log('[EDIT] roleId:', roleId, 'name:', roleName, 'permIDs:', ids);

                // Marcar los permisos
                const set = new Set(ids.map(v => String(v)));
                qsA('.perm-checkbox-edit').forEach(c => {
                    if (set.has(String(c.value))) c.checked = true;
                });

                // Reset filtro + contador
                if (search) search.value = '';
                qsA('.permission-submodule, .permission-module').forEach(el => el.style.display = '');
                applyFilter();
                updateCount();
            });

            // Contador en tiempo real
            modal.addEventListener('change', (e) => {
                if (e.target.classList.contains('perm-checkbox-edit')) updateCount();
            });

            // Filtro
            search.addEventListener('input', applyFilter);

            // Reset al cerrar
            modal.addEventListener('hidden.bs.modal', () => {
                qsA('.perm-checkbox-edit').forEach(c => c.checked = false);
                if (countEl) countEl.textContent = '0';
                if (search) search.value = '';
                qsA('.permission-submodule, .permission-module').forEach(el => el.style.display = '');
            });
        });
    </script>
@endpush
