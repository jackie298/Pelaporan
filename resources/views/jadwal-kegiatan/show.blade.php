@extends('layouts.user_type.auth')

@section('content')
@php
    $divLabel = $divisiMeta[$item->divisi]['label'] ?? $item->divisi;
    $lastColLabel = $divisiMeta[$item->divisi]['last_col_label'] ?? 'Unit/PIC';
    $planTotal = (int) ($item->plan_total ?? array_sum($planMap));
    $actualTotal = (int) ($item->actual_total ?? array_sum($actualMap));
    $pct = $planTotal > 0 ? round(($actualTotal / $planTotal) * 100) : 0;
@endphp

<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-header text-white d-flex flex-wrap justify-content-between align-items-center gap-2"
             style="background: linear-gradient(135deg, #103D16, #2E7D32); border-radius: 16px 16px 0 0;">
            <div>
                <h5 class="text-white mb-0">
                    <i class="fas fa-calendar-alt me-2"></i>Detail Jadwal Kegiatan
                </h5>
                <small class="text-white opacity-8">
                    {{ $divLabel }} &bull; {{ strtoupper($item->jenis_laporan) }}
                </small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('export-jadwal-ppt.download', ['week_start' => $downloadWeekStart]) }}" class="btn btn-light btn-sm fw-bold mb-0">
                    <i class="fas fa-file-powerpoint me-1 text-success"></i> Download PPT
                </a>
                <a href="{{ route('jadwal-kegiatan.edit', $item->id) }}" class="btn btn-warning btn-sm fw-bold mb-0">
                    <i class="fas fa-pen me-1"></i> Edit
                </a>
                <form method="POST" action="{{ route('jadwal-kegiatan.destroy', $item->id) }}" class="d-inline"
                      onsubmit="return confirm('Yakin ingin menghapus jadwal kegiatan ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm fw-bold mb-0">
                        <i class="fas fa-trash me-1"></i> Hapus
                    </button>
                </form>
                <a href="{{ route('jadwal-kegiatan') }}" class="btn btn-outline-light btn-sm fw-bold mb-0">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="p-3 rounded border bg-light h-100">
                        <small class="text-uppercase text-muted fw-bold d-block">Kategori</small>
                        <span class="fw-bold text-dark">{{ $item->kategori }}</span>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="p-3 rounded border bg-light h-100">
                        <small class="text-uppercase text-muted fw-bold d-block">Aktivitas / Kegiatan</small>
                        <span class="fw-bold text-dark">{{ $item->judul_kegiatan }}</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 rounded border bg-light h-100">
                        <small class="text-uppercase text-muted fw-bold d-block">Periode</small>
                        <span class="fw-bold text-dark">
                            {{ \Carbon\Carbon::parse($item->tanggal_mulai)->format('d M Y') }} &ndash;
                            {{ \Carbon\Carbon::parse($item->tanggal_selesai)->format('d M Y') }}
                        </span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 rounded border bg-light h-100">
                        <small class="text-uppercase text-muted fw-bold d-block">Progres Pekerjaan</small>
                        <span class="fw-bold text-dark">{{ $item->progres_pekerjaan ?: '-' }}</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 rounded border bg-light h-100">
                        <small class="text-uppercase text-muted fw-bold d-block">{{ $lastColLabel }}</small>
                        <span class="fw-bold text-dark">{{ $item->unit_atau_pic ?: '-' }}</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded border bg-light h-100">
                        <small class="text-uppercase text-muted fw-bold d-block">Keterangan</small>
                        <span class="text-dark">{{ $item->keterangan ?: '-' }}</span>
                    </div>
                </div>
            </div>

            <h6 class="fw-bold text-dark mb-2">Matriks Harian Plan vs Actual ({{ $period['month_header'] }} / Minggu {{ $period['roman_week'] }})</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-sm text-center align-middle" style="font-size: 0.82rem;">
                    <thead class="text-white" style="background-color: #103D16;">
                        <tr>
                            <th style="width: 100px;">Tipe</th>
                            @foreach($period['days'] as $d)
                                <th style="{{ $d['is_sunday'] ? 'background-color:#E01E26;' : '' }}">
                                    {{ $d['day_num'] }}
                                </th>
                            @endforeach
                            <th style="width: 90px;">Total</th>
                            <th style="width: 100px;">Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-bold" style="background-color:#FCE4D6;">Plan</td>
                            @foreach($period['days'] as $d)
                                @php $val = (int) ($planMap[$d['index']] ?? 0); @endphp
                                <td style="background-color: {{ $val > 0 ? '#FCE4D6' : '#FFFFFF' }};">{{ $val > 0 ? $val : '' }}</td>
                            @endforeach
                            <td class="fw-bold">{{ $planTotal }}</td>
                            <td rowspan="2" class="fw-bold fs-6">{{ $pct }}%</td>
                        </tr>
                        <tr>
                            <td class="fw-bold" style="background-color:#FFF3BF;">Actual</td>
                            @foreach($period['days'] as $d)
                                @php $val = (int) ($actualMap[$d['index']] ?? 0); @endphp
                                <td style="background-color: {{ $val > 0 ? '#FFFF00' : '#FFFFFF' }};">{{ $val > 0 ? $val : '' }}</td>
                            @endforeach
                            <td class="fw-bold">{{ $actualTotal }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
