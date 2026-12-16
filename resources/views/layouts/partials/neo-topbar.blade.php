<header class="neo-topbar">
    <div class="neo-topbar-left">
        <button type="button" class="neo-icon-button" id="neo-toggle" aria-label="Buka sidebar" aria-controls="neo-sidebar" aria-expanded="false">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        @include('layouts.partials.neo-breadcrumb')
    </div>
    <div class="neo-topbar-right">
        <button type="button" class="neo-icon-button" data-theme-toggle title="Ganti tema" aria-label="Ganti tema">
            <i class="bi bi-moon-fill" aria-hidden="true"></i>
        </button>
        <div class="dropdown">
            <button type="button" class="neo-account" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun">
                <span class="neo-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="neo-account-name">{{ auth()->user()->name }}</span>
                <i class="bi bi-chevron-down" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text"><small class="text-muted">Masuk melalui HRIS</small><br><span class="small text-break">{{ auth()->user()->email }}</span></span></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">Keluar</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
