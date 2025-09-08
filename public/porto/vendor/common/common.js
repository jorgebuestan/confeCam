// Tooltip

var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
var tooltipList = tooltipTriggerList.length && tooltipTriggerList.map(function (tooltipTriggerEl) {
  return new bootstrap.Tooltip(tooltipTriggerEl)
})

// Popover
var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
var popoverList = popoverTriggerList.length && popoverTriggerList.map(function (popoverTriggerEl) {
  return new bootstrap.Popover(popoverTriggerEl)
})

// Tabs
var tabsTriggerList = [].slice.call(document.querySelectorAll('a[data-bs-toggle="tab"], button[data-bs-toggle="tab"]'))
tabsTriggerList.length && tabsTriggerList.map(function (tabEl) {
	tabEl.addEventListener('shown.bs.tab' , function (e) {
		$(this).parents('.nav-tabs').find('.active').removeClass('active');
		$(this).parents('.nav-pills').find('.active').removeClass('active');
		$(this).addClass('active').parent().addClass('active');
	})
  })

// Bootstrap Datepicker
// Si está cargado Bootstrap Datepicker (eternicode) trae .noConflict()
// Si no existe .noConflict, probablemente es jQuery UI, así que no hagas nada.
if ($.fn && $.fn.datepicker) {
  if (typeof $.fn.datepicker.noConflict === 'function') {
    // Bootstrap Datepicker presente: liberamos el nombre y lo re-aliasamos
    $.fn.bootstrapDP = $.fn.datepicker.noConflict();
    // A partir de aquí usas $('.mi-fecha').bootstrapDP({...})
  } else {
    // jQuery UI datepicker (no tiene noConflict)
    // Mantén $('.mi-fecha').datepicker({...}) o elimina por completo este bloque si no hay conflicto
  }
}

// Simple Sticky Header
if( $('html.simple-sticky-header-enabled').get(0) ) {
	var $window = $(window),
		distance = ( typeof $('html').data('sticky-header-distance') != 'undefined' ? $('html').data('sticky-header-distance') : 100 );

	$window.on('scroll', function(){
		if( $window.scrollTop() > distance ) {
			$('html').addClass('simple-sticky-header-active');
		} else {
			$('html').removeClass('simple-sticky-header-active');
		}
	});
}