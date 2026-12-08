@php
$designer=app(\Pterodactyl\Services\Raptor\Designer::class);
$raptorScope=$designer->scope(request());
$raptorBrand=$designer->profiles()[$raptorScope];
$rgb=sscanf($raptorBrand['accent'], '#%02x%02x%02x');
$linear=array_map(fn($c)=>($c/255<=0.04045)?$c/255/12.92:pow(($c/255+0.055)/1.055,2.4),$rgb);
$brandText=(0.2126*$linear[0]+0.7152*$linear[1]+0.0722*$linear[2])>0.179?'#000000':'#ffffff';
@endphp
<script>window.RaptorBranding = {!! json_encode($raptorBrand, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!};</script>
<style>:root{--r-purple:{{ $raptorBrand['secondary'] }};--r-orange:{{ $raptorBrand['accent'] }};--raptor-accent:{{ $raptorBrand['accent'] }};} .raptor-banner{border-left:4px solid var(--raptor-accent)} #logo > a,.skin-blue .main-header .logo{color:var(--raptor-accent)!important}.btn-primary{background:var(--raptor-accent)!important;border-color:var(--raptor-accent)!important;color:{{ $brandText }}!important} .raptor-tools-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px}.raptor-tool{border-top:3px solid var(--raptor-accent);padding:20px;background:#182334;border-radius:14px}.raptor-tool label{display:block;margin-top:12px}.raptor-tool input,.raptor-tool select,.raptor-tool textarea{width:100%;padding:9px;background:#101927;color:#fff;border:1px solid #46536a;border-radius:6px}.raptor-tool input[type=checkbox]{width:auto}.raptor-tool button{margin-top:14px}.raptor-tool pre{white-space:pre-wrap;overflow-wrap:anywhere;background:#101927;color:#dbeafe}</style>
<script defer src="/raptor/branding.js?v=0.3"></script>

<link rel="stylesheet" href="/raptor/global-banner.css?v=1">
<script defer src="/raptor/global-banner.js?v=1"></script>


<style>.raptor-shop-entry{display:block;text-align:right;max-width:1440px;margin:12px auto;padding:0 20px}.raptor-shop-entry a{display:inline-block;background:#ff8a24;color:#201207;padding:9px 16px;border-radius:8px;font-weight:700}</style>
<script defer src="/raptor/shop-entry.js?v=0.4"></script>
<link rel="stylesheet" href="/raptor/extension-cards.css?v=0.3.1.3">
<script defer src="/raptor/extension-cards.js?v=0.3.1.3"></script>
<link rel="stylesheet" href="/raptor/server-sidebar.css?v=0.3.1.3">
<script defer src="/raptor/server-sidebar.js?v=0.3.1.3"></script>

<!-- Raptor Designer runtime -->
<script>window.RaptorDesignerScope = @json($raptorScope);window.RaptorDesigner = {!! json_encode(app(\Pterodactyl\Services\Raptor\Designer::class)->profiles()[request()->is('admin','admin/*')?'admin':'client'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!};</script>
<script defer src="/raptor/designer-runtime.js?v=rc2-brand-colours-13"></script>

@if(Auth::check() && !Auth::user()->root_admin)
@php
$staffPermissions=app(\Pterodactyl\Services\Raptor\AdminRoles::class)->permissions(Auth::user());
$staffFirst=null;
foreach(\Pterodactyl\Services\Raptor\AdminRoles::SECTIONS as $k=>$label){if(in_array($k.':view',$staffPermissions)){$staffFirst=['overview'=>'/admin','branding'=>'/admin/raptor/branding','health'=>'/admin/raptor/health','shop_categories'=>'/admin/raptor/shop/categories','shop_products'=>'/admin/raptor/shop/products','shop_coupons'=>'/admin/raptor/shop/coupons','shop_payments'=>'/admin/raptor/shop/payments'][$k]??('/admin/'.$k);break;}}
@endphp
@if($staffFirst)
<script>window.RaptorStaffAdminUrl = @json($staffFirst);</script>
<script defer src="/raptor/staff-navigation.js?v=1"></script>
@endif
@endif

<link rel="stylesheet" href="/raptor/navigation-refresh.css?v=4">
<script defer src="/raptor/navigation-refresh.js?v=4"></script>

<link rel="stylesheet" href="/raptor/responsive-header.css?v=20261205-width2">
