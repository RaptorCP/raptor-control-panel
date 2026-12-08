(() => {
'use strict';
const button=document.getElementById('raptor-menu-toggle');
if(!button)return;
function close(){document.body.classList.remove('raptor-menu-open');button.setAttribute('aria-expanded','false');}
button.addEventListener('click',event=>{event.preventDefault();const open=document.body.classList.toggle('raptor-menu-open');button.setAttribute('aria-expanded',String(open));});
document.addEventListener('keydown',event=>{if(event.key==='Escape'){close();button.focus();}});
document.addEventListener('click',event=>{if(!event.target.closest('.main-sidebar')&&!event.target.closest('#raptor-menu-toggle'))close();});
})();
