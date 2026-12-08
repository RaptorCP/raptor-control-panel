(() => {
'use strict';
function mount(){
 if(document.getElementById('raptor-global-banner'))return;
 const banner=document.createElement('a');banner.id='raptor-global-banner';banner.className='raptor-global-banner';banner.href='https://www.raptorcp.dev/';banner.setAttribute('aria-label','Raptor Panel official website');
 const img=document.createElement('img');img.src=window.RaptorBranding?.banner||'/raptor/control-panel-banner.webp';img.alt='Raptor Control Panel — Power. Performance. Control.';img.width=2048;img.height=682;img.decoding='async';banner.append(img);
 const host=document.querySelector('.content-wrapper')||document.body;host.prepend(banner);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mount,{once:true});else mount();
})();
