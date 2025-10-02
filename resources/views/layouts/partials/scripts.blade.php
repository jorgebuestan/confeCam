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
{{-- <script src="{{ URL::asset('porto/js/theme.js') }}"></script> --}}
{{-- <script src="{{ URL::asset('porto/js/custom.js') }}"></script> --}}
{{-- <script src="{{ URL::asset('porto/js/theme.init.js') }}"></script> --}}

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

        /* ==========================================================
           CONFECAM – TOGGLES (DESKTOP/MÓVIL) + FLYOUT EN COLAPSADO
           ========================================================== */
        $(function() {
            const $html = $('html');
            const DESK = 'sidebar-left-collapsed';
            const MOB = 'sidebar-left-opened';
            const mql = window.matchMedia('(max-width:900px)');
            const isMobile = () => mql.matches;

            function sync() {
                if (isMobile()) {
                    $html.removeClass(DESK);
                } else {
                    $html.removeClass(MOB);
                }
            }
            if (mql.addEventListener) mql.addEventListener('change', sync);
            else mql.addListener(sync);
            sync();

            $('#mobile-menu-open')
                .on('click.confmini', function(e) {
                    e.preventDefault();
                    if (isMobile()) $html.toggleClass(MOB);
                    else $html.toggleClass(DESK);
                });

            $(document)
                .on('click.confmini', '#sidebar-left .sidebar-toggle', function(e) {
                    e.preventDefault();
                    if (isMobile()) $html.toggleClass(MOB);
                    else $html.toggleClass(DESK);
                });

            $('#sidebar-left').on('click.confmini', 'a', function() {
                if (isMobile()) $html.removeClass(MOB);
            });
        });


        // BLOQUEO + FLYOUT (no toca los botones de toggle)
        (function($) {
            const $html = $('html');
            const mql = window.matchMedia('(max-width:900px)');
            const isDesktopCollapsed = () => $html.hasClass('sidebar-left-collapsed') && !mql.matches;

            /* 1) BLOQUEO de apertura de <details> en colapsado */
            // Click en summary: impedir apertura
            $(document).on('click.confBlock', '#sidebar-left details > summary', function(e) {
                if (isDesktopCollapsed()) {
                    e.preventDefault();
                    $(this).parent('details[open]').removeAttr('open');
                    return false;
                }
            });
            // Evento nativo toggle (teclado, etc.)
            $(document).on('toggle.confBlock', '#sidebar-left details', function() {
                if (isDesktopCollapsed()) this.removeAttribute('open');
            });

            /* 2) FLYOUT en modo colapsado (desktop) */
            // Rellena data-label una vez
            $('#sidebar-left > nav #sidebar-routes > li > details').each(function() {
                if (!this.getAttribute('data-label')) {
                    const txt = $.trim($(this).find('> summary span').last().text());
                    if (txt) this.setAttribute('data-label', txt);
                }
            });

            // Portal único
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

            let t = null;
            const clear = () => {
                if (t) {
                    clearTimeout(t);
                    t = null;
                }
            };

            function hide() {
                portal.classList.remove('show');
            }

            function show(detailsEl) {
                if (!isDesktopCollapsed()) return;
                const ul = detailsEl.querySelector(':scope > ul');
                if (!ul) return;
                const label = detailsEl.getAttribute('data-label') ||
                    $.trim($(detailsEl).find('> summary span').last().text());
                const clone = ul.cloneNode(true);
                clone.className = '';
                clone.style.margin = clone.style.padding = '';

                const r = detailsEl.getBoundingClientRect();
                titleEl.textContent = label || '';
                listEl.innerHTML = '';
                listEl.appendChild(clone);
                portal.style.left = (r.right + 8) + 'px';
                portal.style.top = r.top + 'px';
                portal.classList.add('show');
            }

            // Hover en los grupos: abre/cierra flyout
            $(document)
                .on('mouseenter.confFly', '#sidebar-left > nav #sidebar-routes > li > details', function() {
                    if (!isDesktopCollapsed()) return;
                    clear();
                    show(this);
                })
                .on('mouseleave.confFly', '#sidebar-left > nav #sidebar-routes > li > details', function() {
                    if (!isDesktopCollapsed()) return;
                    clear();
                    t = setTimeout(hide, 120);
                });

            portal.addEventListener('mouseenter', clear);
            portal.addEventListener('mouseleave', () => {
                t = setTimeout(hide, 80);
            });
            window.addEventListener('scroll', () => {
                if (portal.classList.contains('show')) hide();
            }, {
                passive: true
            });
        })(jQuery);
    });
</script>
