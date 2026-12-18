@php
    $activeMaster = request()->route('master');
    $accessActive = request()->routeIs('master.access.*');
    $masterOpen = $activeMaster !== null || $accessActive;
@endphp

<nav class="neo-nav" aria-label="Navigasi utama">
    <ul class="neo-nav-list">
        <li>
            <a href="{{ route('dashboard') }}" title="Dasbor" @class(['neo-nav-link', 'is-active' => request()->routeIs('dashboard')])
               @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <i class="bi bi-house" aria-hidden="true"></i>
                <span class="neo-nav-label">Dasbor</span>
            </a>
        </li>
        <li>
            <details class="neo-nav-group" @if ($masterOpen) open @endif>
                <summary title="Master Data" @class(['neo-nav-link neo-nav-summary', 'is-active' => $masterOpen])>
                    <i class="bi bi-folder" aria-hidden="true"></i>
                    <span class="neo-nav-label">Master Data</span>
                    <i class="bi bi-chevron-down neo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <ul class="neo-tree">
                    @foreach (config('academic-master') as $key => $entry)
                        <li>
                            <a href="{{ route('master.index', $key) }}" @class(['neo-tree-link', 'is-active' => $activeMaster === $key])
                               @if ($activeMaster === $key) aria-current="{{ request()->routeIs('master.index') ? 'page' : 'location' }}" @endif>
                                {{ $entry['title'] }}
                            </a>
                        </li>
                    @endforeach
                    @if (auth()->user()->akademik_role === 'kabag')
                        <li class="neo-access-item">
                            <a href="{{ route('master.access.index') }}" @class(['neo-tree-link', 'is-active' => $accessActive])
                               @if ($accessActive) aria-current="page" @endif>
                                Akses Prodi
                            </a>
                        </li>
                    @endif
                </ul>
            </details>
        </li>
        <li>
            <details class="neo-nav-group" @if(request()->routeIs('khs.*')) open @endif>
                <summary title="Kartu Hasil Studi" @class(['neo-nav-link neo-nav-summary', 'is-active' => request()->routeIs('khs.*')])>
                    <i class="bi bi-journal-check" aria-hidden="true"></i>
                    <span class="neo-nav-label">Kartu Hasil Studi</span>
                    <i class="bi bi-chevron-down neo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <ul class="neo-tree">
                    @foreach (['index' => 'KHS Mahasiswa', 'analysis' => 'Analisis Kelulusan', 'log' => 'Log KHS'] as $page => $label)
                        @php($current = request()->routeIs('khs.'.$page) || ($page === 'index' && request()->routeIs('khs.show')))
                        <li><a href="{{ route('khs.'.$page) }}" @class(['neo-tree-link', 'is-active' => $current])
                            @if($current) aria-current="page" @endif>{{ $label }}</a></li>
                    @endforeach
                </ul>
            </details>
        </li>
    </ul>
</nav>
