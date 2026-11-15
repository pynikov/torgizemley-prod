'use strict';
document.querySelector('.installer-notice--error')?.focus();
const mode=document.querySelector('#installer-storage-mode'),path=document.querySelector('#installer-storage-path');
function storageMode(){if(path&&mode)path.hidden=mode.value!=='external';}
mode?.addEventListener('change',storageMode);storageMode();
document.querySelectorAll('form').forEach(form=>form.addEventListener('submit',event=>{
 if(event.submitter?.value==='install'){
  event.submitter.setAttribute('aria-busy','true');
  // Preserve the submitter action in native form data; avoid disabled-before-submit.
  requestAnimationFrame(()=>{event.submitter.disabled=true;});
 }
}));
