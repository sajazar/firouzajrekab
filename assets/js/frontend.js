(function($){
    'use strict';
    function close($root){$root.find('.fjr-modal').prop('hidden',true);$('body').removeClass('fjr-modal-open');}
    $(document).on('click','.fjr-open-selector',function(){
        var $root=$(this).closest('.fjr-selector');$root.find('.fjr-modal').prop('hidden',false);$('body').addClass('fjr-modal-open');
    });
    $(document).on('click','.fjr-close,.fjr-modal-backdrop',function(){close($(this).closest('.fjr-selector'));});
    $(document).on('keydown',function(e){if(e.key==='Escape'){$('.fjr-selector').each(function(){close($(this));});}});
    $(document).on('click','.fjr-choose',function(){
        var $card=$(this).closest('.fjr-card'),$root=$card.closest('.fjr-selector');
        $root.find('.fjr-selected-id').val($card.data('id'));
        var preview=$card.data('preview');
        var html='<strong>'+ $('<div>').text($card.data('name')).html()+'</strong> · '+ $('<div>').text($card.data('code')).html();
        if(preview){html+='<br><img src="'+String(preview).replace(/"/g,'&quot;')+'" alt="" style="max-width:120px;height:auto">';}
        $root.find('.fjr-selected-summary').html(html);
        $root.find('.fjr-card').removeClass('is-selected');$card.addClass('is-selected');
        close($root);
    });
    $('form.cart').on('submit',function(e){
        var $selector=$(this).find('.fjr-selector');
        if($selector.length && !$selector.find('.fjr-selected-id').val()){
            e.preventDefault();window.alert((window.FJR_DATA&&FJR_DATA.choose)||'لطفاً یک رکاب انتخاب کنید.');
        }
    });
})(jQuery);