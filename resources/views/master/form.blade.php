@extends('layouts.app')
@section('title', $definition['title'])

@section('content')
    <div class="container-fluid py-4">
        @include('master.alerts')
        <div class="card">
            <div class="card-header"><h1 class="h4 mb-0">{{ $row ? 'Edit' : 'Tambah' }} {{ $definition['title'] }}</h1></div>
            <form class="card-body" method="POST" action="{{ $row ? route('master.update', [$master, $row->{$definition['key']}]) : route('master.store', $master) }}">
                @csrf
                @if ($row) @method('PUT') @endif
                <div class="row g-3">
                    @if (isset($definition['prodi']))
                        <div class="col-md-6">
                            <label for="record-prodi" class="form-label">Program studi</label>
                            @if ($row && ! $changeProgram)
                                <input id="record-prodi" class="form-control" value="{{ $programs->get($row->{$definition['prodi']})?->label ?? ($row->{$definition['prodi']} ? $row->{$definition['prodi']}.' · Prodi tidak terdaftar' : 'Belum dipetakan') }}" readonly>
                            @else
                                <select id="record-prodi" name="prodi" class="form-select" required>
                                    <option value="">Pilih prodi</option>
                                    @include('master.program-options', ['selected' => old('prodi', $row?->{$definition['prodi']})])
                                </select>
                            @endif
                        </div>
                    @endif

                    @foreach ($definition['fields'] as $name => $details)
                        @php
                            [$label, $rule] = $details;
                            $type = $details[2] ?? null;
                            $locked = $row && ($definition['assigned_key'] ?? false) && $name === $definition['key'];
                            $fieldValue = old($name, $row?->{$name});
                            $required = str_starts_with($rule, 'required');
                            $options = $lookups[$name] ?? (is_array($type) ? $type : null);
                        @endphp
                        <div @class(['col-md-6' => $type !== 'textarea', 'col-12' => $type === 'textarea'])>
                            <label for="entry-{{ $name }}" class="form-label">{{ $label }}</label>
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
                    <button class="btn btn-primary" type="submit">Simpan</button>
                    <a href="{{ route('master.index', $master) }}" class="btn btn-outline-secondary">Kembali</a>
                </div>
            </form>
        </div>
    </div>
@endsection
