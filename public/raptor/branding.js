(() => { const b=window.RaptorBranding;if(!b)return;
 const apply=()=>{document.querySelectorAll('img[src="/raptor/emblem.png"]').forEach(x=>x.src=b.logo);document.querySelectorAll('img[src="/raptor/control-panel-banner.webp"]').forEach(x=>{if(b.banner)x.src=b.banner;});document.querySelectorAll('a[href="https://www.raptorcp.dev/"]').forEach(x=>x.href=b.footer);};
 apply();new MutationObserver(apply).observe(document.body,{childList:true,subtree:true});
 const style=document.createElement('style');style.textContent=`#logo > a::before,.skin-blue .main-header .logo span::before,.raptor-banner::after{background-image:url(${JSON.stringify(b.logo)})!important} a:focus-visible,button:focus-visible{outline:2px solid var(--raptor-accent)}`;document.head.appendChild(style);
})();
