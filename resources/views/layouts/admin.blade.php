@include("blueprint.admin.admin")
@yield('blueprint.lib')

<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <title>{{ config('app.name', 'Raptor Panel') }} | @yield('title')</title>
        <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
        <meta name="_token" content="{{ csrf_token() }}">

        <link rel="apple-touch-icon" sizes="180x180" href="/raptor/emblem.png">
        <link rel="icon" type="image/png" href="/raptor/emblem.png" sizes="32x32">
        <link rel="icon" type="image/png" href="/raptor/emblem.png" sizes="16x16">
        <link rel="manifest" href="/favicons/manifest.json">
        
        <link rel="shortcut icon" href="/raptor/emblem.png">
        <meta name="msapplication-config" content="/favicons/browserconfig.xml">
        <meta name="theme-color" content="#17191d">

        @include('layouts.scripts')

        @section('scripts')
            {!! Theme::css('vendor/select2/select2.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/bootstrap/bootstrap.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/adminlte/admin.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/adminlte/colors/skin-blue.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/sweetalert/sweetalert.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/animate/animate.min.css?t={cache-version}') !!}
            {!! Theme::css('css/pterodactyl.css?t={cache-version}') !!}
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/2.0.1/css/ionicons.min.css">

            <!--[if lt IE 9]>
            <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
            <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
            <![endif]-->
        @show
        @yield("blueprint.import")
        <link rel="stylesheet" href="/raptor/brand.css?v=0.2.0">
    @include('partials.raptor-branding')
<link rel="stylesheet" href="/raptor/command-layout.css?v=2">
<!-- Raptor accessible sidebar scrolling -->
<style>
.raptor-studio .main-sidebar{height:calc(100vh - 28px)!important;max-height:calc(100vh - 28px)!important;overflow-y:auto!important;overflow-x:hidden!important;scrollbar-width:thin;scrollbar-color:#ff9445 #172135}
.raptor-studio .main-sidebar .sidebar{height:auto!important;overflow:visible!important}
@media(max-width:991px){.raptor-studio.raptor-menu-open .main-sidebar{height:calc(100vh - 80px)!important;max-height:calc(100vh - 80px)!important}}
</style>
<!-- Raptor full navigation repair -->
<style id="raptor-full-navigation-repair">
body.raptor-studio aside#raptor-navigation.main-sidebar{display:block!important;position:fixed!important;top:14px!important;bottom:auto!important;left:14px!important;width:230px!important;height:calc(100vh - 28px)!important;max-height:calc(100vh - 28px)!important;min-height:0!important;overflow-y:scroll!important;overflow-x:hidden!important;scrollbar-width:auto!important;scrollbar-color:#ff8a24 #141414!important;scrollbar-gutter:stable;overscroll-behavior:contain}
body.raptor-studio #raptor-navigation .sidebar,body.raptor-studio #raptor-navigation .slimScrollDiv{display:block!important;height:auto!important;min-height:0!important;max-height:none!important;overflow:visible!important}
body.raptor-studio #raptor-navigation .slimScrollBar,body.raptor-studio #raptor-navigation .slimScrollRail{display:none!important}
body.raptor-studio #raptor-navigation .sidebar-menu{height:auto!important;max-height:none!important;overflow:visible!important;padding-bottom:32px!important}
body.raptor-studio #raptor-navigation::-webkit-scrollbar{width:12px!important}
body.raptor-studio #raptor-navigation::-webkit-scrollbar-track{background:#141414!important}
body.raptor-studio #raptor-navigation::-webkit-scrollbar-thumb{background:#ff8a24!important;border:3px solid #141414;border-radius:8px}
@media(max-width:991px){body.raptor-studio aside#raptor-navigation.main-sidebar{top:68px!important;height:calc(100vh - 80px)!important;max-height:calc(100vh - 80px)!important}}
</style>
<script id="raptor-sidebar-wheel-repair">
document.addEventListener('wheel',function(e){
 var panel=document.getElementById('raptor-navigation');
 if(!panel||!panel.contains(e.target)||e.ctrlKey||!e.deltaY)return;
 var step=e.deltaMode===1?18:e.deltaMode===2?panel.clientHeight:1;
 panel.scrollTop+=e.deltaY*step;
 e.preventDefault();e.stopImmediatePropagation();
},{capture:true,passive:false});
</script>
<style id="raptor-orange-footer">
body.raptor-studio footer.main-footer,
body.raptor-studio footer.main-footer * { color:var(--raptor-accent, #ff8a24)!important; }
body.raptor-studio footer.main-footer a:hover { text-decoration:underline; }
</style>

<style id="raptor-white-sidebar-icons">
    .main-sidebar .sidebar-menu li a i,
    .main-sidebar .sidebar-menu li a i::before,
    .main-sidebar .sidebar-menu li.active a i,
    .main-sidebar .sidebar-menu li a:hover i,
    .main-sidebar .sidebar-menu li a .fa,
    .main-sidebar .sidebar-menu li a .fas {
        color: #ffffff !important;
    }

    .main-sidebar .sidebar-menu li a svg {
        color: #ffffff !important;
    }
</style>

<!-- RAPTOR SIDEBAR COLOURS START -->
<style>

    html body .main-sidebar .sidebar-menu.sidebar-menu li > a > i {
        color: var(--raptor-icon-colour, #ffffff) !important;
        background: var(--raptor-icon-bg, #263247) !important;
        border: 1px solid #ffffff18 !important;
        text-shadow: 0 0 8px #0004;
    }

    html body .main-sidebar .sidebar-menu.sidebar-menu li > a > i::before {
        color: var(--raptor-icon-colour, #ffffff) !important;
    }

    html body .main-sidebar .sidebar-menu.sidebar-menu li > a:hover > i,
    html body .main-sidebar .sidebar-menu.sidebar-menu li.active > a > i {
        filter: brightness(1.18);
    }

    html body .main-sidebar .sidebar-menu.sidebar-menu li > a > span {
        color: #ffffff !important;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+1 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #60a5fa;
        --raptor-icon-bg: #172e50;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+2 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #4ade80;
        --raptor-icon-bg: #153b28;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+3 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #fbbf24;
        --raptor-icon-bg: #493611;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+4 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #c4b5fd;
        --raptor-icon-bg: #35245c;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+5 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #fb923c;
        --raptor-icon-bg: #492a15;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+6 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #22d3ee;
        --raptor-icon-bg: #123b45;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+7 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #f472b6;
        --raptor-icon-bg: #48203b;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+8 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #2dd4bf;
        --raptor-icon-bg: #123d37;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+9 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #818cf8;
        --raptor-icon-bg: #292c55;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+10 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #f87171;
        --raptor-icon-bg: #481e25;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+11 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #e879f9;
        --raptor-icon-bg: #42204d;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+12 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #a3e635;
        --raptor-icon-bg: #303e17;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+13 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #fcd34d;
        --raptor-icon-bg: #443817;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+14 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #38bdf8;
        --raptor-icon-bg: #14394d;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+15 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #fdba74;
        --raptor-icon-bg: #50301c;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+16 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #86efac;
        --raptor-icon-bg: #17452d;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+17 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #f9a8d4;
        --raptor-icon-bg: #50253f;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+18 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #67e8f9;
        --raptor-icon-bg: #16454d;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+19 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #fca5a5;
        --raptor-icon-bg: #50252a;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+20 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #a5b4fc;
        --raptor-icon-bg: #30345c;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+21 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #d8b4fe;
        --raptor-icon-bg: #43265c;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+22 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #bef264;
        --raptor-icon-bg: #39491b;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+23 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #fde047;
        --raptor-icon-bg: #494016;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu > li:not(.header):nth-child(
        24n+24 of li:not(.header)
    ) > a > i {
        --raptor-icon-colour: #93c5fd;
        --raptor-icon-bg: #203c60;
    }
    

    html body .main-sidebar .sidebar-menu.sidebar-menu li > a > i:has(img) {
        background: #35245c !important;
    }

</style>
<!-- RAPTOR SIDEBAR COLOURS END -->
<style id="raptor-permanent-footer">html body #raptor-orange-footer,html body #raptor-orange-footer * {color:#ff8a24!important;}</style>
</head>
    <body class="hold-transition skin-blue fixed sidebar-mini raptor-studio">
        @yield('blueprint.cache')
        <div class="wrapper">
            <header class="main-header">
                <a href="{{ route('index') }}" class="logo">
                    <span>{{ config('app.name', 'Raptor Panel') }}</span>
                </a>
                <nav class="navbar navbar-static-top">
                    <a href="#" class="sidebar-toggle" id="raptor-menu-toggle" aria-controls="raptor-navigation" aria-expanded="false" role="button">
                        <span class="sr-only">Toggle navigation</span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                    </a>
                    <div class="navbar-custom-menu">
                        <ul class="nav navbar-nav">
                            <li class="user-menu">
                                <a href="{{ route('account') }}">
                                    <img src="/raptor/emblem.png" class="user-image" alt="User account" style="object-fit:contain">
                                    <span class="hidden-xs">{{ Auth::user()->name_first }} {{ Auth::user()->name_last }}</span>
                                </a>
                            </li>
                            @yield("blueprint.navigation")
                            <li>
                                <li><a href="{{ route('index') }}" data-toggle="tooltip" data-placement="bottom" title="Exit Admin Control"><i class="fa fa-server"></i></a></li>
                            </li>
                            <li>
                                <li><a href="{{ route('auth.logout') }}" id="logoutButton" data-toggle="tooltip" data-placement="bottom" title="Logout"><i class="fa fa-sign-out"></i></a></li>
                            </li>
                        </ul>
                    </div>
                </nav>
            </header>
            <aside class="main-sidebar" id="raptor-navigation" aria-label="Administration navigation">
<style>.raptor-nav-brand>div{min-width:0;overflow-wrap:anywhere}.raptor-nav-brand img{flex-shrink:0}.raptor-nav-brand [data-rd-brand-header]{display:block;font:inherit;letter-spacing:inherit}.raptor-nav-brand [data-rd-brand-slogan][hidden]{display:none!important}</style>
@php
$raptorSidebarBrand=app(\Pterodactyl\Services\Raptor\Designer::class)->profiles()['admin'] ?? [];
$raptorSidebarBrand += ['brand_header'=>'RAPTOR','brand_slogan'=>'POWER. PERFORMANCE. CONTROL.','brand_header_color'=>'#ffac57','brand_slogan_color'=>'#aaaaaa'];
@endphp
<div class="raptor-nav-brand"><img src="/raptor/emblem.png" alt=""><div><b data-rd-brand-header>{{ $raptorSidebarBrand['brand_header'] }}</b><span data-rd-brand-slogan @if($raptorSidebarBrand['brand_slogan']==='') hidden @endif>{{ $raptorSidebarBrand['brand_slogan'] }}</span></div></div>
                <section class="sidebar">
                    <ul class="sidebar-menu">
{{-- Raptor restricted staff navigation --}}
@if(!Auth::user()->root_admin)
@php
$staffPerms=app(\Pterodactyl\Services\Raptor\AdminRoles::class)->permissions(Auth::user());
$staffGroups=[
'RAPTOR OPERATIONS'=>['overview'=>['Overview','/admin','fa-home'],'health'=>['Panel Health','/admin/raptor/health','fa-heartbeat'],'backup_checks'=>['Backup Checks','/admin/raptor/backups','fa-shield'],'blueprint_report'=>['Blueprint Report','/admin/raptor/blueprint','fa-puzzle-piece'],'setup_wizard'=>['Setup Wizard','/admin/raptor/setup','fa-rocket']],
'MANAGEMENT'=>['databases'=>['Databases','/admin/databases','fa-database'],'locations'=>['Locations','/admin/locations','fa-globe'],'nodes'=>['Nodes','/admin/nodes','fa-sitemap'],'servers'=>['Servers','/admin/servers','fa-server']],
'BASIC ADMINISTRATION'=>['users'=>['Users','/admin/users','fa-users'],'branding'=>['Branding Studio','/admin/raptor/branding','fa-paint-brush']],
'RAPTOR SHOP MANAGEMENT'=>['shop_categories'=>['Shop Categories','/admin/raptor/shop/categories','fa-shopping-bag'],'shop_products'=>['Shop Games & Plans','/admin/raptor/shop/products','fa-shopping-bag'],'shop_coupons'=>['Discount Codes','/admin/raptor/shop/coupons','fa-ticket'],'shop_payments'=>['Shop Payments','/admin/raptor/shop/payments','fa-credit-card']],
'SERVICE MANAGEMENT'=>['mounts'=>['Mounts','/admin/mounts','fa-magic'],'nests'=>['Habitats','/admin/nests','fa-th-large']],
];
@endphp
@foreach($staffGroups as $group=>$items)
@php
$visibleItems=array_filter($items,fn($item,$section)=>in_array($section.':view',$staffPerms,true),ARRAY_FILTER_USE_BOTH);
@endphp
@if(count($visibleItems))
<li class="header">{{ $group }}</li>
@foreach($visibleItems as $section=>$item)
<li class="{{ ($section==='overview' ? Route::currentRouteName()==='admin.index' : request()->is(ltrim($item[1],'/'))) ? 'active' : '' }}"><a href="{{ url($item[1]) }}"><i class="fa {{ $item[2] }}"></i><span>{{ $item[0] }}</span></a></li>
@endforeach
@endif
@endforeach
@else

                        
<li class="header">RAPTOR OPERATIONS</li>
<li class="{{ Route::currentRouteName() !== 'admin.index' ?: 'active' }}">
                            <a href="{{ route('admin.index') }}">
                                <i class="fa fa-home"></i> <span>Overview</span>
                            </a>
                        </li>
<li class="{{ request()->routeIs('admin.raptor.health') ? 'active' : '' }}"><a href="{{ route('admin.raptor.health') }}"><i class="fa fa-heartbeat"></i> <span>Panel Health</span></a></li>
<li class="{{ request()->routeIs('admin.raptor.backups') ? 'active' : '' }}"><a href="{{ route('admin.raptor.backups') }}"><i class="fa fa-shield"></i> <span>Backup Checks</span></a></li>
<li class="{{ request()->routeIs('admin.raptor.blueprint') ? 'active' : '' }}"><a href="{{ route('admin.raptor.blueprint') }}"><i class="fa" style="display:inline-flex;align-items:center;justify-content:center;">
    <img src="{{ asset('raptor/blueprint-emblem.svg') }}"
         alt=""
         style="width:20px;height:20px;object-fit:contain;display:block;">
</i> <span>Blueprint Report</span></a></li>
<li class="{{ request()->routeIs('admin.raptor.setup') ? 'active' : '' }}"><a href="{{ route('admin.raptor.setup') }}"><i class="fa fa-rocket"></i> <span>Setup Wizard</span></a></li>
<li class="header">MANAGEMENT</li>

                        @yield("blueprint.sidenav")
                        <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.databases') ?: 'active' }}">
                            <a href="{{ route('admin.databases') }}">
                                <i class="fa fa-database"></i> <span>Databases</span>
                            </a>
                        </li>
                        <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.locations') ?: 'active' }}">
                            <a href="{{ route('admin.locations') }}">
                                <i class="fa fa-globe"></i> <span>Locations</span>
                            </a>
                        </li>
                        <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.nodes') ?: 'active' }}">
                            <a href="{{ route('admin.nodes') }}">
                                <i class="fa fa-sitemap"></i> <span>Nodes</span>
                            </a>
                        </li>
                        <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.servers') ?: 'active' }}">
                            <a href="{{ route('admin.servers') }}">
                                <i class="fa fa-server"></i> <span>Servers</span>
                            </a>
                        </li>
                        
                        
<li class="header">BASIC ADMINISTRATION</li>
<li><a href="{{ url('/admin/raptor/roles') }}"><i class="fa fa-lock"></i><span>Roles &amp; Permissions</span></a></li>

<li class="{{ ! starts_with(Route::currentRouteName(), 'admin.users') ?: 'active' }}">
                            <a href="{{ route('admin.users') }}">
                                <i class="fa fa-users"></i> <span>Users</span>
                            </a>
                        </li>
                        
                        <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.settings') ?: 'active' }}">
                            <a href="{{ route('admin.settings')}}">
                                <i class="fa fa-wrench"></i> <span>Settings</span>
                            </a>
                        </li>
                        <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.api') ?: 'active' }}">
                            <a href="{{ route('admin.api.index')}}">
                                <i class="fa fa-gamepad"></i> <span>Application API</span>
                            </a>
                        </li>
                        <li class="header">RAPTOR SHOP MANAGEMENT</li>
@foreach(['settings'=>'Shop Settings','categories'=>'Shop Categories','products'=>'Shop Games & Plans','coupons'=>'Discount Codes','payments'=>'Shop Payments','invoices'=>'Shop Invoices','email-templates'=>'Email Templates','customers'=>'Customer Credit & Bans'] as $shopKey=>$shopLabel)
<li class="{{ request()->is('admin/raptor/shop/'.$shopKey) ? 'active' : '' }}"><a href="{{ url('/admin/raptor/shop/'.$shopKey) }}"><i class="fa fa-shopping-bag"></i><span>{{ $shopLabel }}</span></a></li>
@endforeach


<li class="header">SERVICE MANAGEMENT</li>

                        <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.mounts') ?: 'active' }}">
                            <a href="{{ route('admin.mounts') }}">
                                <i class="fa fa-magic"></i> <span>Mounts</span>
                            </a>
                        </li>
                        <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.nests') ?: 'active' }}">
                            <a href="{{ route('admin.nests') }}">
                                <i class="fa fa-th-large"></i> <span>Habitats</span>
                            </a>
                        </li>
                    @foreach(['marketplace'=>['fa-cubes','Minecraft marketplace'],'branding'=>['fa-paint-brush','Branding studio'],'storage'=>['fa-cloud','Node storage'],'explorer'=>['fa-code','API explorer']] as $tool=>$info)
<li><a href="{{ url('/admin/raptor/'.$tool) }}"><i class="fa {{ $info[0] }}" style="color:#a78bfa"></i><span>{{ $info[1] }}</span></a></li>@endforeach

@endif
</ul>
                </section>
            </aside>
            <div class="content-wrapper">
<div class="raptor-page-bar"><span>WORKSPACE / ADMINISTRATION</span><strong>@yield('title')</strong></div>
                <section class="content-header">
                    @yield('blueprint.introduction')
                    @yield('content-header')
                </section>
                <section class="content">
                    <div class="row">
                        <div class="col-xs-12">
                            @if (count($errors) > 0)
                                <div class="alert alert-danger">
                                    There was an error validating the data provided.<br><br>
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @foreach (Alert::getMessages() as $type => $messages)
                                @foreach ($messages as $message)
                                    <div class="alert alert-{{ $type }} alert-dismissable" role="alert">
                                        {{ $message }}
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                    @if(session('raptor_notice'))<div class="alert alert-info">{{ session('raptor_notice') }}</div>@endif
                    @yield('content')
                </section>
            </div>
            <footer id="raptor-orange-footer" class="main-footer" style="color:#ff8a24!important;">
                <div class="pull-right small text-gray" style="margin-right:10px;margin-top:-7px;color:#ff8a24!important;">
                    <strong style="color:#ff8a24!important;"><i class="fa fa-fw {{ $appIsGit ? 'fa-git-square' : 'fa-code-fork' }}" style="color:#ff8a24!important;"></i></strong> @php
$raptorInstalledRelease = json_decode(@file_get_contents(base_path('raptor-release.json')) ?: '{}', true) ?: [];
@endphp
<span title="Installed Raptor release" style="color:#ff8a24!important;">{{ $raptorInstalledRelease['name'] ?? ('Raptor — upstream '.$appVersion) }}</span><br />
                    <strong style="color:#ff8a24!important;"><i class="fa fa-fw fa-clock-o" style="color:#ff8a24!important;"></i></strong> {{ round(microtime(true) - LARAVEL_START, 3) }}s
                </div>
                <a href="https://www.raptorcp.dev/" target="_blank" rel="noopener noreferrer" style="color:#ff8a24!important;">&copy; {{ date('Y') }} Raptor Panel. All rights reserved.</a>
                <div class="small" style="margin-top:5px;color:#ff8a24!important;">Extension framework: <a href="https://blueprint.zip/" target="_blank" rel="noopener noreferrer" style="color:#ff8a24!important;">Blueprint Framework</a> &copy; 2023–{{ date('Y') }}, Emma (<a href="https://prpl.wtf/" target="_blank" rel="noopener noreferrer" style="color:#ff8a24!important;">prpl.wtf</a>) and contributors. Independent of Raptor Panel.</div>
            </footer>
        </div>
        @section('footer-scripts')
            <script src="/js/keyboard.polyfill.js" type="application/javascript"></script>
            <script>keyboardeventKeyPolyfill.polyfill();</script>

            {!! Theme::js('vendor/jquery/jquery.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/sweetalert/sweetalert.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/bootstrap/bootstrap.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/slimscroll/jquery.slimscroll.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/adminlte/app.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/bootstrap-notify/bootstrap-notify.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/select2/select2.full.min.js?t={cache-version}') !!}
            {!! Theme::js('js/admin/functions.js?t={cache-version}') !!}
            <script src="/js/autocomplete.js" type="application/javascript"></script>

            @if(Auth::user()->root_admin)
                <script>
                    $('#logoutButton').on('click', function (event) {
                        event.preventDefault();

                        var that = this;
                        swal({
                            title: 'Do you want to log out?',
                            type: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d9534f',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Log out'
                        }, function () {
                             $.ajax({
                                type: 'POST',
                                url: '{{ route('auth.logout') }}',
                                data: {
                                    _token: '{{ csrf_token() }}'
                                },complete: function () {
                                    window.location.href = '{{route('auth.login')}}';
                                }
                        });
                    });
                });
                </script>
            @endif

            <script>
                $(function () {
                    $('[data-toggle="tooltip"]').tooltip();
                })
            </script>
        @show
        @yield('blueprint.wrappers')
    <script src="/raptor/command-layout.js?v=2" defer></script>
</body>
</html>
