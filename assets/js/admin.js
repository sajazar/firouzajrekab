(function($){
    'use strict';
    $(document).on('click','.fjr-media-select',function(e){
        e.preventDefault();
        var button=$(this), target=$('#'+button.data('target')), frame;
        frame=wp.media({title:'انتخاب تصویر رکاب',button:{text:'استفاده از تصویر'},multiple:false,library:{type:'image'}});
        frame.on('select',function(){
            var attachment=frame.state().get('selection').first().toJSON();
            target.val(attachment.id).trigger('change');
            var preview=button.siblings('.fjr-image-preview');
            preview.html('<img src="'+(attachment.sizes&&attachment.sizes.medium?attachment.sizes.medium.url:attachment.url)+'" alt="" style="max-width:180px;height:auto;display:block;margin-top:8px">');
        });
        frame.open();
    });
})(jQuery);