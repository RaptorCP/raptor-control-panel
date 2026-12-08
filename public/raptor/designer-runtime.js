(()=>{'use strict';const saved=window.RaptorDesigner;if(!saved)return;let profile=saved;let queued=false;let applying=false;
const root=document.documentElement;root.dataset.rdScope=window.RaptorDesignerScope||'client';if(new URLSearchParams(location.search).get('raptor_preview')==='1'&&parent!==window)root.dataset.rdPreview='1';if(root.hasAttribute('data-rd-preview')){
 for(const event of ['click','dblclick','auxclick','submit','dragstart','drop','beforeinput'])document.addEventListener(event,e=>{
  if(event==='click'&&root.dataset.rdScope==='client'){
   const link=e.target.closest('a[href]');
   if(link){try{const url=new URL(link.getAttribute('href'),location.href);if(url.origin===location.origin&&/^\/server\/[a-f0-9-]{8,36}\/?$/i.test(url.pathname))parent.postMessage({type:'raptor-designer-navigate',path:url.pathname.replace(/\/$/,'')},location.origin);}catch{}}
  }
  e.preventDefault();e.stopImmediatePropagation();
 },true);
 document.addEventListener('pointerdown',e=>{if(e.target.closest('a,button,input,select,textarea,[role=button],[contenteditable]')){e.preventDefault();e.stopImmediatePropagation();}},true);
 document.addEventListener('keydown',e=>{if(e.target.closest('input,select,textarea,[contenteditable]')||['Enter',' '].includes(e.key)&&e.target.closest('a,button,[role=button]')){e.preventDefault();e.stopImmediatePropagation();}},true);
}
const style=document.createElement('style');document.head.append(style);
function apply(p){profile=p;
 for(const [key,fallback] of [['brand_header_color','#ffac57'],['brand_slogan_color','#aaaaaa']])root.style.setProperty('--rd-'+key.replaceAll('_','-'),/^#[0-9a-f]{6}$/i.test(p[key]||'')?p[key]:fallback);
 const menuColor=/^#[0-9a-f]{6}$/i.test(p.menu_background||'')?p.menu_background:'#172135';const menuRgb=menuColor.slice(1).match(/.{2}/g).map(v=>parseInt(v,16));const menuOpacity=Math.max(0,Math.min(100,Number(p.menu_opacity??100)))/100;
 root.style.setProperty('--rd-menu-background','rgba('+menuRgb.join(',')+','+menuOpacity+')');
 for(const [key,fallback] of [['menu_text','#dce3f4'],['menu_active','#493020']])root.style.setProperty('--rd-'+key.replace('_','-'),/^#[0-9a-f]{6}$/i.test(p[key]||'')?p[key]:fallback);
for(const key of ['accent','secondary','background','surface','text','muted','sidebar','border'])if(/^#[0-9a-f]{6}$/i.test(p[key]))root.style.setProperty('--rd-'+key,p[key]);
root.style.setProperty('--rd-logo','url('+JSON.stringify(p.logo)+')');const rgb=p.accent.match(/[a-f0-9]{2}/gi).map(x=>parseInt(x,16)/255).map(x=>x<=.04045?x/12.92:Math.pow((x+.055)/1.055,2.4));root.style.setProperty('--rd-on-accent',(.2126*rgb[0]+.7152*rgb[1]+.0722*rgb[2])>.179?'#000000':'#ffffff');root.style.setProperty('--raptor-accent',p.accent);root.style.setProperty('--r-orange',p.accent);root.style.setProperty('--r-purple',p.secondary);
const radius=Math.max(0,Math.min(28,Number(p.radius)||0));const width=Math.max(210,Math.min(300,Number(p.width)||230));
root.style.setProperty('--rd-radius',radius+'px');let bg='none';if(p.background_image&&/^(\/raptor\/uploads\/[a-f0-9]+\.png|data:image\/(png|jpeg|webp);base64,)/.test(p.background_image))bg='url('+JSON.stringify(p.background_image)+')';else if(p.pattern==='dots')bg='radial-gradient(var(--rd-border) 1px,transparent 1px)';else if(p.pattern==='grid')bg='linear-gradient(var(--rd-border) 1px,transparent 1px),linear-gradient(90deg,var(--rd-border) 1px,transparent 1px)';
style.textContent=`body,body.raptor-studio,.raptor-studio .wrapper{background-color:var(--rd-background)!important;color:var(--rd-text)!important;background-image:${bg}!important;background-size:${p.background_image?'cover':'28px 28px'}!important;background-attachment:fixed!important}.raptor-studio .content-wrapper{background:transparent!important;color:var(--rd-text)!important}.raptor-studio .box,.raptor-studio .raptor-tool,.raptor-studio .table,.raptor-studio .box-body,.raptor-studio .box-header,.raptor-studio .box-footer,[data-rd-surface]{background:var(--rd-surface)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important;border-radius:${radius}px!important}.raptor-studio .main-sidebar{background:var(--rd-sidebar)!important;border-color:var(--rd-border)!important}.raptor-studio .sidebar-menu>li>a{color:var(--rd-text)!important;padding:${p.density==='compact'?'6px':'10px'}!important}.raptor-studio .sidebar-menu>li.header{color:var(--rd-muted)!important}.raptor-studio .sidebar-menu>li.active>a{background:var(--rd-accent)!important;color:#111!important}.raptor-studio .sidebar-menu>li>a>i{color:var(--rd-accent)!important;background:var(--rd-surface)!important}.raptor-studio input,.raptor-studio select,.raptor-studio textarea{background:var(--rd-background)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important}.btn-primary{background:var(--rd-accent)!important;border-color:var(--rd-accent)!important}#raptor-global-banner{${p.banner_visible===false||p.banner_visible==='0'?'display:none!important;':''}}.rd-announcement{background:var(--rd-surface);color:var(--rd-text);border-left:4px solid var(--rd-accent);padding:14px 20px;margin:14px 20px;border-radius:${radius}px}.rd-announcement a{display:inline-block;color:var(--rd-text);background:var(--rd-sidebar);border:1px solid var(--rd-accent);padding:8px 14px;border-radius:6px;margin:4px 12px 4px 0;text-decoration:none}.rd-announcement[hidden]{display:none!important}#raptor-shop-entry{display:flex!important;justify-content:flex-end;align-items:center;gap:10px;flex-wrap:wrap}#raptor-shop-entry>a{margin:0!important}@media(min-width:992px){body.raptor-studio aside#raptor-navigation.main-sidebar{width:${width}px!important}.raptor-studio .content-wrapper,.raptor-studio .main-footer{margin-left:${width+30}px!important}.raptor-studio .main-header{margin-left:${width+30}px!important}}`;
style.textContent+= ":root{--r-bg:var(--rd-background);--r-surface:var(--rd-surface);--r-edge:var(--rd-border);--r-ink:var(--rd-text);--r-muted:var(--rd-muted)}\nhtml[data-rd-scope] body{color:var(--rd-text)!important}\n#logo>a::before,.skin-blue .main-header .logo span::before,.raptor-banner::after{background-image:var(--rd-logo)!important}\n.raptor-hero,.raptor-banner{background:linear-gradient(120deg,color-mix(in srgb,var(--rd-secondary) 18%,var(--rd-surface)),var(--rd-surface))!important;border-color:var(--rd-border)!important;color:var(--rd-text)!important}\n.raptor-hero h1,.raptor-hero h2,.raptor-banner h1,.raptor-banner h2{color:var(--rd-text)!important}\n.raptor-hero p,.raptor-banner p{color:var(--rd-muted)!important}\n#NavigationBar,.raptor-navigation,.raptor-server-sidebar,.raptor-studio .main-header .navbar{background:var(--rd-sidebar)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important}\n#NavigationBar a,#logo>a{color:var(--rd-accent)!important;border-color:var(--rd-border)!important}\n.raptor-tile,.shop-admin-card,.raptor-auth-form,.raptor-auth-shell,[data-rd-surface]{background:var(--rd-surface)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important;border-radius:var(--rd-radius)!important}\n.raptor-auth-brand{background:linear-gradient(145deg,color-mix(in srgb,var(--rd-secondary) 20%,var(--rd-sidebar)),var(--rd-sidebar))!important;color:var(--rd-text)!important}\n.raptor-auth-brand h1,.raptor-auth-form label{color:var(--rd-text)!important}.raptor-auth-brand p{color:var(--rd-muted)!important}\n.raptor-auth-form input,html[data-rd-scope=client] #app input,html[data-rd-scope=client] #app textarea,html[data-rd-scope=client] #app select{background:var(--rd-background)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important}\n.raptor-auth-form button[type=submit],.btn-primary,.raptor-shop .shop-button,#raptor-shop-entry>a{background:var(--rd-accent)!important;border-color:var(--rd-accent)!important;color:var(--rd-on-accent)!important}\n.raptor-auth-form a{color:var(--rd-secondary)!important}\nhtml[data-rd-scope=client] #app [class*=text-neutral-],html[data-rd-scope=login] #app [class*=text-neutral-]{color:var(--rd-text)!important}\nhtml[data-rd-scope=client] #app [class*=bg-neutral-],html[data-rd-scope=login] #app [class*=bg-neutral-]{background-color:var(--rd-surface)!important;border-color:var(--rd-border)!important}\nhtml[data-rd-scope=client] #app button[class*=bg-primary-],html[data-rd-scope=client] #app button[type=submit]:not([class*=red]):not([class*=danger]){background:var(--rd-accent)!important;color:var(--rd-on-accent)!important}\n.raptor-shop .shop-card,.raptor-shop .shop-categories a,.raptor-shop .shop-secondary{background:var(--rd-surface)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important;border-radius:var(--rd-radius)!important}\n.raptor-shop header{background:var(--rd-sidebar)!important;border-color:var(--rd-border)!important}\n.raptor-shop p,.raptor-shop .shop-kicker{color:var(--rd-muted)!important}.raptor-shop a{color:var(--rd-secondary)}\n.raptor-shop input,.raptor-shop select,.raptor-shop textarea{background:var(--rd-background)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important}\n.raptor-shop dl>div,.raptor-shop .shop-basket-row,.raptor-shop footer{border-color:var(--rd-border)!important}\n.raptor-shop .shop-banner{border-radius:var(--rd-radius)!important}\nhtml[data-rd-preview] body{pointer-events:none!important}html[data-rd-preview] body *{caret-color:transparent!important}\n";style.textContent+="/* Designer owns ordinary surfaces and text, including legacy navigation IDs. */\nhtml[data-rd-scope] #NavigationBar :is(#NavigationDashboard,#NavigationAdmin,#NavigationAccount,#NavigationLogout,a[href=\"/knowledgebase\"]){background:var(--rd-surface)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important}\nhtml[data-rd-scope] #NavigationBar :is(#NavigationDashboard,#NavigationAdmin,#NavigationAccount,#NavigationLogout,a[href=\"/knowledgebase\"]):is(:hover,.active,:focus-visible){background:var(--rd-sidebar)!important;color:var(--rd-text)!important;border-color:var(--rd-accent)!important}\nhtml[data-rd-scope] #NavigationBar :is(a,button)::after,html[data-rd-scope] #NavigationBar :is(a,button) :is(span,svg,i){color:inherit!important}\nhtml[data-rd-scope] #NavigationBar #logo>a{color:var(--rd-text)!important}\nhtml[data-rd-scope] :is(.raptor-eyebrow,.raptor-kicker,.shop-kicker){color:var(--rd-muted)!important}\nhtml[data-rd-scope] :is(.box,.shop-admin-card,.shop-card,.raptor-tile,.raptor-auth-shell,.raptor-auth-form) :is(h1,h2,h3,h4,label,legend,dt,dd){color:var(--rd-text)!important}\nhtml[data-rd-scope] :is(.form-control,.input-group-addon,.select2-selection,.select2-search__field){background:var(--rd-background)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important}\nhtml[data-rd-scope] :is(input,textarea)::placeholder{color:var(--rd-muted)!important;opacity:1}\nhtml[data-rd-scope] :is(.modal-content,.modal-header,.modal-body,.modal-footer,.dropdown-menu,.select2-dropdown,.nav-tabs-custom,.tab-content,.panel,.panel-heading,.panel-body,.well,.list-group-item,.btn-default){background:var(--rd-surface)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important}\nhtml[data-rd-scope] :is(.dropdown-menu>li>a,.select2-selection__rendered,.nav-tabs>li>a,.pagination>li>a,.pagination>li>span){background:var(--rd-surface)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important}\nhtml[data-rd-scope] :is(.help-block,.text-muted,.main-footer){color:var(--rd-muted)!important}\nhtml[data-rd-scope] :is(.btn-primary,.raptor-studio .sidebar-menu>li.active>a){color:var(--rd-on-accent)!important}\nhtml[data-rd-scope] .raptor-server-sidebar a{color:var(--rd-text)!important;border-color:var(--rd-border)!important}\nhtml[data-rd-scope=login] #app .pt-8{padding-top:0!important}\nhtml[data-rd-scope=login] #app div:has(>.raptor-auth-shell){margin-top:0!important}\nhtml[data-rd-scope=login] #app div:has(>form .raptor-auth-shell){margin-top:12px!important;margin-bottom:24px!important}\nhtml[data-rd-scope=login] #app div:has(>form .raptor-auth-shell)>h2{color:var(--rd-muted)!important;padding-top:8px!important;padding-bottom:12px!important}\nhtml[data-rd-scope=login] #raptor-shop-entry{margin-bottom:0!important}\nhtml[data-rd-scope=client] #app a:has(>.status-bar){background-color:var(--rd-surface)!important;color:var(--rd-text)!important;border-color:var(--rd-border)!important;border-radius:var(--rd-radius)!important}\nhtml[data-rd-scope=client] #app a:has(>.status-bar):hover{background-color:var(--rd-surface)!important;border-color:var(--rd-accent)!important}\nhtml[data-rd-scope=client] #app a:has(>.status-bar) .icon{background:var(--rd-sidebar)!important;color:var(--rd-accent)!important}\nhtml[data-rd-scope=client] #app a:has(>.status-bar) :is(p,span){color:var(--rd-text)!important}\nhtml[data-rd-scope=client] #app a:has(>.status-bar) :is([class*=text-neutral-400],[class*=text-neutral-500],[class*=text-neutral-600]){color:var(--rd-muted)!important}\n";style.textContent+="\n.rd-ticker{display:flex;align-items:center;gap:12px;min-width:0;width:100%}.rd-ticker-window{overflow:hidden;flex:1;min-width:0}.rd-ticker-track{display:flex;width:max-content;animation:rd-ticker-scroll var(--rd-scroll-time,40s) linear infinite}.rd-ticker-copy{display:block;flex:none;white-space:nowrap;padding-right:4rem}.rd-ticker:hover .rd-ticker-track,.rd-ticker[data-paused] .rd-ticker-track{animation-play-state:paused}.rd-ticker-toggle{flex:none;background:var(--rd-sidebar);color:var(--rd-text);border:1px solid var(--rd-border);border-radius:6px;padding:3px 8px;cursor:pointer}.rd-ticker-toggle:focus-visible{outline:2px solid var(--rd-accent);outline-offset:2px}@keyframes rd-ticker-scroll{to{transform:translateX(-50%)}}\n";style.textContent+=`html[data-rd-scope=client] #SubNavigation:is(.raptor-server-menu,:has(a[href^="/server/"])){background:var(--rd-menu-background)!important;border-color:var(--rd-border)!important}html[data-rd-scope=client] #SubNavigation:is(.raptor-server-menu,:has(a[href^="/server/"]))>div{background:transparent!important}html[data-rd-scope=client] #SubNavigation:is(.raptor-server-menu,:has(a[href^="/server/"])) a{color:var(--rd-menu-text)!important;background:transparent!important}html[data-rd-scope=client] #SubNavigation:is(.raptor-server-menu,:has(a[href^="/server/"])) a:is(.active,:hover){background:var(--rd-menu-active)!important;color:var(--rd-menu-text)!important;box-shadow:inset 3px 0 var(--rd-accent)!important}html[data-rd-preview] body{pointer-events:auto!important}`;style.textContent+=(p.banner_visible===false||p.banner_visible==='0')?'.shop-banner{display:none!important}':'';style.textContent+='html[data-rd-scope=admin] [data-rd-brand-header]{color:var(--rd-brand-header-color)!important}html[data-rd-scope=admin] [data-rd-brand-slogan]{color:var(--rd-brand-slogan-color)!important}';style.textContent+="\n/* Raptor matching header buttons */\nhtml[data-rd-scope] #raptor-shop-entry > a {\n    background: var(--rd-surface) !important;\n    color: var(--rd-text) !important;\n    border: 1px solid var(--rd-border) !important;\n    border-radius: 12px !important;\n    box-shadow: 0 3px 10px #0004 !important;\n    transition: background .15s, border-color .15s !important;\n    text-decoration: none !important;\n}\n\nhtml[data-rd-scope] #raptor-shop-entry > a:hover,\nhtml[data-rd-scope] #raptor-shop-entry > a:focus-visible {\n    background: var(--rd-sidebar) !important;\n    color: var(--rd-text) !important;\n    border-color: var(--rd-accent) !important;\n}\n";refresh();}
function refresh(){if(applying)return;applying=true;
 document.querySelectorAll('[data-rd-brand-header]').forEach(el=>{const value=String(profile.brand_header??'RAPTOR').trim()||'RAPTOR';if(el.textContent!==value)el.textContent=value;});
 document.querySelectorAll('[data-rd-brand-slogan]').forEach(el=>{const value=String(profile.brand_slogan??'POWER. PERFORMANCE. CONTROL.').trim();if(el.textContent!==value)el.textContent=value;if(el.hidden!==!value)el.hidden=!value;});
 document.querySelectorAll('.raptor-nav-brand img,.raptor-auth-brand img,.raptor-mark,.shop-brand img,#raptor-global-banner img,img[data-rd-banner],img[data-rd-logo],img[src="/raptor/emblem.png"]').forEach(img=>{const banner=img.closest('#raptor-global-banner')||img.hasAttribute('data-rd-banner');const value=banner?profile.banner:profile.logo;if(!banner)img.dataset.rdLogo='1';if(value&&img.getAttribute('src')!==value)img.setAttribute('src',value);});
 document.querySelectorAll('a[data-rd-footer],a[href="https://www.raptorcp.dev/"]').forEach(a=>{a.dataset.rdFooter='1';if(profile.footer&&a.getAttribute('href')!==profile.footer)a.href=profile.footer;});
 // Mark existing client panels by their computed blue-grey surface colours; never alter images or controls.
 if(!document.body.classList.contains('raptor-studio'))document.querySelectorAll('#app section,#app aside,#app nav,#app input,#app select,#app textarea,#app div').forEach(el=>{if(el.hasAttribute('data-rd-surface'))return;const c=getComputedStyle(el).backgroundColor.match(/^rgb\((\d+), (\d+), (\d+)\)$/);if(c&&+c[3]>+c[1]+8&&+c[3]<160)el.dataset.rdSurface='1';});
 let notice=document.getElementById('rd-announcement');if(!notice){notice=document.createElement('nav');notice.id='rd-announcement';notice.className='rd-announcement';notice.setAttribute('aria-label','Panel links and announcements');}
 const navigation=document.getElementById('NavigationBar');const admin=document.querySelector('.content-wrapper');const shopMain=document.querySelector('body.raptor-shop main');
 if(shopMain){const banner=shopMain.querySelector('.shop-banner');if(banner){if(banner.nextElementSibling!==notice)banner.after(notice);}else if(notice.parentElement!==shopMain)shopMain.prepend(notice);}
 else if(navigation){if(navigation.nextElementSibling!==notice)navigation.after(notice);}
 else if(admin){const heading=admin.querySelector('.content-header');if(heading){if(heading.nextElementSibling!==notice)heading.after(notice);}else if(notice.parentElement!==admin)admin.prepend(notice);}
 else {const banner=document.getElementById('raptor-global-banner');if(banner){if(banner.nextElementSibling!==notice)banner.after(notice);}else if(!notice.isConnected)document.body.prepend(notice);}

 const shop=document.getElementById('raptor-shop-entry');
 const shopButton=shop?.querySelector('a[href="/shop"]');const shopLabel=String(profile.shop_button_label||'').trim()||'Raptor Shop';if(shopButton&&shopButton.textContent!==shopLabel)shopButton.textContent=shopLabel;document.querySelectorAll('[data-rd-shop-name]').forEach(el=>{if(el.textContent!==shopLabel)el.textContent=shopLabel;});
 const linkMenu=document.querySelector('body.raptor-shop > header > nav')||shop;
 const hasLink=!!(profile.link_label&&/^https:\/\//.test(profile.link_url));
 const signature=JSON.stringify([profile.announcement,linkMenu?null:profile.link_label,linkMenu?null:profile.link_url]);
 if(notice.dataset.signature!==signature){notice.replaceChildren();notice.dataset.signature=signature;if(profile.announcement){
 const message=String(profile.announcement).replace(/\s+/g,' ').trim();
 if(message){const ticker=document.createElement('div');ticker.className='rd-ticker';const viewport=document.createElement('div');viewport.className='rd-ticker-window';viewport.tabIndex=0;viewport.setAttribute('aria-label','Announcement');const track=document.createElement('div');track.className='rd-ticker-track';track.style.setProperty('--rd-scroll-time',Math.max(20,Array.from(message).length*.16)+'s');
 for(let i=0;i<2;i++){const copy=document.createElement('span');copy.className='rd-ticker-copy';copy.textContent=message;if(i)copy.setAttribute('aria-hidden','true');track.append(copy);}viewport.append(track);ticker.append(viewport);
 notice.append(ticker);}
}if(!linkMenu&&hasLink){const a=document.createElement('a');a.href=profile.link_url;a.textContent=profile.link_label;a.className='rd-website-link';a.rel='noopener noreferrer';a.target='_blank';notice.append(a);}notice.hidden=!notice.childNodes.length;}
 let button=document.getElementById('rd-shop-custom-link');
 if(linkMenu&&hasLink){
  if(!button){button=document.createElement('a');button.id='rd-shop-custom-link';button.target='_blank';button.rel='noopener noreferrer';}
  if(button.parentElement!==linkMenu)linkMenu.append(button);
  if(button.getAttribute('href')!==profile.link_url)button.setAttribute('href',profile.link_url);
  if(button.textContent!==profile.link_label)button.textContent=profile.link_label;
 }else if(button)button.remove();
 applying=false;}
new MutationObserver(()=>{if(!queued){queued=true;requestAnimationFrame(()=>{queued=false;refresh();});}}).observe(document.body,{childList:true,subtree:true});
window.addEventListener('message',e=>{if(e.origin!==location.origin||e.source!==parent||parent===window||e.data?.type!=='raptor-designer-preview')return;try{if(!parent.location.pathname.endsWith('/admin/raptor/branding'))return;}catch{return;}apply(e.data.profile);});apply(profile);
})();


/* Raptor header and watermark alignment */
(() => {
    const style = document.createElement('style');

    style.textContent = `
        #raptor-shop-entry {
            box-sizing: border-box !important;
            display: flex !important;
            justify-content: flex-end !important;
            align-items: center !important;
            gap: 12px !important;
            padding-right: 0 !important;
            padding-left: 0 !important;
        }

        #raptor-shop-entry > a {
            margin-right: 0 !important;
        }

        .raptor-hero .raptor-mark {
            top: 50% !important;
            bottom: auto !important;
            transform: translateY(-50%) !important;
        }

        .raptor-banner::after {
            top: 50% !important;
            bottom: auto !important;
            transform: translateY(-50%) !important;
        }
    `;

    document.head.appendChild(style);

    function alignShop() {
        const shop = document.getElementById('raptor-shop-entry');
        const nav = document.getElementById('NavigationBar');

        if (!shop || !nav) return;

        const rect = nav.getBoundingClientRect();

        if (rect.width < 1) return;

        shop.style.setProperty(
            'width', rect.width + 'px', 'important'
        );

        shop.style.setProperty(
            'max-width', '100%', 'important'
        );

        shop.style.setProperty(
            'margin-left', 'auto', 'important'
        );

        shop.style.setProperty(
            'margin-right',
            Math.max(0, shop.parentElement.getBoundingClientRect().right - rect.right) + 'px',
            'important'
        );
    }

    let queued = false;

    function scheduleAlignment() {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => {
            queued = false;
            alignShop();
        });
    }

    window.addEventListener('resize', scheduleAlignment);
    window.addEventListener('load', scheduleAlignment);

    new MutationObserver(scheduleAlignment).observe(
        document.body,
        { childList: true, subtree: true }
    );

    scheduleAlignment();
})();
