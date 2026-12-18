@extends('layouts.app')
@section('title','Log KHS')
@section('content')
<div class="page-head"><div><h1>Log KHS</h1>
<p>{{ $history ? 'Riwayat perubahan sejak log diaktifkan. Data lama hanya menampilkan pembaruan terakhir.' : 'Hanya pembaruan terakhir setiap nilai yang ditampilkan.' }}</p></div></div>
@include('khs.filters',['hint'=>'NIM, nama, atau mata kuliah'])
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Waktu</th><th>Mahasiswa</th><th>Periode</th><th>Mata kuliah</th><th>Aksi</th><th>Nilai · Jenis</th><th>Petugas</th></tr></thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row->waktu ?? '—' }}</td>
                        <td><a href="{{ route('khs.show',$row->id) }}">{{ $row->nama_mhs }}</a><br>{{ $row->nim }}</td>
                        <td>{{ $row->thakad_id }}</td><td>{{ $row->kd_mk }} · {{ $row->nama_mk }}</td>
                        <td><span class="grade">{{ $row->aksi ?? 'Data lama' }}</span></td>
                        <td>@if(isset($row->sebelum)){{ $row->sebelum }} · {{ $row->jenis_lama }} → @endif{{ $row->nilai }} {{ isset($row->jenis_baru) ? '· '.$row->jenis_baru : '' }}</td>
                        <td>{{ $row->petugas }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada perubahan yang tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($rows->hasPages())<div class="card-footer">{{ $rows->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
