<aside class="neo-sidebar" id="neo-sidebar" aria-label="Sidebar Neo-Transcript FHUP">
    <div class="neo-sidebar-head">
        <a class="neo-brand" href="{{ route('dashboard') }}" title="Neo-Transcript FHUP">
            <img src="{{ asset('brand/neo-transcript-mark.svg') }}" alt="" width="40" height="40">
            <span class="neo-brand-text">
                <strong>Neo-Transcript FHUP</strong>
                <small>Sistem Informasi Transkrip Akademik</small>
            </span>
        </a>
        <button type="button" class="neo-icon-button neo-close" id="neo-close" aria-label="Tutup sidebar">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>
    @include('master.nav')
    <div class="neo-affiliations" aria-label="Identitas institusi">
        <span><img src="{{ asset('brand/universitas-pancasila.png') }}" width="23" height="23" alt="">FHUP</span>
        <span><img src="{{ asset('brand/pddikti.svg') }}" width="23" height="23" alt="">PDDIKTI</span>
    </div>
</aside>
