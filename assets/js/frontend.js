(function($){
    'use strict';

    function closeModal($root, restoreFocus) {
        var $modal = $root.find('.fjr-modal');
        if (!$modal.length || $modal.prop('hidden')) return;
        $modal.prop('hidden', true);
        $('body').removeClass('fjr-modal-open');
        if (restoreFocus && $root.data('fjr-opener')) {
            $root.data('fjr-opener').trigger('focus');
        }
    }

    function filterCards($root) {
        var term = $.trim($root.find('.fjr-setting-search').val() || '').toLocaleLowerCase();
        var category = String($root.find('.fjr-setting-category').val() || '');
        var visible = 0;
        $root.find('.fjr-card').each(function() {
            var $card = $(this);
            var text = ($card.data('name') + ' ' + $card.data('code')).toLocaleLowerCase();
            var categories = String($card.data('category') || '').split(',');
            var matches = (!term || text.indexOf(term) !== -1) &&
                (!category || categories.indexOf(category) !== -1);
            $card.prop('hidden', !matches);
            if (matches) visible++;
        });
        $root.find('.fjr-result-count').text(visible + ' رکاب');
        $root.find('.fjr-empty-results').prop('hidden', visible !== 0);
    }

    $(document).on('click', '.fjr-open-selector', function() {
        var $button = $(this);
        var $root = $button.closest('.fjr-selector');
        $root.data('fjr-opener', $button);
        $root.find('.fjr-modal').prop('hidden', false);
        $('body').addClass('fjr-modal-open');
        filterCards($root);
        $root.find('.fjr-close').trigger('focus');
    });

    $(document).on('click', '.fjr-close, .fjr-modal-backdrop', function() {
        closeModal($(this).closest('.fjr-selector'), true);
    });

    $(document).on('input change', '.fjr-setting-search, .fjr-setting-category', function() {
        filterCards($(this).closest('.fjr-selector'));
    });

    $(document).on('keydown', '.fjr-modal-panel', function(e) {
        if (e.key !== 'Tab') return;
        var $focusable = $(this).find('button:visible:not(:disabled), input:visible:not(:disabled), select:visible:not(:disabled), [href]:visible');
        if (!$focusable.length) return;
        var first = $focusable[0], last = $focusable[$focusable.length - 1];
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault(); last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault(); first.focus();
        }
    });

    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            $('.fjr-selector .fjr-modal:not([hidden])').each(function() {
                closeModal($(this).closest('.fjr-selector'), true);
            });
        }
    });

    $(document).on('click', '.fjr-choose', function() {
        var $card = $(this).closest('.fjr-card');
        var $root = $card.closest('.fjr-selector');
        var name = $('<div>').text($card.data('name')).html();
        var code = $('<div>').text($card.data('code')).html();
        var preview = String($card.data('preview') || '');
        var price = $card.find('.fjr-price').text();
        var html = '<div class="fjr-summary-copy"><strong>' + name + '</strong><span>' + code + '</span><span class="fjr-summary-price">' + $('<div>').text(price).html() + '</span></div>';
        if (preview) {
            html += '<img src="' + $('<div>').text(preview).html() + '" alt="پیش‌نمایش رکاب انتخاب‌شده">';
        }
        $root.find('.fjr-selected-id').val($card.data('id')).trigger('change');
        $root.find('.fjr-selected-summary').html(html);
        $root.find('.fjr-card').removeClass('is-selected');
        $card.addClass('is-selected');
        $root.find('.fjr-open-selector').text('تغییر رکاب انتخاب‌شده');
        closeModal($root, true);
    });

    $(function() {
        $('.fjr-selector').each(function() {
            var $root = $(this);
            $root.find('.fjr-empty-results').remove();
            $root.find('.fjr-cards').after('<p class="fjr-empty-results" hidden>رکابی با این مشخصات پیدا نشد.</p>');
            filterCards($root);
        });
    });

    $('form.cart').on('submit', function(e) {
        var $selector = $(this).find('.fjr-selector');
        if ($selector.length && !$selector.find('.fjr-selected-id').val()) {
            e.preventDefault();
            var message = (window.FJR_DATA && FJR_DATA.choose) || 'لطفاً یک رکاب انتخاب کنید.';
            window.alert(message);
            $selector.find('.fjr-open-selector').trigger('focus');
        }
    });
})(jQuery);