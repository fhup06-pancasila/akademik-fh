@extends('layouts.app')
@section('title','Analisis Kelulusan')
@section('content')
@include('khs.print')
<h1 class="h3">Analisis Kelulusan</h1>
<p>{{ $terms->get($period)?->tahunakad }} {{ $terms->get($period)?->semester }} · {{ $programs->get(request('prodi'))?->label ?? 'Semua prodi yang diizinkan' }}</p>
@include('khs.filters',['hint'=>'Kode atau nama mata kuliah'])
<div class="card card-body mb-3">
    <strong>{{ $summary->count() }} mata kuliah · {{ $atRisk }} di bawah 70% kelulusan</strong>
    <span class="small">Ringkasan seluruh periode terpilih memakai nilai reguler aktif terbaik per mahasiswa dan kode mata kuliah. Bobot di atas 1,00 dinyatakan lulus. Nilai kosong atau bobot yang tidak sesuai huruf dikecualikan. Kode 10012001–10012009 dan HUK10100 dikecualikan.</span>
</div>
@isset($detail)
    <section class="card mb-3">
        <h2 class="card-header h5">{{ request('mk') }} · {{ $detail->first()?->nama_mk }}</h2>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>NIM</th><th>Nama mahasiswa</th><th>Prodi</th><th>Bobot</th><th>Hasil</th></tr></thead>
                <tbody>
                    @forelse($detail as $item)
                        <tr><td>{{ $item->nim }}</td>
                            <td><a href="{{ route('khs.show',['student'=>$item->id,'periode'=>$period]) }}">{{ $item->nama_mhs }}</a></td>
                            <td>{{ $item->prodi_id }}</td><td>{{ $item->bobot }}</td><td>{{ $item->bobot > 1 ? 'Lulus' : 'Tidak lulus' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Tidak ada nilai yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <a class="card-footer d-print-none" href="{{ request()->fullUrlWithoutQuery('mk') }}">Tutup rincian</a>
    </section>
@endisset
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Mata kuliah</th><th>Peserta</th><th>Lulus</th><th>Tidak lulus</th><th>Kelulusan</th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><a href="{{ request()->fullUrlWithQuery(['mk'=>$row->kd_mk,'periode'=>$period]) }}">{{ $row->kd_mk }} · {{ $row->nama_mk }}</a></td>
                    <td>{{ $row->total }}</td><td>{{ $row->lulus }}</td><td>{{ $row->total-$row->lulus }}</td>
                    <td>{{ number_format($row->rate,1,',','.') }}%
                        <div class="progress" style="height:6px"><div class="progress-bar {{ $row->rate < 70 ? 'bg-danger' : 'bg-success' }}" style="width:{{ $row->rate }}%"></div></div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada hasil untuk filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
