<dialog id="edit-grade" class="grade-dialog d-print-none" aria-labelledby="edit-title" aria-describedby="edit-course">
    <form method="post" id="edit-grade-form">
        @csrf
        @method('PUT')
        <input type="hidden" name="edit_id">
        <input type="hidden" name="version">
        <header>
            <h2 id="edit-title"><i class="bi bi-pencil"></i> Edit nilai</h2>
            <button type="button" class="btn-close" aria-label="Tutup" data-dismiss-grade></button>
        </header>
        <div class="grade-body">
            <div class="grade-context">
                <strong id="edit-course"></strong>
                <div>{{ $student->nama_mhs }} · {{ $student->nim }}</div>
                <div id="edit-period"></div>
            </div>
            @if($editError)
                <div id="edit-errors">@include('master.alerts')</div>
            @endif
            <div class="row g-3">
                <label class="col-sm-6">Jenis nilai
                    <select class="form-select mt-1" name="status_nilai" required>
                        <option value="">Pilih jenis</option>
                        @foreach($types as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="col-sm-6">Nilai huruf
                    <select class="form-select mt-1" name="n_huruf" autofocus required>
                        <option value="">Pilih nilai</option>
                        @foreach($weights as $letter => $weight)
                            <option value="{{ $letter }}" data-weight="{{ $weight }}">{{ $letter }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <output id="edit-preview" aria-live="polite"></output>
        </div>
        <footer>
            <button type="button" class="btn btn-outline-secondary" data-dismiss-grade>Batal</button>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i>Simpan perubahan</button>
        </footer>
    </form>
</dialog>

@push('scripts')
<script>
(() => {
    const dialog = document.getElementById('edit-grade');
    const form = document.getElementById('edit-grade-form');
    const fields = form.elements;
    const triggers = [...document.querySelectorAll('[data-grade-id]')];
    const errors = document.getElementById('edit-errors');
    const number = new Intl.NumberFormat('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    let credits;

    function preview() {
        const weight = fields.n_huruf.selectedOptions[0]?.dataset.weight;
        document.getElementById('edit-preview').value = weight === undefined
            ? 'Bobot —  ·  Mutu —'
            : 'Bobot ' + number.format(weight) + '  ×  ' + credits + ' SKS  =  Mutu ' + number.format(weight * credits);
    }

    function openGrade(button, restore = false) {
        const data = button.dataset;
        credits = data.credits;
        form.action = data.action;
        fields.edit_id.value = data.gradeId;
        fields.version.value = button.form.elements.version.value;
        fields.status_nilai.value = restore ? @js(old('status_nilai')) : data.type;
        fields.n_huruf.value = restore ? @js(old('n_huruf')) : data.letter;
        document.getElementById('edit-course').textContent = data.course;
        document.getElementById('edit-period').textContent = 'Periode ' + data.term + ' · ' + credits + ' SKS';
        preview();
        dialog.showModal();
    }

    triggers.forEach(button => button.addEventListener('click', () => openGrade(button)));
    fields.n_huruf.addEventListener('change', preview);
    dialog.querySelectorAll('[data-dismiss-grade]').forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('close', () => {
        if (errors) errors.hidden = true;
        const url = new URL(location.href);
        if (url.searchParams.has('edit')) {
            url.searchParams.delete('edit');
            history.replaceState(null, '', url);
        }
    });

    const initial = @js((string) ($editError ? old('edit_id') : $edit?->id));
    const selected = triggers.find(button => button.dataset.gradeId === initial);
    if (selected) openGrade(selected, @js($editError && !$errors->has('version')));
    else if (errors) document.querySelector('.grade-tools').before(errors);
})();
</script>
@endpush
