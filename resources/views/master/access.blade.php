@extends('layouts.app')
@section('title', 'Akses Prodi')

@section('content')
    <div class="container-fluid py-4">
        @include('master.nav')
        @include('master.alerts')
        <h1 class="h3">Akses Prodi</h1>
        <p>Pilih prodi yang boleh dikelola tiap akun. Akun tanpa penugasan prodi belum dapat membuka master data.</p>

        <div class="row g-3">
            @forelse ($staff as $person)
                <div class="col-md-6 col-xl-4">
                    <form method="POST" action="{{ route('master.access.update', $person->getKey()) }}" class="card h-100">
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <fieldset>
                                <legend class="h6 mb-0">{{ $person->name }}</legend>
                                <p class="text-body-secondary small mb-3">{{ ucfirst($person->akademik_role) }} · {{ $person->email }}</p>
                                @php($assigned = ($assignments->get($person->getKey()) ?? collect())->pluck('prodi_id')->all())
                                @foreach ($programs as $program)
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="prodi[]" value="{{ $program->id }}" @checked(in_array($program->id, $assigned, true))>
                                        <span class="form-check-label">{{ $program->id }}{{ $program->nmprodi ? ' · '.$program->nmprodi : '' }}{{ $program->jenjang ? ' · '.$program->jenjang : '' }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                        </div>
                        <div class="card-footer"><button class="btn btn-primary btn-sm" type="submit">Simpan akses</button></div>
                    </form>
                </div>
            @empty
                <div class="col"><p class="alert alert-light">Belum ada akun Staff atau Kasubag aktif.</p></div>
            @endforelse
        </div>
        <div class="mt-3">{{ $staff->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection
