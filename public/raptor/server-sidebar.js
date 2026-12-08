(() => {
'use strict';let queued=false;let current=null;
function refresh(){queued=false;const nav=document.getElementById('SubNavigation');const server=/^\/server\/[^/]+(?:\/|$)/.test(location.pathname);if(current&&current!==nav){current.classList.remove('raptor-server-menu');}if(nav){nav.classList.toggle('raptor-server-menu',server);current=nav;}}
function schedule(){if(!queued){queued=true;requestAnimationFrame(refresh);}}
new MutationObserver(schedule).observe(document.body,{childList:true,subtree:true});window.addEventListener('popstate',schedule);refresh();
})();
