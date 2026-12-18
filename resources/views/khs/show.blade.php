@extends('layouts.app')
@section('title','Kartu Hasil Studi')
@section('content')
@include('khs.print')
<a href="{{ route('khs.index') }}" class="d-print-none">← KHS Mahasiswa</a>
<h1 class="h3 mt-2">Kartu Hasil Studi</h1>
<div class="card card-body my-3">
    <h2 class="h5">{{ $student->nama_mhs }} · {{ $student->nim }}</h2>
    <div>{{ $programs->get($student->prodi_id)->label }} · Masuk {{ $student->tamasuk ?: '—' }} · Kurikulum {{ $student->thnkurikulum ?: '—' }}</div>
</div>
@include('master.alerts')
<div class="d-print-none">
    <form class="d-flex align-items-center gap-2 mb-3" method="get">
        <select name="periode" class="form-select w-auto" aria-label="Periode KHS">
            <option value="">Semua semester</option>
            @foreach($periods as $period)
                <option value="{{ $period }}" @selected(request('periode') == $period)>{{ $period }} {{ $terms->get($period)?->semester }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary">Tampilkan</button>
    </form>
    @include('khs.form')
    <p class="small text-body-secondary">IPS memakai nilai aktif terbaik per kode mata kuliah setiap semester. Baris nonaktif dan nilai yang tidak dihitung tidak ikut dicetak.</p>
</div>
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
                            <td>{{ $row->sks }}</td><td><strong>{{ $row->n_huruf ?: '—' }}</strong></td>
                            <td>{{ $row->nbobot ?? '—' }}</td><td>{{ $row->mutumk ?? '—' }}</td>
                            <td class="d-print-none">
                                <form method="post" class="d-flex gap-2" action="{{ route('khs.toggle',[$student->id,$row->id]) }}" onsubmit="return confirm('Ubah status nilai ini? Total SKS dan IPS akan dihitung ulang.')">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="version" value="{{ hash('sha256',json_encode($row)) }}">
                                    <input type="hidden" name="aktif_khs" value="{{ $row->aktif_khs ? 0 : 1 }}">
                                    <a href="{{ route('khs.show',['student'=>$student->id,'edit'=>$row->id,'periode'=>$period]) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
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
    <div class="card card-body">Belum ada nilai untuk periode ini.</div>
@endforelse
@endsection
