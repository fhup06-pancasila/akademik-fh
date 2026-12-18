@extends('layouts.app')
@section('title','KHS Mahasiswa')
@section('content')
<div class="page-head"><div><h1>KHS Mahasiswa</h1><p>Cari mahasiswa untuk melihat, memperbarui, atau mencetak hasil studi.</p></div></div>
@include('khs.filters',['hint'=>'NIM atau nama mahasiswa'])
<div class="card">
    <div class="card-header">{{ number_format($rows->total(),0,',','.') }} mahasiswa</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Mahasiswa</th><th>Program studi</th><th>Masuk</th><th>Kurikulum</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><strong>{{ $row->nama_mhs }}</strong><br><small>{{ $row->nim }}</small></td>
                    <td>{{ $programs->get($row->prodi_id)->label }}</td>
                    <td>{{ $row->tamasuk ?: '—' }}</td><td>{{ $row->thnkurikulum ?: '—' }}</td>
                    <td><a class="btn btn-outline-primary btn-sm text-nowrap" href="{{ route('khs.show',$row->id) }}">Buka KHS <i class="bi bi-arrow-right"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="5">Mahasiswa tidak ditemukan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($rows->hasPages())<div class="card-footer">{{ $rows->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
