@foreach ($programs as $program)
    <option value="{{ $program->id }}" @selected((string) ($selected ?? '') === (string) $program->id)>
        {{ $program->id }}{{ $program->nmprodi ? ' · '.$program->nmprodi : '' }}{{ $program->jenjang ? ' · '.$program->jenjang : '' }}
    </option>
@endforeach
