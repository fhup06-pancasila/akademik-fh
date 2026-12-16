<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Neo-Transcript FHUP, Sistem Informasi Transkrip Akademik">
    <meta name="theme-color" content="#B91C1C">
    <title>{{ request()->routeIs('dashboard') ? 'Dasbor' : trim($__env->yieldContent('title', 'Akademik')) }} · Neo-Transcript FHUP</title>
    <link rel="icon" href="{{ asset('brand/neo-transcript-mark.svg') }}" type="image/svg+xml">
    <script>
        try {
            if (localStorage.getItem('neo-transcript-sidebar') === 'collapsed') {
                document.documentElement.dataset.neoSidebar = 'collapsed';
            }
        } catch {}
    </script>
    <link rel="stylesheet" href="{{ asset('build/metis/assets/main-Kuf3cpUe.css') }}">
    <link rel="stylesheet" href="{{ asset('css/neo-transcript-shell.css') }}">
    <style>
        .academic-hero{background:linear-gradient(120deg,#172554,#1d4ed8 58%,#0ea5e9);border:0;overflow:hidden;position:relative}
        .academic-hero:after{content:"";position:absolute;width:230px;height:230px;border:45px solid rgba(255,255,255,.08);border-radius:50%;right:-55px;top:-85px}
        .table>tbody>tr:last-child>td{border-bottom:0}.avatar-initial{width:38px;height:38px;display:grid;place-items:center;border-radius:50%;font-weight:700;background:#dbeafe;color:#1d4ed8}
        [data-bs-theme="dark"] .academic-hero{background:linear-gradient(120deg,#020617,#172554 60%,#075985)}
    </style>
</head>
<body data-page="dashboard">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>
    <div class="neo-shell">
        @include('layouts.partials.neo-sidebar')
        <div class="neo-overlay" aria-hidden="true"></div>
        <div class="neo-main">
            @include('layouts.partials.neo-topbar')
            <main id="main-content" class="neo-content" tabindex="-1">@yield('content')</main>
            <footer class="neo-footer">&copy; {{ date('Y') }} Fakultas Hukum Universitas Pancasila</footer>
        </div>
    </div>
    <script type="module" src="{{ asset('build/metis/assets/main-BqKkk_Lj.js') }}"></script>
    <script type="module" src="{{ asset('build/metis/assets/rolldown-runtime-hePW80VL.js') }}"></script>
    <script type="module" src="{{ asset('build/metis/assets/vendor-ui-Be8JR3ju.js') }}"></script>
    <script type="module" src="{{ asset('build/metis/assets/vendor-bootstrap-Dj44xPS1.js') }}"></script>
    <script type="module" src="{{ asset('build/metis/assets/vendor-charts-_UPf9h_O.js') }}"></script>
    <script type="module" src="{{ asset('build/metis/assets/main-1Eks1J0_.js') }}"></script>
    <script type="module" src="{{ asset('js/neo-transcript-shell.js') }}"></script>
    @stack('scripts')
</body>
</html>
