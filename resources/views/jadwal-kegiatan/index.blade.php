@extends('layouts.user_type.auth')

@section('content')
<style>
    .jk-hero {
        background: linear-gradient(135deg, #0E3B16 0%, #1B5E20 60%, #2E7D32 100%);
        border-radius: 18px;
        padding: 24px 28px;
        color: #ffffff;
        box-shadow: 0 10px 26px rgba(16, 61, 22, 0.22);
        position: relative;
        overflow: hidden;
    }
    .jk-hero::after {
        content: '';
        position: absolute;
        right: -50px;
        top: -60px;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: rgba(140, 209, 86, 0.14);
        pointer-events: none;
    }
    .jk-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        height: 100%;
    }
    .jk-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
    }
    .jk-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    .jk-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .jk-filter-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #475569;
        margin-bottom: 5px;
    }
    .jk-table thead th {
        background-color: #f8fafc;
        color: #475569;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.45px;
        border-bottom: 1.5px solid #e2e8f0;
        padding: 13px 14px;
        white-space: nowrap;
    }
    .jk-table tbody td {
        padding: 14px;
        vertical-align: middle;
        border-color: #f1f5f9;
        color: #1e293b;
    }
    .jk-table tbody tr {
        transition: background-color 0.15s ease;
    }
    .jk-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .jk-date-pill {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: linear-gradient(135deg, #ecfdf5, #d1fae5);
        border: 1px solid #a7f3d0;
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        line-height: 1.05;
        color: #065f46;
    }
    .jk-date-pill .day {
        font-size: 1rem;
        font-weight: 800;
    }
    .jk-date-pill .mon {
        font-size: 0.62rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .jk-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.2px;
        white-space: nowrap;
    }
    .jk-chip.erosi { background: #e0f2fe; color: #0369a1; }
    .jk-chip.rev { background: #dcfce7; color: #166534; }
    .jk-chip.real { background: #ede9fe; color: #5b21b6; }
    .jk-chip.plan { background: #fef3c7; color: #92400e; }
    .action-btns {
        display: inline-flex;
        gap: 6px;
        align-items: center;
        justify-content: center;
    }
    .action-btn {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: none;
        color: #fff !important;
        font-size: 0.82rem;
        transition: all 0.2s ease;
        text-decoration: none;
        cursor: pointer;
    }
    .action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 12px rgba(15, 23, 42, 0.18);
    }
    .action-btn.view { background: linear-gradient(135deg, #2563eb, #0ea5e9); }
    .action-btn.edit { background: linear-gradient(135deg, #ea580c, #f59e0b); }
    .action-btn.delete { background: linear-gradient(135deg, #e11d48, #f43f5e); }
    .action-btn.ppt { background: linear-gradient(135deg, #103D16, #16a34a); }
    .jk-progress {
        height: 6px;
        border-radius: 999px;
        background-color: #e2e8f0;
        overflow: hidden;
    }
    .jk-progress > span {
        display: block;
        height: 100%;
        border-radius: 999px;
    }
    .jk-mode-switch {
        display: inline-flex;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 3px;
        gap: 3px;
    }
    .jk-mode-switch a {
        font-size: 0.75rem;
        font-weight: 700;
        padding: 5px 12px;
        border-radius: 8px;
        color: #475569;
        text-decoration: none;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .jk-mode-switch a:hover {
        color: #0f172a;
    }
    .jk-mode-switch a.active {
        background: #103D16;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(16, 61, 22, 0.25);
    }
</style>

@php
    $isPeriodeMode = ($viewMode ?? 'kegiatan') === 'periode';
    $baseFilterParams = request()->except('page', 'mode');
@endphp

<div class="container-fluid py-4">
    @if(session('success'))
        <div class="alert alert-success text-white alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-radius: 12px;">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger text-white alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-radius: 12px;">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- HERO HEADER --}}
    <div class="jk-hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative" style="z-index: 1;">
            <div>
                <div class="d-inline-flex align-items-center gap-2 mb-1" style="font-size: 0.72rem; font-weight: 700; letter-spacing: 0.6px; text-transform: uppercase; color: #bbf7d0;">
                    <i class="fas fa-leaf"></i> Environment Weekly Meeting
                </div>
                <h4 class="text-white fw-bold mb-1">Data Jadwal Kegiatan</h4>
                <p class="text-white opacity-8 mb-0 text-sm">
                    Kelola rencana &amp; realisasi kegiatan mingguan dalam satu tempat, lengkap dengan export PowerPoint otomatis.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('export-jadwal-ppt') }}" class="btn btn-light text-dark fw-bold mb-0 px-3 shadow-sm" style="border-radius: 10px;">
                    <i class="fas fa-plus text-success me-1"></i> Tambah Data Jadwal
                </a>
                <a href="{{ route('export-ppt') }}" class="btn btn-outline-light fw-bold mb-0 px-3" style="border-radius: 10px;">
                    <i class="fas fa-chart-bar me-1"></i> Monev Bulanan
                </a>
            </div>
        </div>
    </div>

    {{-- RINGKASAN STATISTIK --}}
    @php
        $statCards = [
            [
                'label' => 'Total Periode',
                'value' => number_format($stats['total_periode'] ?? 0),
                'sub' => 'minggu tersimpan',
                'icon' => 'fa-calendar-week',
                'bg' => '#dcfce7',
                'color' => '#166534',
            ],
            [
                'label' => 'Total Aktivitas',
                'value' => number_format($stats['total_aktivitas'] ?? 0),
                'sub' => 'kegiatan tercatat',
                'icon' => 'fa-tasks',
                'bg' => '#e0f2fe',
                'color' => '#0369a1',
            ],
            [
                'label' => 'Rata-rata Realisasi',
                'value' => ($stats['avg_persen'] ?? 0) . '%',
                'sub' => ($stats['total_actual'] ?? 0) . ' / ' . ($stats['total_plan'] ?? 0) . ' hari',
                'icon' => 'fa-chart-line',
                'bg' => '#fef3c7',
                'color' => '#92400e',
            ],
            [
                'label' => 'Periode Terbaru',
                'value' => $stats['latest_periode'] ?? '-',
                'sub' => 'terakhir diperbarui',
                'icon' => 'fa-clock',
                'bg' => '#ede9fe',
                'color' => '#5b21b6',
                'small' => true,
            ],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach($statCards as $sc)
            <div class="col-xl-3 col-sm-6">
                <div class="jk-stat-card">
                    <div class="min-w-0">
                        <div class="text-uppercase fw-bold text-secondary" style="font-size: 0.68rem; letter-spacing: 0.4px;">{{ $sc['label'] }}</div>
                        <div class="fw-bolder text-dark mt-1 {{ !empty($sc['small']) ? 'fs-6' : 'fs-4' }} text-truncate">{{ $sc['value'] }}</div>
                        <div class="text-xs text-muted">{{ $sc['sub'] }}</div>
                    </div>
                    <div class="jk-stat-icon" style="background: {{ $sc['bg'] }}; color: {{ $sc['color'] }};">
                        <i class="fas {{ $sc['icon'] }}"></i>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if(!$tableExists)
        <div class="alert alert-warning text-white border-0 shadow-sm mb-4" style="border-radius: 12px;">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Perhatian:</strong> Tabel <code>jadwal_kegiatan</code> belum tersedia di database. Jalankan <code>php artisan migrate</code> terlebih dahulu.
        </div>
    @endif

    {{-- FILTER CARD --}}
    <div class="jk-card mb-4">
        <div class="p-3 p-md-4">
            <form method="GET" action="{{ route('jadwal-kegiatan') }}" class="row g-3 align-items-end">
                @if($isPeriodeMode)
                    <input type="hidden" name="mode" value="periode">
                @endif
                <div class="col-lg-3 col-md-6">
                    <label class="jk-filter-label"><i class="fas fa-search me-1"></i>Cari Kegiatan / PIC</label>
                    <input type="text" name="search" class="form-control form-control-sm" style="min-height: 38px; border-radius: 10px;"
                           value="{{ request('search') }}" placeholder="Nama kegiatan, kategori, PIC...">
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="jk-filter-label"><i class="fas fa-layer-group me-1"></i>Divisi</label>
                    <select name="divisi" class="form-select form-select-sm" style="min-height: 38px; border-radius: 10px;">
                        <option value="">Semua Divisi</option>
                        <option value="erosi_water_waste" {{ request('divisi') === 'erosi_water_waste' ? 'selected' : '' }}>Erosi, Water &amp; Waste</option>
                        <option value="revegetasi" {{ request('divisi') === 'revegetasi' ? 'selected' : '' }}>Revegetasi</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="jk-filter-label"><i class="fas fa-tag me-1"></i>Jenis</label>
                    <select name="jenis_laporan" class="form-select form-select-sm" style="min-height: 38px; border-radius: 10px;">
                        <option value="">Semua Jenis</option>
                        <option value="realisasi" {{ request('jenis_laporan') === 'realisasi' ? 'selected' : '' }}>Realisasi</option>
                        <option value="rencana" {{ request('jenis_laporan') === 'rencana' ? 'selected' : '' }}>Rencana</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-8">
                    <label class="jk-filter-label"><i class="fas fa-calendar-alt me-1"></i>Rentang Tanggal</label>
                    <div class="d-flex align-items-center gap-2">
                        <input type="date" name="tanggal_dari" class="form-control form-control-sm" style="min-height: 38px; border-radius: 10px;" value="{{ request('tanggal_dari') }}">
                        <span class="text-muted text-xs fw-bold">s/d</span>
                        <input type="date" name="tanggal_sampai" class="form-control form-control-sm" style="min-height: 38px; border-radius: 10px;" value="{{ request('tanggal_sampai') }}">
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn bg-gradient-success btn-sm flex-grow-1 mb-0" style="min-height: 38px; border-radius: 10px;">
                        <i class="fas fa-filter me-1"></i> Filter
                    </button>
                    <a href="{{ route('jadwal-kegiatan', $isPeriodeMode ? ['mode' => 'periode'] : []) }}" class="btn btn-outline-secondary btn-sm mb-0 px-3 d-inline-flex align-items-center" style="min-height: 38px; border-radius: 10px;" title="Reset Filter">
                        <i class="fas fa-undo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- TABEL DATA JADWAL KEGIATAN --}}
    <div class="jk-card">
        <div class="px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fas {{ $isPeriodeMode ? 'fa-calendar-alt' : 'fa-list-check' }} me-2 text-success"></i>
                    {{ $isPeriodeMode ? 'Ringkasan Jadwal per Periode' : 'Daftar Jadwal Kegiatan' }}
                </h6>
                @if($tableExists && method_exists($jadwalData, 'total'))
                    <span class="jk-chip rev">
                        {{ $jadwalData->total() }} {{ $isPeriodeMode ? 'Periode' : 'Kegiatan' }}
                    </span>
                @endif
                @if(request()->anyFilled(['search', 'divisi', 'jenis_laporan', 'tanggal_dari', 'tanggal_sampai']))
                    <span class="jk-chip erosi"><i class="fas fa-filter"></i> Terfilter</span>
                @endif
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="jk-mode-switch" role="group" aria-label="Mode tampilan">
                    <a href="{{ route('jadwal-kegiatan', $baseFilterParams) }}" class="{{ !$isPeriodeMode ? 'active' : '' }}">
                        <i class="fas fa-list me-1"></i>Daftar Kegiatan
                    </a>
                    <a href="{{ route('jadwal-kegiatan', array_merge($baseFilterParams, ['mode' => 'periode'])) }}" class="{{ $isPeriodeMode ? 'active' : '' }}">
                        <i class="fas fa-calendar-week me-1"></i>Per Periode
                    </a>
                </div>
                <a href="{{ route('export-jadwal-ppt') }}" class="btn btn-sm bg-gradient-success mb-0 px-3 fw-bold" style="border-radius: 10px;">
                    <i class="fas fa-plus me-1"></i> Tambah Data
                </a>
            </div>
        </div>

        <div class="table-responsive">
            @if($isPeriodeMode)
                <table class="table jk-table mb-0" style="font-size: 0.83rem;">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 52px;">No</th>
                            <th style="min-width: 210px;">Periode Minggu</th>
                            <th style="min-width: 190px;">Divisi &amp; Status</th>
                            <th style="min-width: 230px;">Ringkasan Kegiatan</th>
                            <th style="min-width: 165px;">Pencapaian (Plan / Actual)</th>
                            <th class="text-center pe-4" style="width: 185px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jadwalData as $row)
                            @php
                                $mulaiCarbon = \Carbon\Carbon::parse($row->tanggal_mulai);
                                $selesaiCarbon = \Carbon\Carbon::parse($row->tanggal_selesai);
                                $mulaiStr = $mulaiCarbon->format('Y-m-d');
                                $selesaiStr = $selesaiCarbon->format('Y-m-d');
                                $divisiItems = array_filter(explode(',', (string) $row->divisi_list));
                                $jenisItems = array_filter(explode(',', (string) $row->jenis_list));
                                $planTotal = (int) $row->total_plan;
                                $actualTotal = (int) $row->total_actual;
                                $pct = $planTotal > 0 ? min(100, (int) round(($actualTotal / $planTotal) * 100)) : 0;
                                $rawPct = $planTotal > 0 ? (int) round(($actualTotal / $planTotal) * 100) : 0;
                                $barColor = $rawPct >= 80 ? '#16a34a' : ($rawPct >= 50 ? '#f59e0b' : '#ef4444');
                                $hasRealisasi = in_array('realisasi', $jenisItems, true);
                                $weekStartForPpt = $hasRealisasi
                                    ? $mulaiCarbon->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->format('Y-m-d')
                                    : $mulaiCarbon->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->subWeek()->format('Y-m-d');
                                $periodeLabel = $mulaiCarbon->format('d M Y') . ' - ' . $selesaiCarbon->format('d M Y');
                            @endphp
                            <tr>
                                <td class="ps-4 text-muted fw-bold">
                                    {{ method_exists($jadwalData, 'currentPage') ? (($jadwalData->currentPage() - 1) * $jadwalData->perPage() + $loop->iteration) : $loop->iteration }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="jk-date-pill">
                                            <span class="day">{{ $mulaiCarbon->format('d') }}</span>
                                            <span class="mon">{{ $mulaiCarbon->format('M') }}</span>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark">
                                                {{ $mulaiCarbon->format('d M') }} &ndash; {{ $selesaiCarbon->format('d M Y') }}
                                            </div>
                                            <div class="text-xs text-muted">
                                                Minggu ke-{{ (int) ceil($mulaiCarbon->day / 7) }} &bull; {{ $mulaiCarbon->format('F Y') }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1 mb-1">
                                        @foreach($divisiItems as $divKey)
                                            <span class="jk-chip {{ $divKey === 'revegetasi' ? 'rev' : 'erosi' }}">
                                                <i class="fas {{ $divKey === 'revegetasi' ? 'fa-seedling' : 'fa-water' }}"></i>
                                                {{ $divKey === 'revegetasi' ? 'Revegetasi' : 'Erosi & Water' }}
                                            </span>
                                        @endforeach
                                    </div>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($jenisItems as $jns)
                                            <span class="jk-chip {{ $jns === 'realisasi' ? 'real' : 'plan' }}">
                                                {{ ucfirst($jns) }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">{{ (int) $row->total_kegiatan }} Aktivitas</div>
                                    <div class="text-xs text-muted text-truncate" style="max-width: 260px;" title="{{ $row->kategori_list }}">
                                        {{ $row->kategori_list ?: '-' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-between align-items-center text-xs mb-1">
                                        <span class="fw-semibold text-secondary">
                                            Act <strong class="text-dark">{{ $actualTotal }}</strong> / Plan {{ $planTotal }}
                                        </span>
                                        <span class="fw-bold" style="color: {{ $barColor }};">{{ $rawPct }}%</span>
                                    </div>
                                    <div class="jk-progress">
                                        <span style="width: {{ $pct }}%; background-color: {{ $barColor }};"></span>
                                    </div>
                                </td>
                                <td class="text-center pe-4">
                                    <div class="action-btns">
                                        <a href="{{ route('jadwal-kegiatan.periode.show', ['mulai' => $mulaiStr, 'selesai' => $selesaiStr]) }}"
                                           class="action-btn view" title="Lihat Detail Periode">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('export-jadwal-ppt', ['week_start' => $weekStartForPpt]) }}"
                                           class="action-btn edit" title="Edit Jadwal Periode">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <button type="button"
                                                class="action-btn delete delete-trigger-btn"
                                                data-title="Konfirmasi Hapus Periode"
                                                data-url="{{ route('jadwal-kegiatan.periode.destroy', ['mulai' => $mulaiStr, 'selesai' => $selesaiStr]) }}"
                                                data-label="seluruh jadwal kegiatan pada periode {{ $periodeLabel }} ({{ (int) $row->total_kegiatan }} aktivitas)"
                                                title="Hapus Periode">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <a href="{{ route('export-jadwal-ppt.download', ['week_start' => $weekStartForPpt]) }}"
                                           class="action-btn ppt" title="Download PPT (.pptx)">
                                            <i class="fas fa-file-powerpoint"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center"
                                         style="width: 64px; height: 64px; border-radius: 16px; background: #f0fdf4; color: #16a34a; font-size: 1.5rem;">
                                        <i class="fas fa-calendar-plus"></i>
                                    </div>
                                    <h6 class="fw-bold text-dark mb-1">Belum ada jadwal kegiatan tersimpan</h6>
                                    <p class="text-sm text-muted mb-3">Mulai buat jadwal mingguan pertama Anda untuk mengelola kegiatan dan export PPT otomatis.</p>
                                    <a href="{{ route('export-jadwal-ppt') }}" class="btn bg-gradient-success btn-sm px-4 fw-bold mb-0" style="border-radius: 10px;">
                                        <i class="fas fa-plus me-1"></i> Tambah Data Jadwal
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="table jk-table mb-0" style="font-size: 0.83rem;">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 50px;">No</th>
                            <th style="min-width: 185px;">Periode Tanggal</th>
                            <th style="min-width: 240px;">Kegiatan &amp; Kategori</th>
                            <th style="min-width: 155px;">Divisi &amp; Jenis</th>
                            <th style="min-width: 145px;">Unit / PIC &amp; Progres</th>
                            <th style="min-width: 150px;">Plan / Actual</th>
                            <th class="text-center pe-4" style="width: 175px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jadwalData as $item)
                            @php
                                $mulaiCarbon = \Carbon\Carbon::parse($item->tanggal_mulai);
                                $selesaiCarbon = \Carbon\Carbon::parse($item->tanggal_selesai);
                                $planTotal = (int) ($item->plan_total ?? 0);
                                $actualTotal = (int) ($item->actual_total ?? 0);
                                $pct = $planTotal > 0 ? min(100, (int) round(($actualTotal / $planTotal) * 100)) : 0;
                                $rawPct = $planTotal > 0 ? (int) round(($actualTotal / $planTotal) * 100) : 0;
                                $barColor = $rawPct >= 80 ? '#16a34a' : ($rawPct >= 50 ? '#f59e0b' : '#ef4444');
                                $weekStartForPpt = $item->jenis_laporan === 'rencana'
                                    ? $mulaiCarbon->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->subWeek()->format('Y-m-d')
                                    : $mulaiCarbon->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->format('Y-m-d');
                            @endphp
                            <tr>
                                <td class="ps-4 text-muted fw-bold">
                                    {{ method_exists($jadwalData, 'currentPage') ? (($jadwalData->currentPage() - 1) * $jadwalData->perPage() + $loop->iteration) : $loop->iteration }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="jk-date-pill">
                                            <span class="day">{{ $mulaiCarbon->format('d') }}</span>
                                            <span class="mon">{{ $mulaiCarbon->format('M') }}</span>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.8rem;">
                                                {{ $mulaiCarbon->format('d M') }} &ndash; {{ $selesaiCarbon->format('d M Y') }}
                                            </div>
                                            <div class="text-xs text-muted">
                                                Minggu ke-{{ (int) ceil($mulaiCarbon->day / 7) }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $item->judul_kegiatan }}</div>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                        <span class="jk-chip rev" style="font-size: 0.65rem;">{{ $item->kategori }}</span>
                                        @if($item->keterangan)
                                            <span class="text-xs text-muted text-truncate" style="max-width: 190px;" title="{{ $item->keterangan }}">
                                                {{ $item->keterangan }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="mb-1">
                                        <span class="jk-chip {{ $item->divisi === 'revegetasi' ? 'rev' : 'erosi' }}">
                                            <i class="fas {{ $item->divisi === 'revegetasi' ? 'fa-seedling' : 'fa-water' }}"></i>
                                            {{ $item->divisi === 'revegetasi' ? 'Revegetasi' : 'Erosi & Water' }}
                                        </span>
                                    </div>
                                    <span class="jk-chip {{ $item->jenis_laporan === 'realisasi' ? 'real' : 'plan' }}">
                                        {{ ucfirst($item->jenis_laporan) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark text-xs">{{ $item->unit_atau_pic ?: '-' }}</div>
                                    <div class="text-xs text-muted mt-1">{{ $item->progres_pekerjaan ?: '-' }}</div>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-between align-items-center text-xs mb-1">
                                        <span class="fw-semibold text-secondary">
                                            Act <strong class="text-dark">{{ $actualTotal }}</strong> / Plan {{ $planTotal }}
                                        </span>
                                        <span class="fw-bold" style="color: {{ $barColor }};">{{ $rawPct }}%</span>
                                    </div>
                                    <div class="jk-progress">
                                        <span style="width: {{ $pct }}%; background-color: {{ $barColor }};"></span>
                                    </div>
                                </td>
                                <td class="text-center pe-4">
                                    <div class="action-btns">
                                        <a href="{{ route('jadwal-kegiatan.show', $item->id) }}"
                                           class="action-btn view" title="Lihat Detail Kegiatan">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('jadwal-kegiatan.edit', $item->id) }}"
                                           class="action-btn edit" title="Edit Kegiatan">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <button type="button"
                                                class="action-btn delete delete-trigger-btn"
                                                data-title="Konfirmasi Hapus Kegiatan"
                                                data-url="{{ route('jadwal-kegiatan.destroy', $item->id) }}"
                                                data-label="kegiatan &quot;{{ $item->judul_kegiatan }}&quot; ({{ $mulaiCarbon->format('d M') }} - {{ $selesaiCarbon->format('d M Y') }})"
                                                title="Hapus Kegiatan">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <a href="{{ route('export-jadwal-ppt.download', ['week_start' => $weekStartForPpt]) }}"
                                           class="action-btn ppt" title="Download PPT (.pptx)">
                                            <i class="fas fa-file-powerpoint"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center"
                                         style="width: 64px; height: 64px; border-radius: 16px; background: #f0fdf4; color: #16a34a; font-size: 1.5rem;">
                                        <i class="fas fa-calendar-plus"></i>
                                    </div>
                                    <h6 class="fw-bold text-dark mb-1">Belum ada jadwal kegiatan tersimpan</h6>
                                    <p class="text-sm text-muted mb-3">Klik tombol di bawah untuk menambahkan data jadwal kegiatan mingguan ke database.</p>
                                    <a href="{{ route('export-jadwal-ppt') }}" class="btn bg-gradient-success btn-sm px-4 fw-bold mb-0" style="border-radius: 10px;">
                                        <i class="fas fa-plus me-1"></i> Tambah Data Jadwal
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        @if($tableExists && method_exists($jadwalData, 'hasPages') && $jadwalData->hasPages())
            <div class="px-4 py-3 bg-white border-top d-flex justify-content-end">
                {{ $jadwalData->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>

{{-- MODAL KONFIRMASI HAPUS --}}
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header bg-gradient-danger" style="border-radius: 16px 16px 0 0;">
                <h5 class="modal-title text-white mb-0">
                    <i class="fas fa-trash-alt me-2"></i><span id="delete-modal-title">Konfirmasi Hapus</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-4">
                Apakah Anda yakin ingin menghapus <strong id="delete-target-label"></strong>?
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary mb-0" data-bs-dismiss="modal">Batal</button>
                <form id="delete-target-form" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn bg-gradient-danger mb-0">Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('deleteConfirmModal');
    const deleteForm = document.getElementById('delete-target-form');
    const titleEl = document.getElementById('delete-modal-title');
    const labelEl = document.getElementById('delete-target-label');

    document.querySelectorAll('.delete-trigger-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            deleteForm.action = this.dataset.url || '';
            titleEl.textContent = this.dataset.title || 'Konfirmasi Hapus';
            labelEl.textContent = this.dataset.label || '';
            new bootstrap.Modal(modalEl).show();
        });
    });
});
</script>
@endpush
@endsection
