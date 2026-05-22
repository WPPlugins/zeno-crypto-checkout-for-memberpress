(function ($) {
    'use strict';

    $('[id^="znccmp-advanced-toggle-"]').on('click', function () {
        var id = this.id.replace('znccmp-advanced-toggle-', '');
        var $body = $('#znccmp-advanced-body-' + id);
        $(this).toggleClass('open');
        $body.slideToggle(200);
    });

    $('.znccmp-logo-picker').each(function () {
        var $picker = $(this);
        var $hidden = $('#' + $picker.data('target'));
        var gatewayId = $picker.data('target').replace('znccmp-logo-mode-', '');
        var $customWrap = $('#znccmp-custom-logo-wrap-' + gatewayId);
        var $customInput = $('#znccmp-custom-logo-' + gatewayId);
        var $preview = $('#znccmp-custom-preview-' + gatewayId);

        $picker.find('.znccmp-logo-card').on('click', function () {
            var val = $(this).data('value');
            $hidden.val(val);
            $picker.find('.znccmp-logo-card').removeClass('selected');
            $(this).addClass('selected');

            if (val === 'custom') {
                $customWrap.show();
            } else {
                $customWrap.hide();
            }
        });

        $customInput.on('input', function () {
            var url = $.trim($(this).val());
            if (url) {
                $preview.html('<img src="' + $('<span>').text(url).html() + '" style="max-height:40px;" />');
            } else {
                $preview.html('');
            }
        });
    });
})(jQuery);
