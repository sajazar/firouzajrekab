(function($){
'use strict';
$(function(){
 var canvas=document.getElementById('fjr-composer-canvas');if(!canvas)return;
 var ctx=canvas.getContext('2d'),gem=null,ring=null,x=450,y=325,scale=25,rotation=0,skew=0,squash=100,mode='',offsetX=0,offsetY=0,startScale=25,startSkew=0,startPoint=null;
 var $select=$('#fjr-composer-setting'),$status=$('#fjr-composer-status'),$preview=$('#fjr-saved-preview'),$save=$('#fjr-save-composite');
 function image(src,done){var im=new Image();im.onload=function(){done(im);};im.onerror=function(){$status.text('بارگذاری تصویر ناموفق بود.');};im.src=src;}
 function fit(im,mw,mh){var k=Math.min(mw/im.width,mh/im.height);return{w:im.width*k,h:im.height*k};}
 function gemBox(){if(!gem)return null;var b=fit(gem,canvas.width*.32,canvas.height*.32),w=b.w*scale/25,h=b.h*scale/25;return{w:w,h:h,left:x-w/2,top:y-h/2,right:x+w/2,bottom:y+h/2};}
 function draw(editor){
  ctx.clearRect(0,0,canvas.width,canvas.height);
  if(ring){var r=fit(ring,850,590);ctx.drawImage(ring,(900-r.w)/2,(650-r.h)/2,r.w,r.h);}
  if(gem){var b=gemBox();ctx.save();ctx.translate(x,y);ctx.rotate(rotation*Math.PI/180);ctx.scale(1,squash/100);ctx.transform(1,0,Math.tan(skew*Math.PI/180),1,0,0);ctx.drawImage(gem,-b.w/2,-b.h/2,b.w,b.h);ctx.restore();
   if(editor){ctx.save();ctx.translate(x,y);ctx.rotate(rotation*Math.PI/180);ctx.strokeStyle='#b17b3d';ctx.lineWidth=2;ctx.setLineDash([6,4]);ctx.strokeRect(-b.w/2,-b.h/2,b.w,b.h);ctx.setLineDash([]);var pts=[[-b.w/2,-b.h/2],[b.w/2,-b.h/2],[b.w/2,b.h/2],[-b.w/2,b.h/2]];pts.forEach(function(p){ctx.beginPath();ctx.arc(p[0],p[1],7,0,Math.PI*2);ctx.fillStyle='#fff';ctx.fill();ctx.stroke();});ctx.beginPath();ctx.moveTo(0,-b.h/2);ctx.lineTo(0,-b.h/2-34);ctx.stroke();ctx.beginPath();ctx.arc(0,-b.h/2-34,7,0,Math.PI*2);ctx.fillStyle='#fff';ctx.fill();ctx.stroke();ctx.beginPath();ctx.arc(b.w/2+26,0,7,0,Math.PI*2);ctx.fillStyle='#fff';ctx.fill();ctx.stroke();ctx.restore();}
  }
  if(!ring){ctx.fillStyle='#777';ctx.font='22px sans-serif';ctx.textAlign='center';ctx.fillText('برای شروع، رکاب را انتخاب کنید',450,325);}
 }
 function loadRing(){var o=$select.find(':selected'),u=o.data('top')||'';ring=null;if(!u){draw(true);$status.text('برای این رکاب تصویر نمای بالا ثبت نشده است.');return;}image(u,function(im){ring=im;x=450;y=325;draw(true);$status.text('');});}
 function loadGem(src){image(src,function(im){gem=im;x=450;y=325;scale=25;rotation=0;skew=0;squash=100;syncControls();draw(true);$status.text('نگین انتخاب شد؛ با دستگیره‌های اطراف آن اندازه، زاویه و کجی را تنظیم کنید.');});}
 function syncControls(){$('#fjr-gem-scale').val(scale);$('#fjr-scale-value').text(Math.round(scale)+'%');$('#fjr-gem-rotate').val(rotation);$('#fjr-rotate-value').text(Math.round(rotation)+'°');$('#fjr-gem-skew').val(skew);$('#fjr-skew-value').text(Math.round(skew)+'°');$('#fjr-gem-squash').val(squash);$('#fjr-squash-value').text(Math.round(squash)+'%');}
 $('#fjr-gem-upload').on('click',function(e){e.preventDefault();var f=wp.media({title:'انتخاب تصویر PNG نگین',button:{text:'استفاده از نگین'},multiple:false,library:{type:'image'}});f.on('select',function(){var a=f.state().get('selection').first().toJSON();if(a.mime!=='image/png'){$status.text('لطفاً تصویر PNG شفاف انتخاب کنید.');return;}loadGem(a.url);});f.open();});
 function updateSavedPreview(url){$preview.empty();if(url){$('<img>',{src:url+'?v='+Date.now(),alt:'پیش‌نمایش ذخیره‌شده'}).appendTo($preview);$preview.attr('aria-live','polite');}}
 $select.on('change',function(){loadRing();var u=$select.find(':selected').attr('data-saved')||'';updateSavedPreview(u);});
 $('#fjr-gem-scale').on('input',function(){scale=Number(this.value);syncControls();draw(true);});
 $('#fjr-gem-rotate').on('input',function(){rotation=Number(this.value);syncControls();draw(true);});
 $('#fjr-gem-skew').on('input',function(){skew=Number(this.value);syncControls();draw(true);});
 $('#fjr-gem-squash').on('input',function(){squash=Number(this.value);syncControls();draw(true);});
 $('#fjr-center-gem').on('click',function(){x=450;y=325;draw(true);});
 $('#fjr-reset-gem').on('click',function(){scale=25;rotation=0;skew=0;squash=100;x=450;y=325;syncControls();draw(true);});
 function point(e){var r=canvas.getBoundingClientRect();return{x:(e.clientX-r.left)*canvas.width/r.width,y:(e.clientY-r.top)*canvas.height/r.height};}
 function localPoint(p){var a=-rotation*Math.PI/180,dx=p.x-x,dy=p.y-y;return{x:dx*Math.cos(a)-dy*Math.sin(a),y:dx*Math.sin(a)+dy*Math.cos(a)};}
 canvas.addEventListener('pointerdown',function(e){if(!gem)return;var p=point(e),b=gemBox(),lp=localPoint(p),top=-b.h/2-34,right=b.w/2+26;
  if(Math.hypot(lp.x,lp.y-top)<17){mode='rotate';}
  else if(Math.hypot(lp.x-right,lp.y)<17){mode='skew';}
  else if([[-b.w/2,-b.h/2],[b.w/2,-b.h/2],[b.w/2,b.h/2],[-b.w/2,b.h/2]].some(function(q){return Math.hypot(lp.x-q[0],lp.y-q[1])<18;})){mode='resize';startScale=scale;startPoint=p;}
  else{mode='move';offsetX=p.x-x;offsetY=p.y-y;}
  startSkew=skew;canvas.setPointerCapture(e.pointerId);e.preventDefault();
 });
 canvas.addEventListener('pointermove',function(e){if(!mode)return;var p=point(e),lp=localPoint(p),b=gemBox();
  if(mode==='move'){x=p.x-offsetX;y=p.y-offsetY;}
  else if(mode==='resize'){var d=Math.max(20,Math.hypot(lp.x,lp.y));scale=Math.max(5,Math.min(90,startScale*d/Math.max(1,Math.hypot(b.w/2,b.h/2))));syncControls();}
  else if(mode==='rotate'){rotation=Math.atan2(p.y-y,p.x-x)*180/Math.PI+90;syncControls();}
  else if(mode==='skew'){skew=Math.max(-45,Math.min(45,(lp.y/(Math.max(1,b.w)))*90));syncControls();}
  draw(true);
 });
 ['pointerup','pointercancel','lostpointercapture'].forEach(function(ev){canvas.addEventListener(ev,function(){mode='';});});
 $save.on('click',function(){
  if(!ring||!gem){$status.text(FJRComposer.chooseGem);return;}
  var button=$(this),original=button.text();button.prop('disabled',true).addClass('is-loading').html('<span class="fjr-spinner"></span> در حال ساخت تصویر…');$status.text('در حال آماده‌سازی و ذخیره تصویر PNG…');
  try{draw(false);var data=canvas.toDataURL('image/png');draw(true);
   $.post(FJRComposer.ajaxUrl,{action:'fjr_save_composite',nonce:FJRComposer.nonce,product_id:FJRComposer.productId,setting_id:$select.val(),image:data})
    .done(function(res){if(res&&res.success){var url=res.url||res.thumb;$select.find(':selected').attr('data-saved',url);updateSavedPreview(res.thumb||url);$status.text(FJRComposer.saved+' پیش‌نمایش جدید در همین صفحه نمایش داده شد.');}else{$status.text(res&&res.data&&res.data.message?res.data.message:FJRComposer.error);}})
    .fail(function(xhr){var m=xhr.responseJSON&&xhr.responseJSON.data&&xhr.responseJSON.data.message;$status.text(m||FJRComposer.error);})
    .always(function(){button.prop('disabled',false).removeClass('is-loading').text(original);});
  }catch(err){draw(true);$status.text('ساخت تصویر ممکن نشد؛ فرمت یا ابعاد تصاویر را بررسی کنید.');button.prop('disabled',false).removeClass('is-loading').text(original);}
 });
 loadRing();updateSavedPreview($select.find(':selected').attr('data-saved')||'');
});
})(jQuery);