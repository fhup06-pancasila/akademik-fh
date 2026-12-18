@extends('layouts.app')
@section('title','Kartu Hasil Studi')
@section('content')
@php
    $program = $programs->get($student->prodi_id);
    $initials = collect(preg_split('/\s+/', trim($student->nama_mhs)))->take(2)->map(fn($word) => mb_substr($word,0,1))->implode('');
@endphp
<div class="page-head">
    <div class="page-title">
        <a class="back-link d-print-none" href="{{ route('khs.index') }}" aria-label="Kembali ke KHS Mahasiswa"><i class="bi bi-arrow-left"></i></a>
        <h1>Kartu Hasil Studi</h1>
    </div>
    @include('khs.print')
</div>
<section class="identity">
    <div class="student-name">
        <span class="monogram d-print-none">{{ mb_strtoupper($initials) }}</span>
        <div><h2>{{ $student->nama_mhs }}</h2><span class="student-id">NIM {{ $student->nim }}</span></div>
    </div>
    <dl class="student-data">
        <div><dt>Program studi</dt><dd>{{ $program->name }} <span>({{ $program->id }})</span></dd></div>
        <div><dt>Kelas</dt><dd>{{ $program->class_label }}</dd></div>
        <div><dt>Periode masuk</dt><dd>{{ $student->tamasuk ?: '—' }}</dd></div>
        <div><dt>Kurikulum</dt><dd>{{ $student->thnkurikulum ?: '—' }}</dd></div>
    </dl>
</section>
@php
    $editError = $errors->any() && old('edit_id');
    $adding = $errors->any() && !$editError && !$errors->has('version');
@endphp
@if(!$editError)
    @include('master.alerts')
@endif
<div class="grade-tools d-print-none">
    <h2><i class="bi bi-file-text"></i> Nilai semester</h2>
    <form method="get">
        <select name="periode" class="form-select" aria-label="Periode KHS" onchange="this.form.requestSubmit()">
            <option value="">Semua semester</option>
            @foreach($periods as $period)
                <option value="{{ $period }}" @selected(request('periode') == $period)>{{ $period }} {{ $terms->get($period)?->semester }}</option>
            @endforeach
        </select>
        <noscript><button class="btn btn-outline-primary">Tampilkan</button></noscript>
    </form>
    <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#grade-form" aria-controls="grade-form" aria-expanded="{{ $adding ? 'true' : 'false' }}"><i class="bi bi-plus-lg"></i>Tambah nilai</button>
</div>
@include('khs.form')
@forelse($groups as $period => $group)
    @php($term = $terms->get($period))
    <section @class(['card mb-4','d-print-none'=>$group['best']->isEmpty()])>
        <h2 class="card-header h5">{{ $term?->tahunakad }} {{ $term?->semester }} · {{ $period }}</h2>
        @if($group['incomplete'])
            <p class="mx-3 mt-3 mb-0 fw-semibold text-danger">IPS belum dapat dipastikan. Periksa kode mata kuliah, SKS, nilai huruf, bobot, dan mutu semester ini.</p>
        @endif
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Kode</th><th>Mata kuliah</th><th>Jenis</th><th>SKS</th><th>Nilai</th><th>Bobot</th><th>Mutu</th><th class="d-print-none">Aksi</th></tr></thead>
                <tbody>
                    @foreach($group['items'] as $row)
                        @php($counted = $group['best']->containsStrict($row))
                        <tr @class(['d-print-none table-secondary'=>!$counted])>
                            <td>{{ $row->kd_mk }}</td>
                            <td>{{ $row->nama_mk }}
                                @unless($counted)<span class="badge text-bg-secondary">{{ $row->aktif_khs ? 'Tidak dihitung' : 'Nonaktif' }}</span>@endunless
                            </td>
                            <td>{{ $types[$row->status_nilai] ?? '—' }}</td>
                            <td>{{ $row->sks }}</td><td><strong @class(['grade', 'fail'=> $row->nbobot <= 1])>{{ $row->n_huruf ?: '—' }}</strong></td>
                            <td>{{ $row->nbobot ?? '—' }}</td><td>{{ $row->mutumk ?? '—' }}</td>
                            <td class="d-print-none">
                                <form method="post" class="d-flex gap-2" action="{{ route('khs.toggle',[$student->id,$row->id]) }}" onsubmit="return confirm('Ubah status nilai ini? Total SKS dan IPS akan dihitung ulang.')">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="version" value="{{ hash('sha256',json_encode($row)) }}">
                                    <input type="hidden" name="aktif_khs" value="{{ $row->aktif_khs ? 0 : 1 }}">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" aria-haspopup="dialog"
                                        aria-controls="edit-grade" aria-label="Edit nilai {{ $row->nama_mk }}"
                                        data-grade-id="{{ $row->id }}" data-action="{{ route('khs.update',[$student->id,$row->id]) }}"
                                        data-course="{{ $row->kd_mk }} · {{ $row->nama_mk }}" data-term="{{ $row->thakad_id }}"
                                        data-credits="{{ $row->sks }}" data-letter="{{ $row->n_huruf }}" data-type="{{ $row->status_nilai }}">
                                        <i class="bi bi-pencil"></i>Edit
                                    </button>
                                    <button class="btn btn-sm {{ $row->aktif_khs ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $row->aktif_khs ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr class="fw-bold"><td colspan="3">Total semester</td><td>{{ $group['sks'] }}</td><td colspan="2">IPS {{ $group['ips'] }}</td><td>{{ number_format($group['points'],2,',','.') }}</td><td class="d-print-none"></td></tr></tfoot>
            </table>
        </div>
    </section>
@empty
    <div class="card blank-state">
        <img src="{{ asset('brand/grade-sheet.svg') }}" width="142" height="103" alt="" class="d-print-none">
        <h2>Belum ada nilai</h2>
        <p>{{ $periods->isEmpty() ? 'Tambahkan nilai pertama untuk melihat hasil studi mahasiswa ini.' : 'Belum ada nilai untuk periode ini.' }}</p>
    </div>
@endforelse
<p class="note d-print-none"><i class="bi bi-info-circle"></i> IPS menggunakan nilai aktif terbaik untuk setiap mata kuliah per semester. Hanya nilai yang dihitung yang ikut dicetak.</p>
@include('khs.edit-modal')
@endsection
