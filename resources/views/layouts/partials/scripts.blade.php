<!-- Vendor -->
<script src="{{ URL::asset('porto/vendor/jquery/jquery.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jquery-browser-mobile/jquery.browser.mobile.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/popper/umd/popper.min.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/bootstrap-datepicker/locales/bootstrap-datepicker.es.min.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/common/common.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/nanoscroller/nanoscroller.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/magnific-popup/jquery.magnific-popup.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jquery-placeholder/jquery.placeholder.js') }}"></script>

<!-- Specific Page Vendor -->
<script src="{{ URL::asset('porto/vendor/jquery-ui/jquery-ui.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqueryui-touch-punch/jquery.ui.touch-punch.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jquery-appear/jquery.appear.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/bootstrapv5-multiselect/js/bootstrap-multiselect.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jquery.easy-pie-chart/jquery.easypiechart.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/flot/jquery.flot.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/flot.tooltip/jquery.flot.tooltip.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/flot/jquery.flot.pie.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/flot/jquery.flot.categories.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/flot/jquery.flot.resize.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jquery-sparkline/jquery.sparkline.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/raphael/raphael.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/morris/morris.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/gauge/gauge.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/snap.svg/snap.svg.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/liquid-meter/liquid.meter.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/jquery.vmap.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/data/jquery.vmap.sampledata.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/jquery.vmap.world.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.africa.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.asia.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.australia.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.europe.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.north-america.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/jqvmap/maps/continents/jquery.vmap.south-america.js') }}"></script>


<!-- Specific Page Vendor -->
<script src="{{ URL::asset('porto/vendor/select2/js/select2.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/pnotify/pnotify.custom.js') }}"></script>

<!-- Specific Page Vendor -->
<script src="{{ URL::asset('porto/vendor/jquery-validation/jquery.validate.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/bootstrapv5-wizard/jquery.bootstrap.wizard.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/pnotify/pnotify.custom.js') }}"></script>

<!-- Specific Page Vendor -->
<script src="{{ URL::asset('porto/vendor/select2/js/select2.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/datatables/media/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/datatables/media/js/dataTables.bootstrap5.min.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/Buttons-1.4.2/js/dataTables.buttons.min.js') }}">
</script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/Buttons-1.4.2/js/buttons.bootstrap4.min.js') }}">
</script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/Buttons-1.4.2/js/buttons.html5.min.js') }}">
</script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/Buttons-1.4.2/js/buttons.print.min.js') }}">
</script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/JSZip-2.5.0/jszip.min.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/pdfmake-0.1.32/pdfmake.min.js') }}"></script>
<script src="{{ URL::asset('porto/vendor/datatables/extras/TableTools/pdfmake-0.1.32/vfs_fonts.js') }}"></script>

<!-- Theme Base, Components and Settings -->
<script src="{{ URL::asset('porto/js/theme.js') }}"></script>

<!-- Theme Custom -->
<script src="{{ URL::asset('porto/js/custom.js') }}"></script>

<!-- Theme Initialization Files -->
<script src="{{ URL::asset('porto/js/theme.init.js') }}"></script>

<!-- Examples -->
<script src="{{ URL::asset('porto/js/examples/examples.dashboard.js') }}"></script>

<!-- Examples -->
<script src="{{ URL::asset('porto/js/examples/examples.modals.js') }}"></script>

<!-- Examples -->
<script src="{{ URL::asset('porto/js/examples/examples.wizard.js') }}"></script>


<script src="{{ URL::asset('porto/js/examples/examples.datatables.default.js') }}"></script>
<script src="{{ URL::asset('porto/js/examples/examples.datatables.row.with.details.js') }}"></script>
<script src="{{ URL::asset('porto/js/examples/examples.datatables.tabletools.js') }}"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        // Constants for breakpoints and widths
        const MOBILE_BREAKPOINT = 768;
        const SIDEBAR_FULL_WIDTH = 'w-64';
        const SIDEBAR_COLLAPSED_WIDTH = 'w-[59px]';

        // Cache DOM elements
        const sidebar = document.getElementById("sidebar-left");
        const content = document.getElementById("content-body");
        const sidebarRoutes = document.getElementById("sidebar-routes");
        const sidebarTitle = document.getElementById("sidebar-title");
        const overlay = document.createElement('div');
        overlay.classList.add('fixed', 'inset-0', 'bg-black', 'bg-opacity-50', 'z-[999]');
        overlay.style.display = 'none';
        document.body.appendChild(overlay);

        function isMobile() {
            return $(window).width() < MOBILE_BREAKPOINT;
        }

        function updateSidebarState() {
            if (isMobile()) {
                handleMobileState();
            } else {
                handleDesktopState();
            }
        }

        function handleMobileState() {
            sidebar.classList.add(SIDEBAR_FULL_WIDTH);
            sidebar.classList.add("hidden");
            overlay.style.display = 'none';
            content.classList.remove("md:!ml-64", "md:!ml-[59px]");

            // Ensure proper stacking and positioning for mobile
            sidebar.classList.add("fixed", "z-[1000]");
        }

        function handleDesktopState() {
            sidebar.classList.remove("hidden");
            overlay.style.display = 'none';

            // Restore desktop layout
            const isCollapsed = !sidebar.classList.contains(SIDEBAR_FULL_WIDTH);
            content.classList.toggle("md:!ml-64", !isCollapsed);
            content.classList.toggle("md:!ml-[59px]", isCollapsed);
            sidebarRoutes.classList.toggle("hidden", isCollapsed);
            sidebarTitle.classList.toggle("hidden", isCollapsed);
        }
    });
</script>

<script>
    $(document).ready(function() {
        // Constants for breakpoints and widths
        const MOBILE_BREAKPOINT = 768;
        const SIDEBAR_FULL_WIDTH = 'w-64';
        const SIDEBAR_COLLAPSED_WIDTH = 'w-[59px]';

        // Cache DOM elements
        const $sidebar = $("#sidebar-left");
        const $content = $("#content-body");
        const $sidebarRoutes = $("#sidebar-left #sidebar-routes");
        const $sidebarTitle = $("#sidebar-title");
        const $overlay = $('<div>')
            .addClass("fixed inset-0 bg-black bg-opacity-50 z-[999]")
            .hide()
            .appendTo('body');

        // Debounce function to limit rapid firing of resize events
        function debounce(func, wait) {
            let timeout;
            return function() {
                const context = this;
                const args = arguments;
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(context, args), wait);
            };
        }

        function isMobile() {
            return $(window).width() < MOBILE_BREAKPOINT;
        }

        function updateSidebarState() {
            if (isMobile()) {
                handleMobileState();
            } else {
                handleDesktopState();
            }
        }

        function handleMobileState() {
            $sidebar.addClass(SIDEBAR_FULL_WIDTH);
            $sidebar.addClass("hidden");
            $overlay.hide();
            $content.removeClass(`md:!ml-64 md:!ml-[59px]`);

            // Ensure proper stacking and positioning for mobile
            $sidebar.addClass("fixed z-[1000]");
        }

        function handleDesktopState() {
            $sidebar.removeClass("hidden");
            $overlay.hide();

            // Restore desktop layout
            const isCollapsed = !$sidebar.hasClass(SIDEBAR_FULL_WIDTH);
            $content.toggleClass("md:!ml-64", !isCollapsed)
                .toggleClass("md:!ml-[59px]", isCollapsed);
            $sidebarRoutes.toggleClass("hidden", isCollapsed);
            $sidebarTitle.toggleClass("hidden", isCollapsed);
        }

        // Event Handlers
        const debouncedUpdateSidebar = debounce(updateSidebarState, 250);
        $(window).on("resize", debouncedUpdateSidebar);

        $("#mobile-menu-open").on("click", function() {
            if (isMobile()) {
                $sidebar.toggleClass("hidden");
                $overlay.toggle(!$sidebar.hasClass("hidden"));
                $sidebarRoutes.removeClass("hidden");
                $sidebarTitle.removeClass("hidden");
            }
        });

        $overlay.on("click", function() {
            $sidebar.addClass("hidden");
            $(this).hide();
        });

        $(".sidebar-toggle").on("click", function() {
            if (isMobile()) {
                $sidebar.toggleClass("hidden");
                $overlay.toggle(!$sidebar.hasClass("hidden"));
            } else {
                $sidebar.toggleClass(SIDEBAR_FULL_WIDTH);
                const isCollapsed = !$sidebar.hasClass(SIDEBAR_FULL_WIDTH);
                $content.toggleClass("md:!ml-64", !isCollapsed)
                    .toggleClass("md:!ml-[59px]", isCollapsed);
                $sidebarRoutes.toggleClass("hidden", isCollapsed);
                $sidebarTitle.toggleClass("hidden", isCollapsed);
            }
        });

        // User menu functionality
        $("#user-menu-button").on("click", function(e) {
            e.stopPropagation();
            $("#user-dropdown").toggleClass("hidden");
        });

        $(document).on("click", function(e) {
            if (!$(e.target).closest("#user-dropdown").length) {
                $("#user-dropdown").addClass("hidden");
            }
        });

        // Initialize sidebar state on page load
        updateSidebarState();
    });
</script>
