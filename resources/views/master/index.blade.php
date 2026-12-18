@extends('layouts.app')
@section('title', $definition['title'])

@section('content')
    <div class="container-fluid py-4">
        @include('master.alerts')

        <div class="page-head">
            <div><h1>{{ $definition['title'] }}</h1>
                <p>{{ number_format($records->total(),0,',','.') }} data {{ filled($filters['q'] ?? null) || filled($filters['prodi'] ?? null) ? 'sesuai filter' : 'tersedia' }}</p>
            </div>
            @if ($canWrite)
                <a class="btn btn-primary" href="{{ route('master.create', $master) }}"><i class="bi bi-plus-lg"></i>Tambah data</a>
            @endif
        </div>

        @if ($definition['excel'] ?? false)
            <details class="card mb-3" @if ($errors->has('excel') || $errors->has('kurikulum') || $errors->has('prodi')) open @endif>
                <summary class="card-header fw-semibold"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Impor Excel</summary>
                <div class="card-body">
                    <p>Unduh templat, isi baris data, lalu pilih prodi tujuan. Simpan NIM, NIK, dan kode sebagai teks agar angka nol di depan tetap utuh. Impor menambahkan data baru. Jika ada baris yang gagal, seluruh file dibatalkan.</p>
                    <a class="btn btn-outline-secondary mb-3" href="{{ route('master.template', $master) }}">Unduh templat .xlsx</a>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('master.import', $master) }}" class="row g-3 align-items-end">
                        @csrf
                        <div class="col-md">
                            <label for="import-prodi" class="form-label">Prodi tujuan</label>
                            <select id="import-prodi" class="form-select" name="prodi" required>
                                <option value="">Pilih prodi</option>
                                @include('master.program-options', ['selected' => old('prodi', $filters['prodi'] ?? null)])
                            </select>
                        </div>
                        @if ($master === 'matakuliah')
                            <div class="col-md">
                                <label for="import-kurikulum" class="form-label">Tahun kurikulum tujuan</label>
                                <input id="import-kurikulum" class="form-control" name="kurikulum" value="{{ old('kurikulum') }}" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" required>
                            </div>
                        @endif
                        <div class="col-md">
                            <label for="excel" class="form-label">File Excel</label>
                            <input id="excel" type="file" name="excel" class="form-control" accept=".xlsx" required>
                        </div>
                        <div class="col-md-auto"><button class="btn btn-primary" type="submit">Impor</button></div>
                    </form>
                </div>
            </details>
        @endif

        <div class="card">
            <form class="card-body row g-3 align-items-end" action="{{ route('master.index', $master) }}" method="GET">
                <div class="col-md">
                    <label for="q" class="form-label">Pencarian</label>
                    <input class="form-control" type="search" name="q" id="q" value="{{ $filters['q'] ?? '' }}" maxlength="100">
                </div>
                @if (isset($definition['prodi']))
                    <div class="col-md">
                        <label for="prodi" class="form-label">Program studi</label>
                        <select class="form-select" name="prodi" id="prodi">
                            <option value="">Semua prodi yang dapat diakses</option>
                            @include('master.program-options', ['selected' => $filters['prodi'] ?? null])
                        </select>
                    </div>
                @endif
                <div class="col-md-auto"><button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i>Tampilkan</button></div>
            </form>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            @foreach ($definition['columns'] as $column)
                                <th scope="col">{{ $definition['column_labels'][$column] ?? $definition['fields'][$column][0] ?? 'Prodi' }}</th>
                            @endforeach
                            @if ($canWrite)<th scope="col">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $row)
                            <tr>
                                @foreach ($definition['columns'] as $column)
                                    @php($value = $row->{$column})
                                    <td>
                                        @if ($column === ($definition['prodi'] ?? null))
                                            {{ $value !== null && $value !== '' ? ($programs->get($definition['legacy_names'][$value] ?? $value)?->label ?? ($value.' · Prodi tidak terdaftar')) : 'Belum dipetakan' }}
                                        @elseif (is_array($definition['fields'][$column][2] ?? null))
                                            {{ $definition['fields'][$column][2][$value] ?? '—' }}
                                        @else
                                            {{ $value !== null && $value !== '' ? $value : '—' }}
                                        @endif
                                    </td>
                                @endforeach
                                @if ($canWrite)
                                    <td><a class="btn btn-sm btn-outline-secondary" href="{{ route('master.edit', [$master, $row->{$definition['key']}]) }}"><i class="bi bi-pencil"></i>Edit</a></td>
                                @endif
                            </tr>
                        @empty
                            <tr><td class="text-center text-body-secondary py-4" colspan="{{ count($definition['columns']) + (int) $canWrite }}">Belum ada data yang sesuai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($records->hasPages())
                <div class="card-footer">{{ $records->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </div>
@endsection
