/*
 * SAFE layout helpers, loaded on every page after the AdminLTE scripts.
 * - On phones and tablets, marks scrolling boxes whose content is wider than the box with
 *   .safe-hscroll, so safe.css can show a "Swipe sideways to see more" note above them.
 * - The header's Profile button (.js-view-profile) opens the member profile in a pop-up.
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

        // Profile pop-up. It is built on each click and removed when closed, so it never
        // clashes with a page's own pop-up (those scripts fill every '.modal' on the page).
        $(document).on('click', '.js-view-profile', function (e) {
            e.preventDefault();
            var url = $(this).data('href');
            var $modal = $(
                '<div class="modal fade" tabindex="-1" role="dialog" aria-label="Profile">' +
                '<div class="modal-dialog modal-lg" role="document"><div class="modal-content">' +
                '<div class="modal-header">' +
                '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>' +
                '<h4 class="modal-title">Profile</h4></div>' +
                '<div class="modal-body"><p class="text-muted"><i class="fa fa-refresh fa-spin"></i> Loading&hellip;</p></div>' +
                '</div></div></div>'
            );
            $modal.on('hidden.bs.modal', function () { $modal.remove(); });
            $('body').append($modal);
            $modal.modal('show');

            $.getJSON(url).done(function (response) {
                if (response && response.result === 'success') {
                    $modal.find('.modal-title').text(response.header || 'Profile');
                    $modal.find('.modal-body').html(response.content);
                } else {
                    $modal.find('.modal-title').text('Profile');
                    $modal.find('.modal-body').html($('<p class="text-danger"></p>').text((response && response.header) || 'Profile not found.'));
                }
            }).fail(function () {
                $modal.find('.modal-body').html('<p class="text-danger">Could not load the profile. Please try again.</p>');
            });
        });
    }
})(window.jQuery);
