@extends('layouts.user_type.auth')

@section('content')
<div class="container-fluid py-4">
    {{-- HEADER & FILTER --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-header text-white d-flex flex-wrap justify-content-between align-items-center gap-2"
             style="background: linear-gradient(135deg, #16325C, #0862A4); border-radius: 16px 16px 0 0;">
            <div>
                <h5 class="text-white mb-0">
                    <i class="fas fa-shield-alt me-2"></i>Export PPT HSE Committee Meeting
                </h5>
                <small class="text-white opacity-8">
                    Cover Kinerja Environment &amp; Kegiatan Reklamasi Bulan {{ $data['nama_bulan'] }} {{ $data['tahun'] }}
                </small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('export-ppt', ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="btn btn-outline-light btn-sm fw-bold mb-0">
                    <i class="fas fa-chart-bar me-1"></i> PPT Monev ENV
                </a>
                <a href="{{ route('export-hse-ppt.download', ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="btn btn-light text-dark btn-sm fw-bold mb-0">
                    <i class="fas fa-download me-1"></i> Download PPT (.pptx)
                </a>
            </div>
        </div>

        <div class="card-body">
            {{-- Filter Periode Preview --}}
            <form method="GET" action="{{ route('export-hse-ppt') }}" class="row g-3 align-items-end mb-4">
                <div class="col-md-4 col-sm-6">
                    <label for="bulan" class="form-label text-xs text-uppercase fw-bold">Bulan Laporan</label>
                    <select name="bulan" id="bulan" class="form-select">
                        @foreach($bulanList as $num => $nama)
                            <option value="{{ $num }}" {{ (int) $bulan === (int) $num ? 'selected' : '' }}>
                                {{ $nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label for="tahun" class="form-label text-xs text-uppercase fw-bold">Tahun</label>
                    <input type="number" name="tahun" id="tahun" class="form-control" value="{{ $tahun }}" min="2020" max="2099">
                </div>
                <div class="col-md-5 d-flex gap-2">
                    <button type="submit" class="btn bg-gradient-info mb-0">
                        <i class="fas fa-sync-alt me-1"></i> Tampilkan Preview
                    </button>
                </div>
            </form>

            <hr class="horizontal dark">

            {{-- Kustomisasi Cover & Export --}}
            <form method="POST" action="{{ route('export-hse-ppt.download') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="bulan" value="{{ $bulan }}">

                <div class="col-md-4 col-sm-6">
                    <label for="cover_title" class="form-label text-xs text-uppercase fw-bold">Judul Cover (Slide 1)</label>
                    <input type="text" name="cover_title" id="cover_title" class="form-control" value="Kinerja Environment" placeholder="Kinerja Environment">
                </div>
                <div class="col-md-2 col-sm-6">
                    <label for="cover_badge_text" class="form-label text-xs text-uppercase fw-bold">Label Ikon</label>
                    <input type="text" name="cover_badge_text" id="cover_badge_text" class="form-control" value="Environment" placeholder="Environment">
                </div>
                <div class="col-md-4 col-sm-8">
                    <label for="cover_image" class="form-label text-xs text-uppercase fw-bold">Foto Background Cover (Opsional)</label>
                    <input type="file" name="cover_image" id="cover_image" class="form-control" accept=".jpg,.jpeg,.png">
                </div>
                <div class="col-md-2 col-sm-4">
                    <button type="submit" class="btn w-100 text-white fw-bold mb-0" style="background: linear-gradient(135deg, #0D726D, #388985);">
                        <i class="fas fa-file-powerpoint me-1"></i> Export PPT
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- PREVIEW SLIDE 1: COVER --}}
    <div class="card border-0 shadow-sm mb-4 overflow-hidden" style="border-radius: 16px;">
        <div class="card-header bg-white pb-2 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="fas fa-image me-1 text-primary"></i> Preview Slide 1: Cover HSE Committee Meeting
            </h6>
            <span class="badge" style="background-color:#16325C;">16:9</span>
        </div>
        <div class="card-body">
            <div class="position-relative w-100 overflow-hidden rounded"
                 style="aspect-ratio: 16 / 9; max-height: 360px; background: url('{{ asset('assets/img/hse-cover-bg.jpg') }}') center / cover no-repeat;">
                {{-- Banner biru semi-transparan --}}
                <div class="position-absolute start-0 end-0 d-flex align-items-center px-4 px-md-5"
                     style="top: 30%; height: 36%; background-color: rgba(22, 50, 92, 0.80);">
                    <div class="position-relative d-flex align-items-center justify-content-center me-3 me-md-4 flex-shrink-0"
                         style="width: clamp(64px, 10vw, 110px); height: clamp(64px, 10vw, 110px);">
                        <img src="{{ asset('assets/img/hse-environment-badge.png') }}" alt="Environment" class="w-100 h-100">
                        <span class="position-absolute text-white fw-bold" style="bottom: 16%; font-size: clamp(0.5rem, 0.9vw, 0.78rem);">
                            Environment
                        </span>
                    </div>
                    <h2 class="text-white fw-bold fst-italic mb-0" style="font-size: clamp(1.3rem, 3.2vw, 2.6rem);">
                        Kinerja Environment
                    </h2>
                </div>

                {{-- Grid titik oranye kiri bawah --}}
                <div class="position-absolute" style="left: 3%; bottom: 6%; display: grid; grid-template-columns: repeat(4, 9px); gap: 11px;">
                    @for($i = 0; $i < 12; $i++)
                        <span style="width: 9px; height: 9px; border-radius: 50%; background-color: #F69840; display: block;"></span>
                    @endfor
                </div>

                {{-- Lingkaran oranye kanan bawah --}}
                <div class="position-absolute" style="right: -4%; bottom: -14%; width: 22%; aspect-ratio: 1 / 1; border-radius: 50%; background-color: #F69840;"></div>
                <div class="position-absolute" style="right: 11%; bottom: 4%; width: 9%; aspect-ratio: 1 / 1; border-radius: 50%; border: 3px dotted #FFFFFF;"></div>
            </div>
        </div>
    </div>

    {{-- PREVIEW SLIDE 2: REKLAMASI --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-9">
            <div class="card h-100" style="border: 2px solid #F69840; border-radius: 12px;">
                <div class="card-header pb-2 text-center bg-white">
                    <span class="d-inline-block px-3 py-1 fw-bold text-dark" style="border: 1.5px solid #ED1C24; font-size: 0.95rem;">
                        Realisasi Reklamasi Tahun {{ $tahun }}
                    </span>
                </div>
                <div class="card-body pt-2">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm text-center align-middle mb-0" style="font-size: 0.78rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-start">Keterangan</th>
                                    @foreach(['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'] as $lbl)
                                        <th>{{ $lbl }}</th>
                                    @endforeach
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="text-start fw-bold">
                                        <span style="color:#0D726D;">&#9632;</span> Target
                                    </td>
                                    @foreach($data['reklamasi']['target'] as $val)
                                        <td>{{ number_format((float) $val, 2, '.', '') }}</td>
                                    @endforeach
                                    <td class="fw-bold">{{ number_format((float) $data['reklamasi']['total_target'], 2, '.', '') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-start fw-bold">
                                        <span style="color:#ED1C24;">&#9632;</span> Realisasi
                                    </td>
                                    @foreach($data['reklamasi']['realisasi'] as $val)
                                        <td>{{ $val === null ? '' : number_format((float) $val, 2, '.', '') }}</td>
                                    @endforeach
                                    <td class="fw-bold">{{ number_format((float) $data['reklamasi']['total_realisasi'], 2, '.', '') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="card h-100 border-0 shadow-sm d-flex flex-column justify-content-center align-items-center p-3" style="border-radius: 12px;">
                <div class="d-flex align-items-center justify-content-center mb-3"
                     style="width: 110px; height: 110px; border-radius: 50%; border: 5px solid #16325C;">
                    <span class="fw-bold fs-5 text-dark">{{ number_format((float) $data['reklamasi']['persentase'], 2, '.', '') }}%</span>
                </div>
                <div class="w-100 p-3 rounded" style="background-color: #A8CCCA; color: #111111; font-size: 0.85rem;">
                    <div>Luas Realisasi Reklamasi s/d {{ $data['nama_bulan'] }} {{ $tahun }} : <strong>{{ number_format((float) $data['reklamasi']['total_realisasi'], 2, '.', '') }} ha</strong></div>
                    <div class="mt-1">Luas Rencana Reklamasi Tahun {{ $tahun }} : <strong>{{ number_format((float) $data['reklamasi']['total_target'], 2, '.', '') }} ha</strong></div>
                </div>
            </div>
        </div>
    </div>

    {{-- PREVIEW SLIDE 2: PENANAMAN --}}
    <div class="row g-4">
        <div class="col-lg-9">
            <div class="card h-100" style="border: 2px solid #274E13; border-radius: 12px;">
                <div class="card-header pb-2 text-center bg-white">
                    <span class="d-inline-block px-3 py-1 fw-bold text-dark" style="border: 1.5px solid #274E13; font-size: 0.95rem;">
                        Realisasi Penanaman Tahun {{ $tahun }}
                    </span>
                </div>
                <div class="card-body pt-2">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm text-center align-middle mb-0" style="font-size: 0.78rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-start">Keterangan</th>
                                    @foreach($data['labels'] as $lbl)
                                        <th>{{ $lbl }}</th>
                                    @endforeach
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="text-start fw-bold">
                                        <span style="color:#0D726D;">&#9632;</span> Target
                                    </td>
                                    @foreach($data['penanaman']['target'] as $val)
                                        <td>{{ (int) $val }}</td>
                                    @endforeach
                                    <td class="fw-bold">{{ (int) $data['penanaman']['total_target'] }}</td>
                                </tr>
                                <tr>
                                    <td class="text-start fw-bold">
                                        <span style="color:#ED1C24;">&#9632;</span> Realisasi
                                    </td>
                                    @foreach($data['penanaman']['realisasi'] as $val)
                                        <td>{{ $val === null ? '' : (int) $val }}</td>
                                    @endforeach
                                    <td class="fw-bold">{{ (int) $data['penanaman']['total_realisasi'] }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="card h-100 border-0 shadow-sm d-flex flex-column justify-content-center align-items-center p-3" style="border-radius: 12px;">
                <div class="d-flex align-items-center justify-content-center mb-3"
                     style="width: 110px; height: 110px; border-radius: 50%; border: 5px solid #16325C;">
                    <span class="fw-bold fs-5 text-dark">{{ number_format((float) $data['penanaman']['persentase'], 2, '.', '') }}%</span>
                </div>
                <div class="w-100 p-3 rounded" style="background-color: #CEE0ED; color: #111111; font-size: 0.85rem;">
                    <div>Penanaman s/d {{ $data['nama_bulan'] }} {{ $tahun }} : <strong>{{ (int) $data['penanaman']['total_realisasi'] }} Pohon</strong></div>
                    <div class="mt-1">Rencana Penanaman Tahun {{ $tahun }} : <strong>{{ (int) $data['penanaman']['total_target'] }} Pohon</strong></div>
                </div>
            </div>
        </div>
    </div>

    {{-- PREVIEW SLIDE 3: PERAWATAN TANAMAN (HA) --}}
    @if(!empty($data['perawatan_tanaman']))
        @php $pt = $data['perawatan_tanaman']; @endphp
        <div class="card border-0 shadow-sm mt-4" style="border-radius: 14px; border-left: 4px solid #16325C !important;">
            <div class="card-header bg-white pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="fw-bold mb-0 text-dark">
                        Slide 3: Kegiatan Perawatan Tanaman Bulan {{ $data['nama_bulan'] }} {{ $tahun }} (Ha)
                    </h6>
                    <small class="text-muted">
                        Dihitung dari (Jumlah Tanaman &times; 9.09) / 10.000 &bull; Total s/d {{ $data['nama_bulan'] }}:
                        <strong>{{ number_format((float) $pt['total_sd_bulan'], 2, '.', '') }} ha</strong>
                        ({{ number_format((float) $pt['persentase'], 2, '.', '') }}%)
                    </small>
                </div>
            </div>
            <div class="card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm text-center align-middle mb-0" style="font-size: 0.74rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="text-start">Tahun</th>
                                @foreach($pt['bulan_labels'] as $lbl)
                                    <th>{{ $lbl }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pt['years'] as $yrRow)
                                <tr>
                                    <td class="text-start fw-bold">{{ $yrRow['tahun'] }}</td>
                                    @foreach($yrRow['values'] as $val)
                                        <td>{{ ($val === null || $val <= 0) ? '' : rtrim(rtrim(number_format((float) $val, 3, '.', ''), '0'), '.') }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- PREVIEW SLIDE 4 & 5: WATER MANAGEMENT PER LOKASI --}}
    @foreach($data['water_quality'] ?? [] as $idx => $wq)
        <div class="card border-0 shadow-sm mt-4" style="border-radius: 14px; border-left: 4px solid #0862A4 !important;">
            <div class="card-header bg-white pb-2 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold mb-0 text-dark">
                        Slide {{ 4 + $idx }}: Pemantauan Kualitas Lingkungan &mdash; {{ $wq['lokasi'] }}
                    </h6>
                    <small class="text-muted">
                        Baku Mutu TSS: {{ $wq['bm_tss'] }} mg/L &bull; Baku Mutu pH: {{ $wq['bm_ph_bawah'] }} &ndash; {{ $wq['bm_ph_atas'] }}
                    </small>
                </div>
            </div>
            <div class="card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm text-center align-middle mb-0" style="font-size: 0.74rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="text-start">Tgl</th>
                                @foreach($wq['days'] as $day)
                                    <th>{{ $day }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-start fw-bold" style="color:#16325C;">TSS</td>
                                @foreach($wq['tss'] as $val)
                                    <td>{{ $val === null ? '-' : $val }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <td class="text-start fw-bold" style="color:#0862A4;">pH</td>
                                @foreach($wq['ph'] as $val)
                                    <td>{{ $val === null ? '-' : $val }}</td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
