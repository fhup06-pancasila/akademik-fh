@foreach ($programs as $program)
    <option value="{{ $program->id }}" data-dikti="{{ $program->kode_dikti ?? '' }}" @selected((string) ($selected ?? '') === (string) $program->id)>
        {{ $program->label }}
    </option>
@endforeach
