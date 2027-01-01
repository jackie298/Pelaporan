@extends('layouts.user_type.auth')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-header bg-gradient-info text-white d-flex flex-wrap justify-content-between align-items-center" style="border-radius: 16px 16px 0 0;">
            <div>
                <h5 class="text-white mb-0">
                    <i class="fas fa-file-powerpoint me-2"></i>Export PPT Monev Lingkungan
                </h5>
                <small class="text-white opacity-8">
                    Kegiatan Reklamasi &amp; Penanaman Bulan {{ $data['nama_bulan'] }} {{ $data['tahun'] }}
                </small>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('export-jadwal-ppt') }}" class="btn btn-outline-light fw-bold mb-0">
                    <i class="fas fa-calendar-week me-1"></i> PPT Jadwal Kegiatan
                </a>
                <a href="{{ route('export-ppt.download', ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="btn btn-light text-dark fw-bold mb-0">
                    <i class="fas fa-download me-1"></i> Download PPT (.pptx)
                </a>
            </div>
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('export-ppt') }}" class="row g-3 align-items-end">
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
                    <a href="{{ route('export-ppt.download', ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="btn bg-gradient-success mb-0">
                        <i class="fas fa-file-powerpoint me-1"></i> Export PPT
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- PREVIEW REKLAMASI --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-9">
            <div class="card h-100" style="border: 2px solid #70AD47; border-radius: 12px;">
                <div class="card-header pb-2 text-center bg-white">
                    <h6 class="fw-bold mb-0 text-dark">Realisasi Reklamasi Tahun {{ $tahun }} (ha)</h6>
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
                                        <span style="color:#006B5A;">&#9632;</span> Target
                                    </td>
                                    @foreach($data['reklamasi']['target'] as $val)
                                        <td>{{ number_format((float) $val, 2, '.', '') }}</td>
                                    @endforeach
                                    <td class="fw-bold">{{ number_format((float) $data['reklamasi']['total_target'], 2, '.', '') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-start fw-bold">
                                        <span style="color:#DF1B22;">&#9632;</span> Realisasi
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
                     style="width: 110px; height: 110px; border-radius: 50%; border: 5px solid #1A2B3C;">
                    <span class="fw-bold fs-5 text-dark">{{ number_format($data['reklamasi']['persentase'], 2, '.', '') }}%</span>
                </div>
                <div class="w-100 p-3 rounded" style="background-color: #74A3A6; color: #111111; font-size: 0.85rem;">
                    <div>Luas Realisasi Reklamasi s/d {{ $data['nama_bulan'] }} {{ $tahun }} : <strong>{{ number_format($data['reklamasi']['total_realisasi'], 2, '.', '') }} ha</strong></div>
                    <div class="mt-1">Luas Rencana Reklamasi Tahun {{ $tahun }} : <strong>{{ number_format($data['reklamasi']['total_target'], 2, '.', '') }} ha</strong></div>
                </div>
            </div>
        </div>
    </div>

    {{-- PREVIEW PENANAMAN --}}
    <div class="row g-4">
        <div class="col-lg-9">
            <div class="card h-100" style="border: 2px solid #70AD47; border-radius: 12px;">
                <div class="card-header pb-2 text-center bg-white">
                    <h6 class="fw-bold mb-0 text-dark">Realisasi Penanaman Tahun {{ $tahun }} (Pohon)</h6>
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
                                        <span style="color:#006B5A;">&#9632;</span> Target
                                    </td>
                                    @foreach($data['penanaman']['target'] as $val)
                                        <td>{{ (int) $val }}</td>
                                    @endforeach
                                    <td class="fw-bold">{{ (int) $data['penanaman']['total_target'] }}</td>
                                </tr>
                                <tr>
                                    <td class="text-start fw-bold">
                                        <span style="color:#DF1B22;">&#9632;</span> Realisasi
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
                     style="width: 110px; height: 110px; border-radius: 50%; border: 5px solid #1A2B3C;">
                    <span class="fw-bold fs-5 text-dark">{{ number_format($data['penanaman']['persentase'], 2, '.', '') }}%</span>
                </div>
                <div class="w-100 p-3 rounded" style="background-color: #FAD7BA; color: #111111; font-size: 0.85rem;">
                    <div>Penanaman s/d {{ $data['nama_bulan'] }} {{ $tahun }} : <strong>{{ (int) $data['penanaman']['total_realisasi'] }} Pohon</strong></div>
                    <div class="mt-1">Rencana Penanaman Tahun {{ $tahun }} : <strong>{{ (int) $data['penanaman']['total_target'] }} Pohon</strong></div>
                </div>
            </div>
        </div>
    </div>

    {{-- PREVIEW PERAWATAN TANAMAN (HA) --}}
    @if(!empty($data['perawatan_tanaman']))
        @php $pt = $data['perawatan_tanaman']; @endphp
        <div class="card border-0 shadow-sm mt-4" style="border-radius: 14px; border-left: 4px solid #548235 !important;">
            <div class="card-header bg-white pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="fw-bold mb-0 text-dark">
                        Slide 3: Kegiatan Perawatan Tanaman Bulan {{ $data['nama_bulan'] }} {{ $tahun }} (Ha)
                    </h6>
                    <small class="text-muted">
                        Dihitung dari (Jumlah Tanaman &times; 9.09) / 10.000 &bull; Total s/d {{ $data['nama_bulan'] }}:
                        <strong>{{ number_format((float) $pt['total_sd_bulan'], 2, '.', '') }} ha</strong>
                        ({{ number_format((float) $pt['persentase'], 1, '.', '') }}%)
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
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pt['years'] as $yrRow)
                                <tr>
                                    <td class="text-start fw-bold">{{ $yrRow['tahun'] }}</td>
                                    @foreach($yrRow['values'] as $val)
                                        <td>{{ ($val === null || $val <= 0) ? '' : rtrim(rtrim(number_format((float) $val, 3, '.', ''), '0'), '.') }}</td>
                                    @endforeach
                                    <td class="fw-bold">{{ $yrRow['total'] <= 0 ? '0' : rtrim(rtrim(number_format((float) $yrRow['total'], 3, '.', ''), '0'), '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- PREVIEW PEMANTAUAN KUALITAS LINGKUNGAN PER LOKASI --}}
    @foreach($data['water_quality'] ?? [] as $idx => $wq)
        <div class="card border-0 shadow-sm mt-4" style="border-radius: 14px; border-left: 4px solid #4472C4 !important;">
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
                                <td class="text-start fw-bold text-primary">TSS</td>
                                @foreach($wq['tss'] as $val)
                                    <td>{{ $val === null ? '-' : $val }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <td class="text-start fw-bold text-info">pH</td>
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
