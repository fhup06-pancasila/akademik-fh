@foreach ($programs as $program)
    <option value="{{ $program->id }}" @selected((string) ($selected ?? '') === (string) $program->id)>
        {{ $program->label }}
    </option>
@endforeach
