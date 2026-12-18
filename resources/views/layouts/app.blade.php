<!DOCTYPE html>
<html lang="id">
<head>
    <title>@yield('title', 'RayonKita') - RayonKita</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="rk-shell">
    <div class="rk-side-wrap">
        <aside class="offcanvas-lg offcanvas-start rk-sidebar" tabindex="-1" id="rkSidebar">
            <div class="offcanvas-body">
                <a href="{{ route('dashboard') }}" class="rk-brand">
                    <span class="rk-logo"><i class="bi bi-journal-check"></i></span>
                    <span>RayonKita</span>
                </a>

                <div class="rk-nav-label">Menu</div>
                <ul class="rk-nav">
                    @if (auth()->user()->isAdmin())
                        <li>
                            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.infak.index') }}" class="{{ request()->routeIs('admin.infak.*') ? 'active' : '' }}">
                                <i class="bi bi-cash-stack"></i><span>Transaksi Infak</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.rayon.index') }}" class="{{ request()->routeIs('admin.rayon.*') ? 'active' : '' }}">
                                <i class="bi bi-diagram-3"></i><span>Rayon</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.siswa.index') }}" class="{{ request()->routeIs('admin.siswa.*') ? 'active' : '' }}">
                                <i class="bi bi-people"></i><span>Data Murid</span>
                            </a>
                        </li>
                    @elseif (auth()->user()->isPs())
                        <li>
                            <a href="{{ route('ps.dashboard') }}" class="{{ request()->routeIs('ps.dashboard') ? 'active' : '' }}">
                                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('ps.infak.index') }}" class="{{ request()->routeIs('ps.infak.*') ? 'active' : '' }}">
                                <i class="bi bi-cash-stack"></i><span>Transaksi Infak</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('ps.bendahara.index') }}" class="{{ request()->routeIs('ps.bendahara.*') ? 'active' : '' }}">
                                <i class="bi bi-person-check"></i><span>Bendahara</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('ps.keterlambatan.index') }}" class="{{ request()->routeIs('ps.keterlambatan.*') ? 'active' : '' }}">
                                <i class="bi bi-clock-history"></i><span>Keterlambatan</span>
                            </a>
                        </li>
                    @else
                        <li>
                            <a href="{{ route('siswa.dashboard') }}" class="{{ request()->routeIs('siswa.dashboard') ? 'active' : '' }}">
                                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('siswa.infak.index') }}" class="{{ request()->routeIs('siswa.infak.*') ? 'active' : '' }}">
                                <i class="bi bi-wallet2"></i><span>Infak Rayon</span>
                            </a>
                        </li>
                        @if (auth()->user()->isBendahara())
                            <li>
                                <a href="{{ route('siswa.bendahara.infak.index') }}" class="{{ request()->routeIs('siswa.bendahara.*') ? 'active' : '' }}">
                                    <i class="bi bi-cash-coin"></i><span>Petty Cash Bendahara</span>
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href="{{ route('siswa.keterlambatan.index') }}" class="{{ request()->routeIs('siswa.keterlambatan.*') ? 'active' : '' }}">
                                <i class="bi bi-clock-history"></i><span>Keterlambatan</span>
                            </a>
                        </li>
                    @endif
                </ul>

                <div class="rk-side-user">
                    <button type="button"
                            class="btn btn-sm w-100 text-start d-flex align-items-center gap-2 mb-3 px-3 py-2 rounded-3 border-0"
                            style="background: rgba(255, 255, 255, 0.1); color: #e8f4ee;"
                            data-bs-toggle="modal" data-bs-target="#modalLogout">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Keluar</span>
                    </button>
                    @if (Auth::check())
                        <a href="{{ route(auth()->user()->role . '.profile') }}" class="text-decoration-none text-reset d-flex align-items-center gap-2" title="Profil">
                            <span class="rk-avatar" style="width:36px;height:36px;font-size:.85rem;flex-shrink:0;">
                                {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 2)) }}
                            </span>
                            <div class="min-w-0">
                                <div class="nama">{{ auth()->user()->name }}</div>
                                <div class="role">
                                    @if (auth()->user()->isSiswa())
                                        {{ auth()->user()->isBendahara() ? 'Bendahara' : 'Siswa' }}, {{ auth()->user()->rayon?->nama_rayon ?? '-' }}
                                    @elseif (auth()->user()->isPs())
                                        PS, {{ auth()->user()->rayonBinaan->pluck('nama_rayon')->join(', ') ?: '-' }}
                                    @else
                                        {{ auth()->user()->roleLabel() }}
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endif
                </div>
            </div>
        </aside>
    </div>

    <div class="rk-main">
        <header class="rk-topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#rkSidebar">
                    <i class="bi bi-list"></i>
                </button>
                <h1>@yield('title', 'Dashboard')</h1>
            </div>
            <div class="tanggal d-none d-sm-block">
                {{ now()->translatedFormat('l, d F Y') }}
            </div>
        </header>

        <main class="rk-content">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('logout'))
                <div class="alert alert-danger">{{ session('logout') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @yield('content')
        </main>

        @if (request()->routeIs('*.profile'))
            <footer class="rk-footer">
                <div>&copy; {{ date('Y') }} <strong>RayonKita</strong> &middot; Sistem Jurnal Karakter &amp; Monitoring Rayon</div>
                <div>Pembinaan Karakter Siswa</div>
            </footer>
        @endif
    </div>
</div>

{{-- Modal Konfirmasi Logout --}}
<div class="modal fade" id="modalLogout" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Konfirmasi Keluar</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small text-muted">
                Apakah Anda yakin ingin keluar dari akun ini?
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-danger">
                        <i class="bi bi-box-arrow-right me-1"></i>Ya, Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
