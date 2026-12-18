@extends('layouts.app')
@section('title', $definition['title'])

@section('content')
    <div class="container-fluid py-4">
        @include('master.alerts')
        <div class="page-head"><div class="page-title">
            <a class="back-link" href="{{ route('master.index', $master) }}" aria-label="Kembali"><i class="bi bi-arrow-left"></i></a>
            <h1>{{ $row ? 'Edit' : 'Tambah' }} {{ $definition['title'] }}</h1>
        </div></div>
        <div class="card">
            <form class="card-body" method="POST" action="{{ $row ? route('master.update', [$master, $row->{$definition['key']}]) : route('master.store', $master) }}">
                @csrf
                @if ($row) @method('PUT') @endif
                <div class="row g-3">
                    @if (isset($definition['prodi']))
                        <div class="col-md-6">
                            <label for="record-prodi" class="form-label">Program studi</label>
                            @if ($row && ! $changeProgram)
                                <input id="record-prodi" class="form-control" data-dikti="{{ $programs->get($row->{$definition['prodi']})?->kode_dikti ?? '' }}" value="{{ $programs->get($row->{$definition['prodi']})?->label ?? ($row->{$definition['prodi']} ? $row->{$definition['prodi']}.' · Prodi tidak terdaftar' : 'Belum dipetakan') }}" readonly>
                            @else
                                <select id="record-prodi" name="prodi" class="form-select" required>
                                    <option value="">Pilih prodi</option>
                                    @include('master.program-options', ['selected' => old('prodi', $row?->{$definition['prodi']})])
                                </select>
                            @endif
                        </div>
                    @endif

                    @php
                        $section = match ($master) {
                            'mahasiswa' => ['tmplahir'=>'Data pribadi','email'=>'Kontak dan identitas','jalur_pendaftaran'=>'Informasi akademik','nama_ayah'=>'Keluarga dan alamat'],
                            'dosen' => ['pendidikan_magister'=>'Pendidikan dan keahlian','status_dosen'=>'Status dan jabatan','sertifikasi_profesional'=>'Sertifikasi dan pengajaran','status'=>'Kepegawaian'],
                            'matakuliah' => ['sks'=>'Beban studi dan kategori','smt'=>'Semester dan kurikulum','deskripsi'=>'Materi perkuliahan'],
                            default => [],
                        };
                    @endphp
                    @foreach ($definition['fields'] as $name => $details)
                        @php
                            [$label, $rule] = $details;
                            $type = $details[2] ?? null;
                            $locked = $row && ($definition['assigned_key'] ?? false) && $name === $definition['key'];
                            $fieldValue = old($name, $row?->{$name});
                            $required = str_starts_with($rule, 'required');
                            $options = $lookups[$name] ?? (is_array($type) ? $type : null);
                        @endphp
                        @isset($section[$name])
                            <div class="col-12"><h2 class="group-title">{{ $section[$name] }}</h2></div>
                        @endisset
                        <div @class(['col-md-6' => $type !== 'textarea', 'col-12' => $type === 'textarea'])>
                            <label for="entry-{{ $name }}" class="form-label">{{ $label }} @if($required)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
                            @if ($type === 'textarea')
                                <textarea id="entry-{{ $name }}" class="form-control" name="{{ $name }}" rows="3" @required($required)>{{ $fieldValue }}</textarea>
                            @elseif ($options !== null)
                                <select id="entry-{{ $name }}" class="form-select" name="{{ $name }}" @required($required)>
                                    <option value="">Pilih {{ mb_strtolower($label) }}</option>
                                    @foreach ($options as $value => $text)
                                        <option value="{{ $value }}" @selected($fieldValue !== null && (string) $fieldValue === (string) $value)>{{ $text }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input id="entry-{{ $name }}" type="{{ str_contains($rule, 'date_format:') ? 'date' : ($name === 'email' ? 'email' : 'text') }}" class="form-control"
                                       name="{{ $name }}" value="{{ $fieldValue }}" @required($required) @readonly($locked)>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i>Simpan</button>
                    <a href="{{ route('master.index', $master) }}" class="btn btn-outline-secondary">Kembali</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@if ($peminatanScopes !== null)
    @push('scripts')
        <script>
            (() => {
                const scopes = @js($peminatanScopes);
                const field = document.getElementById('entry-{{ $definition['peminatan_field'] }}');
                const program = document.getElementById('record-prodi');
                const curriculum = document.getElementById('entry-{{ $definition['peminatan_curriculum'] }}');
                const savedPeminatan = @js((string) ($row?->{$definition['peminatan_field']} ?? ''));
                const savedDikti = @js((string) ($row ? ($programs->get($row->{$definition['prodi']})?->kode_dikti ?? '') : ''));
                const savedCurriculum = @js((string) ($row?->{$definition['peminatan_curriculum']} ?? ''));

                function updateOptions() {
                    const dikti = program.selectedOptions?.[0]?.dataset.dikti ?? program.dataset.dikti ?? '';
                    const year = curriculum.value.trim();

                    for (const option of field.options) {
                        if (option.value === '') continue;

                        const scope = scopes[option.value];
                        const saved = option.value === savedPeminatan && dikti === savedDikti && year === savedCurriculum;
                        const available = scope && dikti !== '' && scope.dikti === dikti && (year === '' || scope.curriculum === year);
                        option.hidden = option.disabled = !saved && !available;
                    }

                    if (field.selectedOptions[0]?.disabled) field.value = '';
                }

                program.addEventListener('change', updateOptions);
                curriculum.addEventListener('input', updateOptions);
                updateOptions();
            })();
        </script>
    @endpush
@endif
