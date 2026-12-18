@extends('layouts.app')
@section('title','Dasbor')
@section('content')
<section class="identity">
    <h2>Selamat datang, {{ auth()->user()->name }}</h2>
    <div class="student-id">Fakultas Hukum · Universitas Pancasila</div>
</section>
<h1>Layanan akademik</h1>
<div class="shortcut-grid">
    @foreach(['index'=>['file-text','KHS Mahasiswa','Lihat dan kelola nilai semester'], 'analysis'=>['graph-up','Analisis Kelulusan','Tinjau hasil per mata kuliah'], 'log'=>['clock-history','Log KHS','Telusuri perubahan nilai']] as $key=>[$icon,$title,$text])
        <a class="shortcut" href="{{ route('khs.'.$key) }}"><i class="bi bi-{{ $icon }}"></i><span>{{ $title }}<small>{{ $text }}</small></span><i class="bi bi-arrow-right"></i></a>
    @endforeach
</div>
<h2>Master Data</h2>
<div class="shortcut-grid">
    @foreach(config('academic-master') as $key=>$item)
        <a class="shortcut" href="{{ route('master.index',$key) }}">
            <i class="bi bi-{{ ['mahasiswa'=>'people','dosen'=>'person','matakuliah'=>'book','tahun-akademik'=>'calendar3','peminatan'=>'star','predikat-kelulusan'=>'award','atribut-transkrip'=>'file-earmark-text'][$key] ?? 'grid' }}"></i>
            {{ $item['title'] }}<i class="bi bi-chevron-right"></i>
        </a>
    @endforeach
    @if(auth()->user()->akademik_role === 'kabag')
        <a class="shortcut" href="{{ route('master.access.index') }}"><i class="bi bi-shield-lock"></i>Akses Prodi<i class="bi bi-chevron-right"></i></a>
    @endif
</div>
@endsection
