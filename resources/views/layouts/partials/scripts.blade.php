<!-- Core Libraries -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- Bootstrap 5 (bundle incluye Popper) -->
<script src="{{ URL::asset('porto/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

<!-- jQuery UI (para datepicker) -->
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/i18n/datepicker-es.js"></script>
<script src="{{ URL::asset('porto/vendor/bootstrapv5-multiselect/js/bootstrap-multiselect.js') }}"></script>

<!-- Plugins visuales y comunes -->
<script src="{{ URL::asset('porto/vendor/common/common.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jquery-placeholder/jquery.placeholder.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jquery-browser-mobile/jquery.browser.mobile.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jquery-appear/jquery.appear.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/nanoscroller/nanoscroller.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/magnific-popup/jquery.magnific-popup.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jquery.easy-pie-chart/jquery.easypiechart.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jquery-sparkline/jquery.sparkline.js') }}"></script>

<!-- DataTables núcleo + Bootstrap5 -->
<script src="{{ URL::asset('porto/vendor/datatables/media/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/datatables/media/js/dataTables.bootstrap5.min.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/Buttons-1.4.2/js/dataTables.buttons.min.js') }}">
</script>
{{-- <script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/Buttons-1.4.2/js/buttons.bootstrap5.min.js') }}"></script> --}}
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/Buttons-1.4.2/js/buttons.html5.min.js') }}">
</script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/Buttons-1.4.2/js/buttons.print.min.js') }}">
</script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/JSZip-2.5.0/jszip.min.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/pdfmake-0.1.32/pdfmake.min.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/pdfmake-0.1.32/vfs_fonts.js') }}"></script>


<!--Validación -->
<script src="{{ URL::asset('porto/vendor/jquery-validation/jquery.validate.js') }}"></script>

<!-- Select2 -->
<script src="{{ URL::asset('porto/vendor/select2/js/select2.js') }}"></script>

<!-- Visualizaciones / Charts / Mapas -->
<script src="{{ URL::asset('porto/vendor/raphael/raphael.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/morris/morris.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/gauge/gauge.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/snap.svg/snap.svg.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/liquid-meter/liquid.meter.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/flot/jquery.flot.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/flot/jquery.flot.pie.js') }}"></script>
{{-- <script src="{{ URL::asset('porto/vendor/flot/jquery.flot.tooltip.js') }}"></script> --}}
<script src="{{ URL::asset('porto/vendor/flot/jquery.flot.resize.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/flot/jquery.flot.categories.js') }}"></script>

<!-- Mapas Vectoriales -->
<script src="{{ URL::asset('porto/vendor/jqvmap/jquery.vmap.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/data/jquery.vmap.sampledata.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/jquery.vmap.world.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.africa.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.asia.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.australia.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.europe.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.north-america.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.south-america.js') }}"></script>

<!-- PNotify (alertas) -->
<script src="{{ URL::asset('porto/vendor/pnotify/pnotify.custom.js') }}"></script>

<!-- Theme Base y Custom -->
<script src="{{ URL::asset('porto/js/theme.js') }}"></script>
<script src="{{ URL::asset('porto/js/custom.js') }}"></script>
<script src="{{ URL::asset('porto/js/theme.init.js') }}"></script>

<!-- SweetAlert2 CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


<script>
    $(document).ready(function() {
        /* === Menú de usuario === */
        $("#user-menu-button").on("click", function(e) {
            e.stopPropagation();
            $("#user-dropdown").toggleClass("hidden");
        });
        $(document).on("click", function(e) {
            if (!$(e.target).closest("#user-dropdown, #user-menu-button").length) {
                $("#user-dropdown").addClass("hidden");
            }
        });

        /* === Sidebar: solo un <details> abierto (acordeón) === */
        const groups = document.querySelectorAll('#sidebar-left > nav #sidebar-routes > li > details');
        groups.forEach((d) => {
            d.addEventListener('toggle', function() {
                if (!this.open) return;
                groups.forEach((other) => {
                    if (other !== this) other.open = false;
                });
            });
        });

        /* (opcional) En móvil, al hacer click en un enlace del sidebar, cierra el menú lateral */
        $('#sidebar-left a').on('click', function() {
            $('html').removeClass('sidebar-left-opened');
        });


        /* FLUJO PARA EL MENU EMERGENTE DEL SIDEBAR-LEFT EN MODO COLLAPSED */
        /* === Flyout portal para submenús (independiente del sidebar/porto) === */
        (function() {
            const HTML = document.documentElement;
            const isCollapsed = () => HTML.classList.contains('sidebar-left-collapsed');

            // Crea el contenedor una vez
            let portal = document.getElementById('confecam-flyout');
            if (!portal) {
                portal = document.createElement('div');
                portal.id = 'confecam-flyout';
                portal.innerHTML = `
      <div class="panel">
        <div class="title"></div>
        <div class="list"></div>
      </div>`;
                document.body.appendChild(portal);
            }
            const titleEl = portal.querySelector('.title');
            const listEl = portal.querySelector('.list');

            // Rellena data-label para cada grupo (<details>)
            $('#sidebar-left > nav #sidebar-routes > li > details').each(function() {
                if (!this.getAttribute('data-label')) {
                    const txt = $.trim($(this).find('> summary span').last().text());
                    if (txt) this.setAttribute('data-label', txt);
                }
            });

            let closeTimer = null;
            const clearCloseTimer = () => {
                if (closeTimer) {
                    clearTimeout(closeTimer);
                    closeTimer = null;
                }
            };
            const scheduleClose = (delay = 120) => {
                clearCloseTimer();
                closeTimer = setTimeout(hidePortal, delay);
            };

            function showPortalFor(detailsEl) {
                // Obtén label y lista
                const label = detailsEl.getAttribute('data-label') || $.trim($(detailsEl).find(
                    '> summary span').last().text());
                const ul = detailsEl.querySelector(':scope > ul');
                if (!ul) return;

                // Copiamos el UL para no mover nodos originales
                const cloned = ul.cloneNode(true);
                // Limpieza rápida de clases utilitarias si molestan
                cloned.className = '';
                cloned.style.margin = cloned.style.padding = '';

                // Posición del botón/ítem
                const rect = detailsEl.getBoundingClientRect();
                const left = Math.round(rect.right + 8);
                const top = Math.round(rect.top);

                // Montaje
                titleEl.textContent = label || '';
                listEl.innerHTML = '';
                listEl.appendChild(cloned);

                portal.style.left = left + 'px';
                portal.style.top = top + 'px';
                portal.classList.add('show');
            }

            function hidePortal() {
                portal.classList.remove('show');
            }

            // Abrir al pasar por el grupo (sólo colapsado)
            $(document).on('mouseenter', '#sidebar-left > nav #sidebar-routes > li > details', function() {
                if (!isCollapsed()) return;
                clearCloseTimer();
                showPortalFor(this);
            });

            // Cerrar al salir del ítem (con pequeña gracia para cruzar al portal)
            $(document).on('mouseleave', '#sidebar-left > nav #sidebar-routes > li > details', function() {
                if (!isCollapsed()) return;
                scheduleClose(160);
            });

            // Mantener abierto si el puntero está dentro del portal
            portal.addEventListener('mouseenter', clearCloseTimer);
            portal.addEventListener('mouseleave', () => scheduleClose(80));

            // Al hacer click en la hamburguesa, limpiar portal
            $(document).on('click', '.sidebar-toggle', () => {
                hidePortal();
            });

            // Cierre por scroll de la página (evita panel “flotante” desfasado)
            window.addEventListener('scroll', () => {
                if (portal.classList.contains('show')) hidePortal();
            }, {
                passive: true
            });
        })();


        


    });
</script>
