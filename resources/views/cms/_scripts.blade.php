<div id="cmsDeleteModal" class="modal-overlay"><div class="modal"><h2>Confirmar eliminación</h2><p id="cmsDeleteText"></p><form id="cmsDeleteForm" method="POST">@csrf @method('DELETE')<div class="toolbar"><button type="button" class="btn btn-secondary btn-cancelar" onclick="closeModal('cmsDeleteModal')">Cancelar</button><button class="btn btn-danger btn-eliminar cms-submit">Eliminar</button></div></form></div></div>
<script>
@if ($errors->any() && old('_modal'))
  document.addEventListener('DOMContentLoaded', function () { if (typeof openModal === 'function') openModal(@json(old('_modal'))); });
@endif
document.querySelectorAll('[data-preview]').forEach(input=>input.addEventListener('change',e=>{
 const f=e.target.files[0]; if(!f)return;
 const form=e.target.closest('form');
 let error=form.querySelector('[data-file-error]');
 if(!error){error=document.createElement('small');error.className='cms-error';error.dataset.fileError='';e.target.after(error);}
 const tipos=['image/jpeg','image/png','image/webp'];
 if(!tipos.includes(f.type)){error.textContent='La imagen debe ser JPG, PNG o WebP.';e.target.value='';return;}
 if(f.size>4*1024*1024){error.textContent='La imagen no puede superar los 4 MB.';e.target.value='';return;}
 error.textContent='';
 const r=new FileReader(); r.onload=x=>{const p=form.querySelector('[data-preview-img]');if(p)p.src=x.target.result};r.readAsDataURL(f);
 if(form.action && form.action.includes('/banners')) {
  const imagen=new Image(); imagen.onload=function(){if(imagen.naturalWidth<600){error.textContent='La imagen debe tener al menos 600 píxeles de ancho.';e.target.value='';}else{const alt=form.querySelector('input[name="alt"]');if(alt)alt.required=true;}};
  imagen.src=URL.createObjectURL(f);
 }
 const alt=form.querySelector('input[name="alt"]');if(alt)alt.required=e.target.files.length>0;
}));
document.querySelectorAll('[data-preview-text]').forEach(t=>t.addEventListener('input',()=>{const o=t.closest('form').querySelector('[data-preview-output]');if(o)o.textContent=t.value}));
document.querySelectorAll('[data-count]').forEach(i=>{const c=i.parentElement.parentElement?.querySelector?null:null; const out=i.nextElementSibling?.matches('.cms-count')?i.nextElementSibling:null;if(out){const u=()=>out.textContent=i.value.length+'/'+i.maxLength+' caracteres';i.addEventListener('input',u);u()}});
document.querySelectorAll('[data-toggle-url]').forEach(i=>i.addEventListener('change',async()=>{
 i.disabled=true;
 try {
   const r=await fetch(i.dataset.toggleUrl,{method:'PATCH',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'Accept':'application/json'}});
   if(!r.ok){i.checked=!i.checked;if(window.showToast)showToast('No se pudo cambiar el estado. Inténtalo nuevamente.');}
 } catch (_error) { i.checked=!i.checked;if(window.showToast)showToast('No se pudo cambiar el estado. Inténtalo nuevamente.'); }
 i.disabled=false;
}));
document.querySelectorAll('[data-move-url]').forEach(b=>b.addEventListener('click',async()=>{await fetch(b.dataset.moveUrl,{method:'PATCH',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'Accept':'application/json'}});location.reload()}));
document.querySelectorAll('[data-delete-url]').forEach(b=>b.addEventListener('click',()=>{document.getElementById('cmsDeleteText').textContent='Se eliminará "'+b.dataset.deleteName+'". Esta acción no se puede deshacer.';document.getElementById('cmsDeleteForm').action=b.dataset.deleteUrl;openModal('cmsDeleteModal')}));
document.querySelectorAll('form').forEach(f=>{
 f.addEventListener('submit',()=>{
   if(!f.checkValidity())return;
   const b=f.querySelector('.cms-submit');if(b){b.disabled=true;b.textContent='Guardando...'}
 });
});
window.addEventListener('pageshow', function (event) { if(event.persisted){document.querySelectorAll('.cms-submit').forEach(b=>{b.disabled=false;b.textContent=b.dataset.originalText||b.textContent;});}});
document.querySelectorAll('.cms-submit').forEach(b=>{b.dataset.originalText=b.textContent});
document.querySelectorAll('form input[type="file"][name="imagen"]').forEach(input=>{
 input.addEventListener('change',()=>{
  const form=input.closest('form');
  const confirm=form.querySelector('input[name="sin_menores_confirmado"]');
  if(confirm) confirm.required=input.files.length>0;
 });
});
</script>
