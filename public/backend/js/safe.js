/*
 * SAFE layout helpers, loaded on every page after the AdminLTE scripts.
 * On phones and tablets, marks scrolling boxes whose content is wider than the box with
 * .safe-hscroll, so safe.css can show a "Swipe sideways to see more" note above them.
 */
(function ($) {
    'use strict';

    var SELECTOR = '.content .box-body, .content .table-responsive, .modal-body, .modal-body .table-responsive';

    function mark() {
        var narrow = window.innerWidth < 992;
        var boxes = document.querySelectorAll(SELECTOR);
        for (var i = 0; i < boxes.length; i++) {
            var el = boxes[i], ox = window.getComputedStyle(el).overflowX;
            var wide = narrow && (ox === 'auto' || ox === 'scroll') && el.scrollWidth > el.clientWidth + 20;
            // Only the innermost scrolling box gets the note.
            if (wide && el.querySelector('.safe-hscroll')) wide = false;
            el.classList.toggle('safe-hscroll', wide);
        }
    }

    var timer;
    function later() { clearTimeout(timer); timer = setTimeout(mark, 100); }

    window.addEventListener('load', later);
    window.addEventListener('resize', later);
    if ($) {
        // DataTables redraws (paging, search), pop-ups filled by AJAX.
        $(document).on('draw.dt init.dt shown.bs.modal', later);
        $(document).ajaxComplete(later);
    }
})(window.jQuery);
