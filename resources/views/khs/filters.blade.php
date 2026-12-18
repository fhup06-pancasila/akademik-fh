@include('master.alerts')
<form class="card card-body mb-4 d-print-none" method="get">
    <div class="row g-3 align-items-end">
        <label class="col-md">Program studi
            <select class="form-select mt-1" name="prodi">
                <option value="">Semua prodi yang diizinkan</option>
                @include('master.program-options',['selected'=>request('prodi')])
            </select>
        </label>
        @isset($years)
            <label class="col-md-2">Angkatan
                <select class="form-select mt-1" name="angkatan">
                    <option value="">Semua</option>
                    @foreach($years as $year)
                        <option @selected(request('angkatan') == $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </label>
        @else
            <label class="col-md">Periode
                <select class="form-select mt-1" name="periode">
                    @unless(isset($period))<option value="">Semua periode</option>@endunless
                    @foreach($terms as $term)
                        <option value="{{ $term->id }}" @selected(($period ?? request('periode')) == $term->id)>{{ $term->tahunakad }} · {{ $term->semester }}</option>
                    @endforeach
                </select>
            </label>
        @endisset
        <label class="col-md">Pencarian
            <input type="search" name="q" maxlength="100" class="form-control mt-1" value="{{ request('q') }}" placeholder="{{ $hint }}">
        </label>
        <div class="col-md-auto"><button class="btn btn-primary"><i class="bi bi-search"></i>Tampilkan</button></div>
    </div>
</form>
