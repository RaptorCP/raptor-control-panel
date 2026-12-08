@include('blueprint.dashboard.dashboard')
@yield('blueprint.lib')

<!DOCTYPE html>
<html>
    <head>
        <title>{{ config('app.name', 'Raptor Panel') }}</title>
        <meta name="raptor-panel-name" content="{{ config('app.name', 'Raptor Panel') }}">
        <meta name="raptor-dashboard-hero-eyebrow" content="{{ config('raptor.dashboard.hero.eyebrow', 'Raptor Command Centre') }}">
        <meta name="raptor-dashboard-hero-title" content="{{ config('raptor.dashboard.hero.title', 'Your servers. Your world.') }}">
        <meta name="raptor-dashboard-hero-description" content="{{ config('raptor.dashboard.hero.description', 'Launch, manage and monitor your game servers from one place.') }}">

        @yield('head')

        @php($raptorFaviconUrl = \Pterodactyl\Services\Raptor\Favicon::url())
        @section('meta')
            <meta charset="utf-8">
            <meta http-equiv="X-UA-Compatible" content="IE=edge">
            <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
            <meta name="csrf-token" content="{{ csrf_token() }}">
            <meta name="robots" content="noindex">
            <link rel="apple-touch-icon" sizes="180x180" href="{{ $raptorFaviconUrl }}">
            <link rel="icon" type="image/png" href="{{ $raptorFaviconUrl }}" sizes="32x32">
            <link rel="icon" type="image/png" href="{{ $raptorFaviconUrl }}" sizes="16x16">
            <link rel="manifest" href="/favicons/manifest.json">
            
            <link rel="shortcut icon" href="{{ $raptorFaviconUrl }}">
            <meta name="msapplication-config" content="/favicons/browserconfig.xml">
            <meta name="theme-color" content="#17191d">
        @show

        @section('user-data')
            @if(!is_null(Auth::user()))
                <script>
                    window.PterodactylUser = {!! json_encode(Auth::user()->toVueObject()) !!};
                </script>
            @endif
            @if(!empty($siteConfiguration))
                <script>
                    window.SiteConfiguration = {!! json_encode($siteConfiguration) !!};
                </script>
            @endif
        @show

        @yield('assets')

        @include('layouts.scripts')
        <link rel="stylesheet" href="/raptor/brand.css?v=0.2.0">
    @include('partials.raptor-branding')
<link rel="stylesheet" href="/raptor/rc4-refinements.css?v=20261208">
</head>
    <body class="{{ $css['body'] ?? 'bg-neutral-50' }}">
        @section('content')
            @yield('above-container')
            @yield('container')
            @yield('below-container')

            @yield('blueprint.wrappers')
        @show
        @section('scripts')
            {!! $asset->js('main.js') !!}
        @show
    </body>
</html>
