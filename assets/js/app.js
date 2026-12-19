// Front-end enhancements (jQuery). The application also works without JavaScript.
$(function () {

    // mobile menu
    $('.nav-toggle').on('click', function () {
        const open = $(this).attr('aria-expanded') === 'true';
        $(this).attr('aria-expanded', String(!open));
        $('#main-nav').toggleClass('is-open', !open);
    });

    // send the form as soon as a select / checkbox changes (status update, filters)
    $('.js-autosubmit').on('change', function () {
        $(this).closest('form').addClass('is-loading');
        this.form.submit();
    });

    // ask before deleting
    $('form[data-confirm]').on('submit', function (event) {
        if (!window.confirm($(this).data('confirm'))) {
            event.preventDefault();
        }
    });

    // close a message
    $('.flash-close').on('click', function () {
        $(this).closest('.flash').fadeOut(200);
    });
    setTimeout(function () { $('.flash-success').fadeOut(400); }, 5000);

    $('.js-print').on('click', function () { window.print(); });

    // task form: progress slider follows the business rules of the server
    const $progress = $('#progress');
    const $status   = $('#status');
    function updateProgress() {
        const status = $status.val();
        if (status === '1') {            // Pending
            $progress.val(0).prop('disabled', true);
        } else if (status === '3') {     // Completed
            $progress.val(100).prop('disabled', true);
        } else {                         // In Progress or Cancelled
            $progress.prop('disabled', false);
            if (Number($progress.val()) > 99) { $progress.val(95); }
        }
        $('#progress-output').text($progress.val() + '%');
    }
    if ($progress.length && $status.length) {
        $status.on('change', updateProgress);
        $progress.on('input', function () { $('#progress-output').text(this.value + '%'); });
        updateProgress();
    }
});
