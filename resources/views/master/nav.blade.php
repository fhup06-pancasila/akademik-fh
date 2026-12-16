<nav class="mb-4" aria-label="Menu master data">
    <div class="d-flex flex-wrap gap-2">
        @foreach (config('academic-master') as $key => $entry)
            <a href="{{ route('master.index', $key) }}" @class(['btn btn-sm', 'btn-primary' => ($master ?? null) === $key, 'btn-outline-secondary' => ($master ?? null) !== $key]) @if (($master ?? null) === $key) aria-current="page" @endif>
                {{ $entry['title'] }}
            </a>
        @endforeach
        @if (auth()->user()->akademik_role === 'kabag')
            <a href="{{ route('master.access.index') }}" @class(['btn btn-sm', 'btn-primary' => request()->routeIs('master.access.*'), 'btn-outline-secondary' => ! request()->routeIs('master.access.*')])>Akses Prodi</a>
        @endif
    </div>
</nav>
