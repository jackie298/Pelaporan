@extends('layouts.user_type.auth')

@section('content')
@php
    $divisionConfigs = [
        'erosi_realisasi' => [
            'div_slug' => 'erosi',
            'tab_id' => 'tab-erosi',
            'short_title' => 'Erosi, Water & Waste',
            'subtitle' => 'Erosi, Sedimentasi, Water & Waste Management',
            'title' => 'EROSI, SEDIMENTASI, WATER & WASTE MANAGEMENT',
            'categories' => $data['divisi_meta']['erosi_water_waste']['categories'] ?? [],
            'last_col' => 'Unit',
        ],
        'revegetasi_realisasi' => [
            'div_slug' => 'revegetasi',
            'tab_id' => 'tab-revegetasi',
            'short_title' => 'Revegetasi',
            'subtitle' => 'Penataan Lahan, Revegetasi & Nursery',
            'title' => 'REVEGETASI',
            'categories' => $data['divisi_meta']['revegetasi']['categories'] ?? [],
            'last_col' => 'PIC',
        ],
    ];
    $nextWeekTotal = (int) ($data['next_week_count']['total'] ?? 0);
    $period = $data['realisasi_period'];
@endphp

<style>
    .jadwal-tabs {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        border: none;
        padding: 0;
        margin: 0 0 16px;
        list-style: none;
    }
    @media (max-width: 767px) {
        .jadwal-tabs {
            grid-template-columns: 1fr;
        }
    }
    .jadwal-tabs .nav-link {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 16px;
        border-radius: 12px;
        border: 1.5px solid #cbd5e1;
        background-color: #f8fafc;
        color: #334155 !important;
        text-align: left;
        transition: all 0.2s ease;
        box-shadow: none;
    }
    .jadwal-tabs .nav-link:hover {
        background-color: #eef2f7;
        border-color: #64748b;
        color: #0f172a !important;
    }
    .jadwal-tabs .nav-link.active {
        background: linear-gradient(135deg, #103D16, #1b5e20);
        border-color: #103D16;
        color: #ffffff !important;
        box-shadow: 0 6px 16px rgba(16, 61, 22, 0.22);
    }
    .jadwal-tabs .tab-step {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        font-weight: 700;
        flex-shrink: 0;
        background-color: #e2e8f0;
        color: #1e293b;
    }
    .jadwal-tabs .nav-link.active .tab-step {
        background-color: rgba(255, 255, 255, 0.2);
        color: #ffffff;
    }
    .jadwal-tabs .tab-meta {
        display: flex;
        flex-direction: column;
        min-width: 0;
        line-height: 1.3;
    }
    .jadwal-tabs .tab-title {
        font-size: 0.88rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .jadwal-tabs .tab-sub {
        font-size: 0.72rem;
        opacity: 0.8;
    }
    .jadwal-tabs .tab-count {
        margin-left: auto;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        background-color: #e2e8f0;
        color: #334155;
        flex-shrink: 0;
    }
    .jadwal-tabs .nav-link.active .tab-count {
        background-color: #8CD156;
        color: #103D16;
    }
    .next-week-strip {
        background-color: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 16px;
    }
    .section-toolbar {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 14px;
        margin-bottom: 12px;
    }
    .section-table select.form-select-sm.kategori-select {
        min-width: 175px;
        color: #1e293b;
        background-color: #ffffff;
        border-color: #cbd5e1;
        padding-right: 1.85rem;
        font-weight: 500;
    }
    .section-table select.form-select-sm.kategori-select:focus {
        border-color: #103D16;
        box-shadow: 0 0 0 0.15rem rgba(16, 61, 22, 0.15);
    }
</style>

<div class="container-fluid py-4">
    @if(session('success'))
        <div class="alert alert-success text-white alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger text-white alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger text-white alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- HEADER & PILIH MINGGU --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-header text-white d-flex flex-wrap justify-content-between align-items-center gap-2"
             style="background: linear-gradient(135deg, #103D16, #2E7D32); border-radius: 16px 16px 0 0;">
            <div>
                <h5 class="text-white mb-0">
                    <i class="fas fa-calendar-week me-2"></i>Export PPT Environment Weekly Meeting
                </h5>
                <small class="text-white opacity-8">
                    Minggu Aktif: {{ $period['date_range_label'] }} ({{ $period['cover_week_label'] }})
                </small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-warning btn-sm fw-bold mb-0" data-bs-toggle="modal" data-bs-target="#kelolaJenisModal">
                    <i class="fas fa-tags me-1"></i> Kelola Jenis Kegiatan
                </button>
                <a href="{{ route('jadwal-kegiatan') }}" class="btn btn-outline-light btn-sm fw-bold mb-0">
                    <i class="fas fa-arrow-left me-1"></i> Data Jadwal Kegiatan
                </a>
                <a href="{{ route('export-ppt') }}" class="btn btn-light btn-sm fw-bold mb-0">
                    <i class="fas fa-chart-bar me-1"></i> Export PPT Monev Bulanan
                </a>
            </div>
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('export-jadwal-ppt') }}" class="row g-3 align-items-end">
                <div class="col-md-4 col-sm-6">
                    <label for="week_start" class="form-label text-xs text-uppercase fw-bold">Pilih Tanggal pada Minggu yang Diinginkan</label>
                    <input type="date" name="week_start" id="week_start" class="form-control" value="{{ $data['week_start'] }}">
                </div>
                <div class="col-md-5 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn bg-gradient-success mb-0">
                        <i class="fas fa-sync-alt me-1"></i> Muat Minggu
                    </button>
                    <a href="{{ route('export-jadwal-ppt', ['week_start' => \Carbon\Carbon::parse($data['week_start'])->subWeek()->format('Y-m-d')]) }}"
                       class="btn btn-outline-secondary mb-0" title="Minggu Sebelumnya">
                        <i class="fas fa-chevron-left me-1"></i> Minggu Lalu
                    </a>
                    <a href="{{ route('export-jadwal-ppt', ['week_start' => $data['plan_week_start']]) }}"
                       class="btn btn-outline-secondary mb-0" title="Minggu Berikutnya">
                        Minggu Depan <i class="fas fa-chevron-right ms-1"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- FORM TERPADU: 1 JADWAL PER MINGGU (PLAN & ACTUAL) --}}
    <form method="POST" action="{{ route('export-jadwal-ppt.download') }}" id="jadwal-export-form">
        @csrf
        <input type="hidden" name="week_start" value="{{ $data['week_start'] }}">

        <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; border-top: 4px solid #103D16 !important;">
            <div class="card-header bg-white pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="fw-bold mb-0 text-dark">Pengaturan Cover &amp; Jadwal Mingguan (Plan &amp; Actual)</h6>
                    <small class="text-muted">Cukup isi 1 kali per minggu. Minggu berikutnya otomatis menjadi slide <strong>Rencana Kegiatan</strong> saat export PPT.</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if($data['table_exists'])
                        <button type="submit" formaction="{{ route('export-jadwal-ppt.save') }}" class="btn btn-outline-primary fw-bold mb-0">
                            <i class="fas fa-save me-1"></i> Simpan ke Database
                        </button>
                    @endif
                    <button type="submit" class="btn bg-gradient-success fw-bold mb-0">
                        <i class="fas fa-file-powerpoint me-1"></i> Download PPT (.pptx)
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label text-xs text-uppercase fw-bold">Label Minggu Cover</label>
                        <input type="text" name="week_label" class="form-control" value="{{ $data['week_label'] }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-xs text-uppercase fw-bold">Topik Cover</label>
                        <input type="text" name="topics" class="form-control" value="{{ $data['topics'] }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label text-xs text-uppercase fw-bold">Perusahaan</label>
                        <input type="text" name="company_name" class="form-control" value="{{ $data['company_name'] }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-xs text-uppercase fw-bold">Website</label>
                        <input type="text" name="website" class="form-control" value="{{ $data['website'] }}">
                    </div>
                </div>

                {{-- INFO OTOMATIS SLIDE RENCANA MINGGU DEPAN --}}
                <div class="next-week-strip d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="include_rencana" value="1"
                                   id="inc-rencana" checked>
                            <label class="form-check-label fw-bold text-dark text-xs mb-0" for="inc-rencana">
                                Sertakan otomatis slide <strong>Rencana Minggu Depan</strong>
                                ({{ $data['rencana_period']['date_range_label'] }})
                            </label>
                        </div>
                        @if($nextWeekTotal > 0)
                            <span class="badge bg-success text-xxs">
                                <i class="fas fa-check-circle me-1"></i>{{ $nextWeekTotal }} kegiatan tersimpan di DB
                            </span>
                        @else
                            <span class="badge bg-warning text-dark text-xxs">
                                <i class="fas fa-info-circle me-1"></i>Belum diisi di DB (pakai contoh template)
                            </span>
                        @endif
                    </div>
                    <a href="{{ route('export-jadwal-ppt', ['week_start' => $data['plan_week_start']]) }}"
                       class="btn btn-sm btn-outline-success mb-0 fw-bold">
                        <i class="fas fa-calendar-plus me-1"></i> Buka / Isi Minggu Depan
                    </a>
                </div>

                {{-- 2 TAB DIVISI SAJA (TERPADU: PLAN & ACTUAL) --}}
                <ul class="nav jadwal-tabs" role="tablist">
                    @foreach($divisionConfigs as $secKey => $cfg)
                        @php $rowCount = count($data['sections'][$secKey] ?? []); @endphp
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $loop->first ? 'active' : '' }}"
                                    data-bs-toggle="tab" data-bs-target="#{{ $cfg['tab_id'] }}" type="button" role="tab">
                                <span class="tab-step">{{ $loop->iteration }}</span>
                                <span class="tab-meta">
                                    <span class="tab-title">{{ $cfg['short_title'] }}</span>
                                    <span class="tab-sub">{{ $cfg['subtitle'] }}</span>
                                </span>
                                <span class="tab-count">{{ $rowCount }} kegiatan</span>
                            </button>
                        </li>
                    @endforeach
                </ul>

                <div class="tab-content">
                    @foreach($divisionConfigs as $secKey => $cfg)
                        @php $rows = $data['sections'][$secKey] ?? []; @endphp
                        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="{{ $cfg['tab_id'] }}" role="tabpanel">
                            <div class="section-toolbar d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="include_divisi[]"
                                           value="{{ $cfg['div_slug'] }}" id="inc-{{ $secKey }}" checked>
                                    <label class="form-check-label fw-bold text-dark text-xs" for="inc-{{ $secKey }}">
                                        Sertakan di PPT &mdash; {{ $cfg['title'] }} ({{ $period['date_range_label'] }})
                                    </label>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary mb-0" data-bs-toggle="modal" data-bs-target="#kelolaJenisModal">
                                        <i class="fas fa-tags me-1"></i> Kelola Kategori
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-success mb-0 add-section-row"
                                            data-section="{{ $secKey }}"
                                            data-default-cat="{{ $cfg['categories'][0] ?? 'Kegiatan lainnya' }}">
                                        <i class="fas fa-plus me-1"></i> Tambah Kegiatan
                                    </button>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-sm align-middle mb-0 section-table" data-section="{{ $secKey }}" style="font-size: 0.75rem;">
                                    <thead class="text-white text-center" style="background-color: #103D16;">
                                        <tr>
                                            <th style="min-width: 185px;">Jenis / Kategori</th>
                                            <th style="min-width: 195px;">Aktivitas / Kegiatan</th>
                                            <th style="width: 56px;">Tipe</th>
                                            @foreach($period['days'] as $dayInfo)
                                                <th style="width: 36px; {{ $dayInfo['is_sunday'] ? 'background-color:#E01E26;' : '' }}">
                                                    {{ $dayInfo['day_num'] }}
                                                </th>
                                            @endforeach
                                            <th style="min-width: 90px;">Progres</th>
                                            <th style="min-width: 165px;">Keterangan</th>
                                            <th style="min-width: 120px;">{{ $cfg['last_col'] }}</th>
                                            <th style="width: 44px;">Hapus</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($rows as $idx => $item)
                                            @php
                                                $rowUid = $secKey . '_' . $idx;
                                                $currentCat = trim((string) ($item['kategori'] ?? ''));
                                                $catOptions = $cfg['categories'] ?? [];
                                                if ($currentCat !== '' && !in_array($currentCat, $catOptions, true)) {
                                                    $catOptions[] = $currentCat;
                                                }
                                            @endphp
                                            <tr class="activity-row" data-uid="{{ $rowUid }}">
                                                <td rowspan="2">
                                                    <select name="sections[{{ $secKey }}][{{ $idx }}][kategori]"
                                                            class="form-select form-select-sm kategori-select" required>
                                                        @foreach($catOptions as $catOption)
                                                            <option value="{{ $catOption }}" {{ $currentCat === $catOption ? 'selected' : '' }}>
                                                                {{ $catOption }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td rowspan="2">
                                                    <input type="text"
                                                           name="sections[{{ $secKey }}][{{ $idx }}][judul_kegiatan]"
                                                           class="form-control form-control-sm" value="{{ $item['judul_kegiatan'] }}" required>
                                                </td>
                                                <td class="text-center fw-bold" style="background-color:#FCE4D6;">Plan</td>
                                                @foreach($period['days'] as $dayInfo)
                                                    @php $d = $dayInfo['index']; $pChecked = ((int)($item['plan_harian'][$d] ?? 0)) > 0; @endphp
                                                    <td class="text-center" style="background-color:#FCE4D6;">
                                                        <input type="checkbox" class="form-check-input"
                                                               name="sections[{{ $secKey }}][{{ $idx }}][plan_harian][{{ $d }}]"
                                                               value="1" {{ $pChecked ? 'checked' : '' }}>
                                                    </td>
                                                @endforeach
                                                <td rowspan="2">
                                                    <input type="text"
                                                           name="sections[{{ $secKey }}][{{ $idx }}][progres_pekerjaan]"
                                                           class="form-control form-control-sm" value="{{ $item['progres_pekerjaan'] }}" placeholder="Continue / 85%">
                                                </td>
                                                <td rowspan="2">
                                                    <input type="text"
                                                           name="sections[{{ $secKey }}][{{ $idx }}][keterangan]"
                                                           class="form-control form-control-sm" value="{{ $item['keterangan'] }}">
                                                </td>
                                                <td rowspan="2">
                                                    <input type="text"
                                                           name="sections[{{ $secKey }}][{{ $idx }}][unit_atau_pic]"
                                                           class="form-control form-control-sm" value="{{ $item['unit_atau_pic'] }}">
                                                </td>
                                                <td rowspan="2" class="text-center">
                                                    <button type="button" class="btn btn-sm btn-outline-danger mb-0 remove-activity" data-uid="{{ $rowUid }}">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <tr class="activity-actual-row" data-uid="{{ $rowUid }}">
                                                <td class="text-center fw-bold" style="background-color:#FFF3BF;">Actual</td>
                                                @foreach($period['days'] as $dayInfo)
                                                    @php $d = $dayInfo['index']; $aChecked = ((int)($item['actual_harian'][$d] ?? 0)) > 0; @endphp
                                                    <td class="text-center" style="background-color:#FFF3BF;">
                                                        <input type="checkbox" class="form-check-input"
                                                               name="sections[{{ $secKey }}][{{ $idx }}][actual_harian][{{ $d }}]"
                                                               value="1" {{ $aChecked ? 'checked' : '' }}>
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </form>
</div>

{{-- MODAL KELOLA JENIS KEGIATAN (TAMBAH / EDIT / HAPUS) --}}
<div class="modal fade" id="kelolaJenisModal" tabindex="-1" aria-labelledby="kelolaJenisModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #103D16, #2E7D32); border-radius: 16px 16px 0 0;">
                <h5 class="modal-title text-white mb-0" id="kelolaJenisModalLabel">
                    <i class="fas fa-tags me-2"></i>Kelola Jenis Kegiatan (Kategori)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if(!($data['jenis_table_exists'] ?? false))
                    <div class="alert alert-warning text-white text-xs mb-3">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        Tabel <code>jenis_kegiatan_jadwal</code> belum dimigrasi. Jalankan <code>php artisan migrate</code> agar perubahan tersimpan permanen di database.
                    </div>
                @endif

                {{-- Form Tambah Jenis Kegiatan --}}
                <form method="POST" action="{{ route('export-jadwal-ppt.jenis.store') }}" class="row g-2 align-items-end mb-4 p-3 rounded border bg-light">
                    @csrf
                    <input type="hidden" name="week_start" value="{{ $data['week_start'] }}">
                    <div class="col-md-4">
                        <label class="form-label text-xs text-uppercase fw-bold mb-1">Divisi</label>
                        <select name="divisi" class="form-select form-select-sm" required>
                            <option value="erosi_water_waste">Erosi, Water &amp; Waste</option>
                            <option value="revegetasi">Revegetasi</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label text-xs text-uppercase fw-bold mb-1">Nama Jenis Kegiatan Baru</label>
                        <input type="text" name="nama" class="form-control form-control-sm" placeholder="Contoh: Pengelolaan Limbah Cair" maxlength="100" required>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn bg-gradient-success btn-sm w-100 mb-0">
                            <i class="fas fa-plus me-1"></i> Tambah
                        </button>
                    </div>
                </form>

                {{-- Daftar Jenis Kegiatan per Divisi --}}
                @php
                    $jenisRecords = $data['jenis_kegiatan_records'] ?? [];
                @endphp
                <div class="row g-3">
                    @foreach($data['divisi_meta'] as $divKey => $meta)
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="fw-bold text-dark text-xs text-uppercase mb-3">
                                    <i class="fas fa-folder-open text-success me-1"></i> {{ $meta['label'] }}
                                </h6>

                                @forelse($jenisRecords[$divKey] ?? [] as $jRow)
                                    <div class="border rounded p-2 mb-2 bg-white">
                                        @if(!empty($jRow['id']))
                                            <div class="d-flex justify-content-between align-items-center gap-2 jenis-view-row" data-jid="{{ $jRow['id'] }}">
                                                <span class="text-sm fw-semibold text-dark text-truncate" title="{{ $jRow['nama'] }}">{{ $jRow['nama'] }}</span>
                                                <div class="d-inline-flex gap-1 flex-shrink-0">
                                                    <button type="button" class="btn btn-xs btn-warning px-2 py-1 mb-0 btn-edit-jenis" data-jid="{{ $jRow['id'] }}" title="Edit Jenis Kegiatan">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                    <form method="POST" action="{{ route('export-jadwal-ppt.jenis.destroy', $jRow['id']) }}" class="d-inline"
                                                          onsubmit="return confirm('Hapus jenis kegiatan &quot;{{ addslashes($jRow['nama']) }}&quot;?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="week_start" value="{{ $data['week_start'] }}">
                                                        <button type="submit" class="btn btn-xs btn-danger px-2 py-1 mb-0" title="Hapus Jenis Kegiatan">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                            <form method="POST" action="{{ route('export-jadwal-ppt.jenis.update', $jRow['id']) }}"
                                                  class="d-none jenis-edit-form mt-1" data-jid="{{ $jRow['id'] }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="week_start" value="{{ $data['week_start'] }}">
                                                <div class="input-group input-group-sm">
                                                    <input type="text" name="nama" class="form-control" value="{{ $jRow['nama'] }}" maxlength="100" required>
                                                    <button type="submit" class="btn btn-success mb-0" title="Simpan">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary mb-0 btn-cancel-jenis" data-jid="{{ $jRow['id'] }}" title="Batal">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </form>
                                        @else
                                            <div class="d-flex justify-content-between align-items-center gap-2">
                                                <span class="text-sm text-dark">{{ $jRow['nama'] }}</span>
                                                <span class="badge bg-light text-secondary text-xxs">Default</span>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-muted mb-0">Belum ada jenis kegiatan.</p>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
                <small class="text-muted d-block mt-3">
                    <i class="fas fa-info-circle me-1"></i>
                    Mengubah nama jenis kegiatan akan otomatis memperbarui kategori pada jadwal yang sudah tersimpan di database. Pilihan pada dropdown <strong>Jenis / Kategori</strong> di tabel akan langsung diperbarui.
                </small>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary mb-0" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const nextIndexBySection = {
        erosi_realisasi: {{ count($data['sections']['erosi_realisasi'] ?? []) }},
        revegetasi_realisasi: {{ count($data['sections']['revegetasi_realisasi'] ?? []) }},
    };

    const categoriesBySection = {
        erosi_realisasi: @json(array_values($data['divisi_meta']['erosi_water_waste']['categories'] ?? [])),
        revegetasi_realisasi: @json(array_values($data['divisi_meta']['revegetasi']['categories'] ?? [])),
    };

    const escapeHtml = (str) => String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const updateTabCount = (secKey) => {
        const cfgTabMap = {
            erosi_realisasi: '#tab-erosi',
            revegetasi_realisasi: '#tab-revegetasi',
        };
        const target = cfgTabMap[secKey];
        const count = document.querySelectorAll(`.section-table[data-section="${secKey}"] tbody tr.activity-row`).length;
        const badge = document.querySelector(`.jadwal-tabs .nav-link[data-bs-target="${target}"] .tab-count`);
        if (badge) badge.textContent = `${count} kegiatan`;
    };

    document.querySelectorAll('.add-section-row').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const secKey = this.dataset.section;
            const defaultCat = this.dataset.defaultCat || 'Kegiatan lainnya';
            const idx = nextIndexBySection[secKey]++;
            const uid = `${secKey}_${idx}`;
            const tbody = document.querySelector(`.section-table[data-section="${secKey}"] tbody`);
            const cats = categoriesBySection[secKey] && categoriesBySection[secKey].length
                ? categoriesBySection[secKey]
                : [defaultCat];
            const catOptionsHtml = cats.map(c =>
                `<option value="${escapeHtml(c)}" ${c === defaultCat ? 'selected' : ''}>${escapeHtml(c)}</option>`
            ).join('');

            let planDaysHtml = '';
            let actualDaysHtml = '';
            for (let d = 1; d <= 7; d++) {
                planDaysHtml += `<td class="text-center" style="background-color:#FCE4D6;"><input type="checkbox" class="form-check-input" name="sections[${secKey}][${idx}][plan_harian][${d}]" value="1" checked></td>`;
                actualDaysHtml += `<td class="text-center" style="background-color:#FFF3BF;"><input type="checkbox" class="form-check-input" name="sections[${secKey}][${idx}][actual_harian][${d}]" value="1"></td>`;
            }

            const trMain = document.createElement('tr');
            trMain.className = 'activity-row';
            trMain.dataset.uid = uid;
            trMain.innerHTML = `
                <td rowspan="2"><select name="sections[${secKey}][${idx}][kategori]" class="form-select form-select-sm kategori-select" required>${catOptionsHtml}</select></td>
                <td rowspan="2"><input type="text" name="sections[${secKey}][${idx}][judul_kegiatan]" class="form-control form-control-sm" placeholder="Nama kegiatan baru" required></td>
                <td class="text-center fw-bold" style="background-color:#FCE4D6;">Plan</td>
                ${planDaysHtml}
                <td rowspan="2"><input type="text" name="sections[${secKey}][${idx}][progres_pekerjaan]" class="form-control form-control-sm" placeholder="Continue"></td>
                <td rowspan="2"><input type="text" name="sections[${secKey}][${idx}][keterangan]" class="form-control form-control-sm"></td>
                <td rowspan="2"><input type="text" name="sections[${secKey}][${idx}][unit_atau_pic]" class="form-control form-control-sm"></td>
                <td rowspan="2" class="text-center"><button type="button" class="btn btn-sm btn-outline-danger mb-0 remove-activity" data-uid="${uid}"><i class="fas fa-trash"></i></button></td>
            `;
            tbody.appendChild(trMain);

            const trAct = document.createElement('tr');
            trAct.className = 'activity-actual-row';
            trAct.dataset.uid = uid;
            trAct.innerHTML = `
                <td class="text-center fw-bold" style="background-color:#FFF3BF;">Actual</td>
                ${actualDaysHtml}
            `;
            tbody.appendChild(trAct);

            updateTabCount(secKey);
        });
    });

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-activity');
        if (!btn) return;
        const uid = btn.dataset.uid;
        const table = btn.closest('.section-table');
        const secKey = table ? table.dataset.section : null;
        document.querySelectorAll(`tr[data-uid="${uid}"]`).forEach(tr => tr.remove());
        if (secKey) updateTabCount(secKey);
    });

    // Toggle inline edit form di modal Kelola Jenis Kegiatan
    document.addEventListener('click', function (e) {
        const editBtn = e.target.closest('.btn-edit-jenis');
        if (editBtn) {
            const jid = editBtn.dataset.jid;
            document.querySelector(`.jenis-view-row[data-jid="${jid}"]`)?.classList.add('d-none');
            const form = document.querySelector(`.jenis-edit-form[data-jid="${jid}"]`);
            if (form) {
                form.classList.remove('d-none');
                form.querySelector('input[name="nama"]')?.focus();
            }
            return;
        }

        const cancelBtn = e.target.closest('.btn-cancel-jenis');
        if (cancelBtn) {
            const jid = cancelBtn.dataset.jid;
            document.querySelector(`.jenis-edit-form[data-jid="${jid}"]`)?.classList.add('d-none');
            document.querySelector(`.jenis-view-row[data-jid="${jid}"]`)?.classList.remove('d-none');
        }
    });
});
</script>
@endpush
@endsection
