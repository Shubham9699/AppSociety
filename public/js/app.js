/* SocityApp — modals, stepped popups and small helpers (jQuery). */
$(function () {
    'use strict';

    var $body = $('body');
    var lastTrigger = null;

    /* ---------- Stepped (tabbed) popups ---------- */
    function showStep($modal, index) {
        var $steps = $modal.find('[data-step]');
        if (!$steps.length) { return; }

        index = Math.max(0, Math.min(index, $steps.length - 1));
        $steps.removeClass('active').eq(index).addClass('active');
        $modal.find('[data-step-tab]').removeClass('active').attr('aria-selected', 'false')
            .eq(index).addClass('active').attr('aria-selected', 'true');
        $modal.data('step', index);

        var last = index === $steps.length - 1;
        $modal.find('[data-step-back]').toggle(index > 0);
        $modal.find('[data-step-next]').toggle(!last);
        $modal.find('[data-step-submit]').toggle(last);
    }

    /* Required fields are checked before the user may move forward. */
    function stepIsValid($modal, index) {
        var ok = true;
        $modal.find('[data-step]').eq(index).find('input, select, textarea').each(function () {
            if (!this.checkValidity()) {
                this.reportValidity();
                ok = false;
                return false;
            }
        });
        return ok;
    }

    function goToStep($modal, target) {
        var current = $modal.data('step') || 0;
        for (var i = current; i < target; i++) {
            if (!stepIsValid($modal, i)) { showStep($modal, i); return; }
        }
        showStep($modal, target);
    }

    /* ---------- Modals ---------- */
    function openModal(id, trigger) {
        var $modal = $('#' + id);
        if (!$modal.length) { return; }

        // Optional per-row data: {"action": "/bills/5/review", "label": "SB-001…"}
        var set = trigger ? $(trigger).data('set') : null;
        if (set) {
            if (set.action) { $modal.find('form').attr('action', set.action); }
            $.each(set, function (key, value) {
                $modal.find('[data-bind="' + key + '"]').text(value);
                $modal.find('[data-bind-val="' + key + '"]').val(value);
            });
        }

        // After a validation error, land on the step that contains the first error.
        var $error = $modal.find('.field-error').first();
        var errorStep = $error.length ? $modal.find('[data-step]').index($error.closest('[data-step]')) : 0;
        showStep($modal, Math.max(errorStep, 0));

        lastTrigger = trigger || null;
        $modal.addClass('open').attr('aria-hidden', 'false');
        $body.addClass('modal-open');

        var $focus = $error.length
            ? $error.closest('.field').find('input, select, textarea').first()
            : $modal.find('.step.active, .modal-body').find('input:not([type=hidden]), select, textarea').first();
        ($focus.length ? $focus : $modal.find('.modal-close')).trigger('focus');
    }

    function closeModal($modal) {
        $modal.removeClass('open').attr('aria-hidden', 'true');
        if (!$('.modal.open').length) { $body.removeClass('modal-open'); }
        if (lastTrigger) { $(lastTrigger).trigger('focus'); lastTrigger = null; }
    }

    $(document).on('click', '[data-modal-open]', function (e) {
        e.preventDefault();
        openModal($(this).data('modal-open'), this);
    });
    $(document).on('click', '[data-modal-close]', function () { closeModal($(this).closest('.modal')); });
    $(document).on('mousedown', '.modal', function (e) { if (e.target === this) { closeModal($(this)); } });
    $(document).on('keydown', function (e) { if (e.key === 'Escape') { $('.modal.open').last().each(function () { closeModal($(this)); }); } });

    $(document).on('click', '[data-step-next]', function () {
        var $modal = $(this).closest('.modal');
        goToStep($modal, ($modal.data('step') || 0) + 1);
    });
    $(document).on('click', '[data-step-back]', function () {
        var $modal = $(this).closest('.modal');
        showStep($modal, ($modal.data('step') || 0) - 1);
    });
    $(document).on('click', '[data-step-tab]', function () {
        var $modal = $(this).closest('.modal');
        var target = $modal.find('[data-step-tab]').index(this);
        if (target <= ($modal.data('step') || 0)) { showStep($modal, target); } else { goToStep($modal, target); }
    });
    // Pressing Enter on an early step moves forward instead of submitting a half-filled form.
    $(document).on('submit', '.modal form', function (e) {
        var $modal = $(this).closest('.modal');
        var $steps = $modal.find('[data-step]');
        if ($steps.length && ($modal.data('step') || 0) < $steps.length - 1) {
            e.preventDefault();
            goToStep($modal, ($modal.data('step') || 0) + 1);
        } else if ($steps.length && !stepIsValid($modal, $steps.length - 1)) {
            e.preventDefault();
        }
    });

    // Reopen the popup that failed validation, with the submitted values still in place.
    var reopen = $body.data('open-modal');
    if (reopen) { openModal(reopen, null); }

    /* ---------- Small helpers ---------- */
    $(document).on('submit', 'form[data-confirm]', function (e) {
        if (!window.confirm($(this).data('confirm'))) { e.preventDefault(); }
    });
    $(document).on('change', '[data-autosubmit]', function () { $(this).closest('form').trigger('submit'); });
    $('.menu-toggle').on('click', function () {
        var open = $('.sidebar').toggleClass('open').hasClass('open');
        $(this).attr('aria-expanded', open ? 'true' : 'false');
    });
    // Stop accidental double submissions.
    $(document).on('submit', 'form', function (e) {
        if (e.isDefaultPrevented()) { return; }
        // Deferred so the clicked button's own name/value is still sent with the form.
        var $form = $(this);
        setTimeout(function () { $form.find('button[type=submit]').prop('disabled', true); }, 0);
    });
});
