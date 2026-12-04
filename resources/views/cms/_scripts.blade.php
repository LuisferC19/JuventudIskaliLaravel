<div id="cmsDeleteModal" class="modal-overlay"><div class="modal"><h2>Confirmar eliminación</h2><p id="cmsDeleteText"></p><form id="cmsDeleteForm" method="POST">@csrf @method('DELETE')<div class="toolbar"><button type="button" class="btn btn-secondary btn-cancelar" onclick="closeModal('cmsDeleteModal')">Cancelar</button><button class="btn btn-danger btn-eliminar cms-submit">Eliminar</button></div></form></div></div>
<script>
document.querySelectorAll('[data-preview]').forEach(input=>input.addEventListener('change',e=>{
 const f=e.target.files[0]; if(!f)return; const r=new FileReader(); r.onload=x=>{const p=e.target.closest('form').querySelector('[data-preview-img]');if(p)p.src=x.target.result};r.readAsDataURL(f);
}));
document.querySelectorAll('[data-preview-text]').forEach(t=>t.addEventListener('input',()=>{const o=t.closest('form').querySelector('[data-preview-output]');if(o)o.textContent=t.value}));
document.querySelectorAll('[data-count]').forEach(i=>{const c=i.parentElement.parentElement?.querySelector?null:null; const out=i.nextElementSibling?.matches('.cms-count')?i.nextElementSibling:null;if(out){const u=()=>out.textContent=i.value.length+'/'+i.maxLength+' caracteres';i.addEventListener('input',u);u()}});
document.querySelectorAll('[data-toggle-url]').forEach(i=>i.addEventListener('change',async()=>{
 i.disabled=true; const r=await fetch(i.dataset.toggleUrl,{method:'PATCH',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'Accept':'application/json'}}); i.disabled=false;
 if(!r.ok)i.checked=!i.checked;
}));
document.querySelectorAll('[data-move-url]').forEach(b=>b.addEventListener('click',async()=>{await fetch(b.dataset.moveUrl,{method:'PATCH',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'Accept':'application/json'}});location.reload()}));
document.querySelectorAll('[data-delete-url]').forEach(b=>b.addEventListener('click',()=>{document.getElementById('cmsDeleteText').textContent='Se eliminará "'+b.dataset.deleteName+'". Esta acción no se puede deshacer.';document.getElementById('cmsDeleteForm').action=b.dataset.deleteUrl;openModal('cmsDeleteModal')}));
document.querySelectorAll('form').forEach(f=>f.addEventListener('submit',()=>{const b=f.querySelector('.cms-submit');if(b){b.disabled=true;b.textContent='Guardando...'}}));
</script>
