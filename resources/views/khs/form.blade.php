<div id="grade-form" @class(['collapse d-print-none','show'=>$edit || $errors->any()])>
    <section class="card mb-3">
    <h2 class="card-header">{{ $edit ? 'Edit nilai · '.$edit->kd_mk.' · '.$edit->nama_mk : 'Tambah nilai' }}</h2>
    @if(!$edit && $courses->isEmpty())
        <p class="card-body mb-0">Mata kuliah belum tersedia. Periksa kode DIKTI prodi dan kurikulum mahasiswa pada Master Data.</p>
    @else
        <form method="post" class="card-body row g-3" action="{{ $edit ? route('khs.update',[$student->id,$edit->id]) : route('khs.store',$student->id) }}">
            @csrf
            @if($edit)
                @method('PUT')
                <input type="hidden" name="version" value="{{ hash('sha256',json_encode($edit)) }}">
                <div class="col-12">Periode {{ $edit->thakad_id }} · {{ $edit->sks }} SKS</div>
            @else
                <label class="col-md-4">Periode
                    <select name="thakad_id" class="form-select" required>
                        <option value="">Pilih periode</option>
                        @foreach($terms as $term)
                            <option value="{{ $term->id }}" @selected(old('thakad_id',request('periode') ?: $terms->firstWhere('is_active',1)?->id) == $term->id)>{{ $term->id }} · {{ $term->tahunakad }} {{ $term->semester }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="col-md-8">Mata kuliah
                    <select name="idmk" id="khs-course" class="form-select" required>
                        <option value="">Pilih mata kuliah</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->idmk }}" data-sks="{{ $course->sks }}" @selected(old('idmk') == $course->idmk)>{{ $course->kd_mk }} · {{ $course->nama_mk }} ({{ $course->sks }} SKS)</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="col-md-4">Jenis nilai
                <select name="status_nilai" class="form-select" required>
                    @foreach($types as $key=>$label)
                        <option value="{{ $key }}" @selected(old('status_nilai',$edit?->status_nilai) == $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-md-4">Nilai huruf
                <select name="n_huruf" class="form-select" id="khs-grade" required>
                    <option value="">Pilih nilai</option>
                    @foreach($weights as $letter=>$weight)
                        <option data-weight="{{ $weight }}" @selected(old('n_huruf',$edit?->n_huruf) === $letter) value="{{ $letter }}">{{ $letter }} · Bobot {{ $weight }}</option>
                    @endforeach
                </select>
            </label>
            <div class="col-md-4 align-self-end"><output id="khs-points" class="form-control-plaintext"></output></div>
            <div class="col-12">
                <button class="btn btn-primary">Simpan nilai</button>
                <a class="btn btn-outline-secondary" href="{{ route('khs.show',$student->id) }}">Batal</a>
            </div>
        </form>
        @push('scripts')
        <script>
            (() => {
                const grade = document.getElementById('khs-grade');
                const course = document.getElementById('khs-course');
                function preview() {
                    const weight = grade.selectedOptions[0]?.dataset.weight;
                    const credits = course?.selectedOptions[0]?.dataset.sks ?? @js($edit?->sks);
                    document.getElementById('khs-points').value = 'Mutu ' + (weight && credits ? (credits * weight).toFixed(2) : '—');
                }
                grade.addEventListener('change', preview);
                course?.addEventListener('change', preview);
                preview();
            })();
        </script>
        @endpush
    @endif
    </section>
</div>
