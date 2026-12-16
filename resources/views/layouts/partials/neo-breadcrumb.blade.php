@php
    $pageTitle = request()->routeIs('dashboard') ? 'Dasbor' : trim($__env->yieldContent('title', 'Neo-Transcript FHUP'));
    $masterKey = request()->route('master');
    $isMasterAction = $masterKey && request()->routeIs('master.create', 'master.edit');
@endphp

<nav aria-label="Breadcrumb" class="neo-breadcrumb">
    <ol>
        @unless (request()->routeIs('dashboard'))
            <li class="neo-crumb-ancestor"><a href="{{ route('dashboard') }}">Dasbor</a></li>
            <li class="neo-crumb-separator" aria-hidden="true"><i class="bi bi-chevron-right"></i></li>
        @endunless
        @if (request()->routeIs('master.*'))
            <li class="neo-crumb-ancestor">Master Data</li>
            <li class="neo-crumb-separator" aria-hidden="true"><i class="bi bi-chevron-right"></i></li>
        @endif
        @if ($isMasterAction)
            <li class="neo-crumb-ancestor"><a href="{{ route('master.index', $masterKey) }}">{{ $pageTitle }}</a></li>
            <li class="neo-crumb-separator" aria-hidden="true"><i class="bi bi-chevron-right"></i></li>
            <li aria-current="page">{{ request()->routeIs('master.create') ? 'Tambah '.$pageTitle : 'Edit '.$pageTitle }}</li>
        @else
            <li aria-current="page">{{ $pageTitle }}</li>
        @endif
    </ol>
</nav>
