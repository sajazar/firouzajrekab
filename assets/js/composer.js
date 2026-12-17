(function($){
'use strict';
$(function(){
 var canvas=document.getElementById('fjr-composer-canvas'); if(!canvas)return;
 var ctx=canvas.getContext('2d'), gem=null, ring=null, ringUrl='', gemUrl='', x=450,y=325,scale=25,rotation=0,drag=false,offsetX=0,offsetY=0;
 var $select=$('#fjr-composer-setting'),$status=$('#fjr-composer-status');
 function image(src,done){var im=new Image();im.crossOrigin='anonymous';im.onload=function(){done(im);};im.onerror=function(){$status.text('بارگذاری تصویر ناموفق بود.');};im.src=src;}
 function fit(im,maxW,maxH){var k=Math.min(maxW/im.width,maxH/im.height);return {w:im.width*k,h:im.height*k};}
 function draw(){
  ctx.clearRect(0,0,canvas.width,canvas.height);
  if(ring){var r=fit(ring,850,590);ctx.drawImage(ring,(900-r.w)/2,(650-r.h)/2,r.w,r.h);}
  if(gem){var base=fit(gem,canvas.width*.32,canvas.height*.32),w=base.w*scale/25,h=base.h*scale/25;ctx.save();ctx.translate(x,y);ctx.rotate(rotation*Math.PI/180);ctx.drawImage(gem,-w/2,-h/2,w,h);ctx.restore();}
  if(!ring){ctx.fillStyle='#777';ctx.font='22px sans-serif';ctx.textAlign='center';ctx.fillText('برای شروع، رکاب را انتخاب کنید',450,325);}
 }
 function loadRing(){
  var opt=$select.find(':selected');ringUrl=opt.data('top')||'';
  if(!ringUrl){ring=null;draw();$status.text('برای این رکاب تصویر نمای بالا ثبت نشده است.');return;}
  image(ringUrl,function(im){ring=im;x=450;y=325;draw();$status.text('');});
 }
 function loadGem(src){gemUrl=src;image(src,function(im){gem=im;x=450;y=325;draw();$status.text('نگین آماده است؛ آن را با ماوس یا لمس جابه‌جا کنید.');});}
 $('#fjr-gem-upload').on('click',function(e){e.preventDefault();var frame=wp.media({title:'انتخاب تصویر PNG نگین',button:{text:'استفاده از نگین'},multiple:false,library:{type:'image'}});frame.on('select',function(){var a=frame.state().get('selection').first().toJSON();if(a.mime!=='image/png'){$status.text('لطفاً تصویر نگین را با فرمت PNG انتخاب کنید تا پس‌زمینه شفاف حفظ شود.');return;}loadGem(a.url);});frame.open();});
 function updateSavedPreview(){var url=$select.find(':selected').attr('data-saved')||'';$('#fjr-saved-preview').empty();if(url){$('<img>',{src:url,alt:'پیش‌نمایش ذخیره‌شده'}).css({maxWidth:'180px',height:'auto'}).appendTo('#fjr-saved-preview');}}
 $select.on('change',function(){loadRing();updateSavedPreview();});$('#fjr-gem-scale').on('input',function(){scale=Number(this.value);$('#fjr-scale-value').text(scale+'%');draw();});
 $('#fjr-gem-rotate').on('input',function(){rotation=Number(this.value);$('#fjr-rotate-value').text(rotation+'°');draw();});
 $('#fjr-center-gem').on('click',function(){x=450;y=325;draw();});
 $('#fjr-reset-gem').on('click',function(){scale=25;rotation=0;x=450;y=325;$('#fjr-gem-scale').val(25);$('#fjr-gem-rotate').val(0);$('#fjr-scale-value').text('25%');$('#fjr-rotate-value').text('0°');draw();});
 function point(e){var r=canvas.getBoundingClientRect();return {x:(e.clientX-r.left)*canvas.width/r.width,y:(e.clientY-r.top)*canvas.height/r.height};}
 canvas.addEventListener('pointerdown',function(e){if(!gem)return;var p=point(e);drag=true;offsetX=p.x-x;offsetY=p.y-y;canvas.setPointerCapture(e.pointerId);});
 canvas.addEventListener('pointermove',function(e){if(!drag)return;var p=point(e);x=p.x-offsetX;y=p.y-offsetY;draw();});
 canvas.addEventListener('pointerup',function(){drag=false;});canvas.addEventListener('pointercancel',function(){drag=false;});
 $('#fjr-save-composite').on('click',function(){
  if(!ring||!gem){$status.text(FJRComposer.chooseGem);return;}
  var button=$(this);button.prop('disabled',true);$status.text('در حال ساخت و ذخیره تصویر PNG…');
  $.post(FJRComposer.ajaxUrl,{action:'fjr_save_composite',nonce:FJRComposer.nonce,product_id:FJRComposer.productId,setting_id:$select.val(),image:canvas.toDataURL('image/png')})
   .done(function(res){if(res&&res.success){$status.text(FJRComposer.saved);$('#fjr-saved-preview').html('<img src="'+res.thumb+'" alt="" style="max-width:180px;height:auto">');$select.find(':selected').attr('data-saved',res.url);updateSavedPreview(); }else{$status.text(res&&res.data&&res.data.message?res.data.message:FJRComposer.error);}})
   .fail(function(xhr){var m=xhr.responseJSON&&xhr.responseJSON.data&&xhr.responseJSON.data.message;$status.text(m||FJRComposer.error);})
   .always(function(){button.prop('disabled',false);});
 });
 loadRing();updateSavedPreview();
});
})(jQuery);