@extends('layouts.app')
@section('title', 'Jurnal')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="rk-card">
            <div class="rk-card-head">
                <div>
                    <h2>{{ $latestJurnal ? 'Buat Jurnal Selanjutnya' : 'Buat Jurnal Baru' }}</h2>
                    <div class="rk-sub">
                        @if ($latestJurnal)
                            Otomatis lanjut 7 hari setelah jurnal terakhir
                        @else
                            Cukup masukkan nama & tanggal mulai (otomatis 7 hari)
                        @endif
                    </div>
                </div>
            </div>
            <div class="rk-card-pad">
                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('admin.jurnal.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="nama" class="form-label small fw-semibold">Nama Jurnal</label>
                        <input type="text" id="nama" name="nama" value="{{ old('nama') }}"
                            class="form-control"
                            placeholder="{{ $latestJurnal ? 'Contoh: Minggu ' . ($jurnals->count() + 1) : 'Contoh: Minggu 1' }}"
                            required>
                    </div>

                    @if ($latestJurnal)
                        <div class="p-3 rounded-3 bg-light border mb-3" id="autoPeriodBox">
                            <div class="small text-muted mb-1">Periode otomatis (7 hari):</div>
                            <div class="fw-semibold small text-dark" id="autoPeriodText">
                                {{ $nextTanggalMulai->locale('id')->translatedFormat('l, d M Y') }} – {{ $nextTanggalAkhir->locale('id')->translatedFormat('l, d M Y') }}
                            </div>
                            <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                Melanjutkan setelah <strong>{{ $latestJurnal->nama }}</strong>
                            </div>
                        </div>

                        <div class="mb-3">
                            <a class="small text-decoration-none text-muted" data-bs-toggle="collapse"
                                href="#manualTanggalCollapse" role="button" aria-expanded="{{ old('tanggal_mulai') ? 'true' : 'false' }}"
                                aria-controls="manualTanggalCollapse">
                                <i class="bi bi-calendar-event me-1"></i>Atur tanggal mulai manual (opsional)
                            </a>
                            <div class="collapse {{ old('tanggal_mulai') ? 'show' : '' }} mt-2" id="manualTanggalCollapse">
                                <label for="tanggal_mulai" class="form-label small fw-semibold">Tanggal Mulai Manual</label>
                                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}"
                                    class="form-control">
                                <div class="form-text small" id="previewRentangManual">
                                    Kosongkan untuk lanjut otomatis dari {{ $nextTanggalMulai->locale('id')->translatedFormat('d M Y') }}.
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-plus-circle me-1"></i>Buat Jurnal Selanjutnya
                        </button>
                    @else
                        <div class="mb-3">
                            <label for="tanggal_mulai" class="form-label small fw-semibold">Tanggal Mulai</label>
                            <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}"
                                class="form-control" required>
                            <div class="form-text small">Disarankan memilih hari Senin agar 1 minggu penuh (Senin–Minggu).</div>
                        </div>

                        <div class="p-3 rounded-3 bg-light border mb-3 d-none" id="previewBoxPertama">
                            <div class="small text-muted mb-1">Periode otomatis (7 hari):</div>
                            <div class="fw-semibold small text-dark" id="previewRentangPertama"></div>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-plus-circle me-1"></i>Simpan Draft Jurnal
                        </button>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="rk-card">
            <div class="rk-card-head">
                <div>
                    <h2>Daftar Jurnal</h2>
                    <div class="rk-sub">Klik Confirm untuk mengaktifkan jurnal ke halaman siswa</div>
                </div>
            </div>
            @if ($jurnals->isEmpty())
                <div class="rk-card-pad">
                    <x-empty icon="bi-calendar-week" text="Belum ada jurnal." />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table rk-table mb-0">
                        <thead>
                            <tr>
                                <th>Nama Jurnal</th>
                                <th>Rentang Tanggal</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($jurnals as $jurnal)
                                <tr>
                                    <td class="fw-semibold">{{ $jurnal->nama }}</td>
                                    <td>
                                        {{ $jurnal->tanggal_mulai->locale('id')->translatedFormat('D, d M Y') }} – {{ $jurnal->tanggal_akhir->locale('id')->translatedFormat('D, d M Y') }}
                                    </td>
                                    <td>
                                        @if ($jurnal->is_confirmed)
                                            <span class="badge text-bg-success">
                                                <i class="bi bi-check-circle me-1"></i>Terkonfirmasi
                                            </span>
                                        @else
                                            <span class="badge text-bg-warning">Draft</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if (! $jurnal->is_confirmed)
                                            <form action="{{ route('admin.jurnal.confirm', $jurnal->id) }}" method="POST" class="d-inline"
                                                onsubmit="return confirm('Confirm jurnal {{ $jurnal->nama }}? Setelah di-confirm, jurnal akan muncul di halaman siswa.')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i>Confirm</i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted small me-2">
                                                {{ $jurnal->confirmed_at->format('d/m/Y') }}
                                            </span>
                                        @endif
                                        <button type="button"
                                                class="btn btn-sm btn-primary"
                                                onclick="bukaModalEditJurnal('{{ route('admin.jurnal.update', $jurnal->id) }}', @js($jurnal->nama), '{{ $jurnal->tanggal_mulai->toDateString() }}', '{{ $jurnal->tanggal_akhir->toDateString() }}')">
                                            <i>edit</i>
                                        </button>
                                        <form action="{{ route('admin.jurnal.destroy', $jurnal->id) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus jurnal {{ $jurnal->nama }}? Semua data isian jurnal ini juga akan terhapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus Jurnal">
                                                <i>hapus</i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modal Edit Jurnal --}}
<div class="modal fade" id="modalEditJurnal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formEditJurnal" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Jurnal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="edit_nama" class="form-label small fw-semibold">Nama Jurnal</label>
                    <input type="text" id="edit_nama" name="nama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="edit_tanggal_mulai" class="form-label small fw-semibold">Tanggal Mulai</label>
                    <input type="date" id="edit_tanggal_mulai" name="tanggal_mulai" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label for="edit_tanggal_akhir" class="form-label small fw-semibold">Tanggal Akhir</label>
                    <input type="date" id="edit_tanggal_akhir" name="tanggal_akhir" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link text-decoration-none" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function bukaModalEditJurnal(actionUrl, nama, tanggalMulai, tanggalAkhir) {
        document.getElementById('formEditJurnal').action = actionUrl;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_tanggal_mulai').value = tanggalMulai;
        document.getElementById('edit_tanggal_akhir').value = tanggalAkhir;
        new bootstrap.Modal(document.getElementById('modalEditJurnal')).show();
    }

    (function () {
        const inputMulai = document.getElementById('tanggal_mulai');
        if (!inputMulai) return;

        const namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        function formatTanggalId(date) {
            const hari = namaHari[date.getDay()];
            const tgl = String(date.getDate()).padStart(2, '0');
            const bln = namaBulan[date.getMonth()];
            const thn = date.getFullYear();
            return `${hari}, ${tgl} ${bln} ${thn}`;
        }

        function updatePreview() {
            const val = inputMulai.value;
            const previewBoxPertama = document.getElementById('previewBoxPertama');
            const previewRentangPertama = document.getElementById('previewRentangPertama');
            const previewRentangManual = document.getElementById('previewRentangManual');

            if (!val) {
                if (previewBoxPertama) previewBoxPertama.classList.add('d-none');
                return;
            }

            const [y, m, d] = val.split('-').map(Number);
            const mulai = new Date(y, m - 1, d);
            const akhir = new Date(y, m - 1, d + 6);
            const teks = `${formatTanggalId(mulai)} – ${formatTanggalId(akhir)}`;

            if (previewBoxPertama && previewRentangPertama) {
                previewRentangPertama.textContent = teks;
                previewBoxPertama.classList.remove('d-none');
            }
            if (previewRentangManual) {
                previewRentangManual.textContent = `Periode 7 hari: ${teks}`;
            }
        }

        inputMulai.addEventListener('change', updatePreview);
        updatePreview();
    })();
</script>
@endpush