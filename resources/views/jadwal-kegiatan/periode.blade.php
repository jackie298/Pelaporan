@extends('layouts.user_type.auth')

@section('content')
<div class="container-fluid py-4">
    @if(session('success'))
        <div class="alert alert-success text-white alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-header text-white d-flex flex-wrap justify-content-between align-items-center gap-2"
             style="background: linear-gradient(135deg, #103D16, #2E7D32); border-radius: 16px 16px 0 0;">
            <div>
                <h5 class="text-white mb-0">
                    <i class="fas fa-calendar-week me-2"></i>
                    Jadwal Kegiatan Periode {{ \Carbon\Carbon::parse($mulai)->format('d M Y') }} &ndash; {{ \Carbon\Carbon::parse($selesai)->format('d M Y') }}
                </h5>
                <small class="text-white opacity-8">
                    {{ $period['month_header'] }} &bull; Minggu {{ $period['roman_week'] }} &bull; {{ $items->count() }} Aktivitas Tersimpan
                </small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('export-jadwal-ppt.download', ['week_start' => $weekStartForPpt]) }}" class="btn btn-light btn-sm fw-bold mb-0">
                    <i class="fas fa-file-powerpoint me-1 text-success"></i> Download PPT
                </a>
                <a href="{{ route('export-jadwal-ppt', ['week_start' => $weekStartForPpt]) }}" class="btn btn-warning btn-sm fw-bold mb-0">
                    <i class="fas fa-pen me-1"></i> Edit Periode
                </a>
                <form method="POST" action="{{ route('jadwal-kegiatan.periode.destroy', ['mulai' => $mulai, 'selesai' => $selesai]) }}"
                      class="d-inline" onsubmit="return confirm('Hapus seluruh kegiatan pada periode ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm fw-bold mb-0">
                        <i class="fas fa-trash me-1"></i> Hapus Periode
                    </button>
                </form>
                <a href="{{ route('jadwal-kegiatan') }}" class="btn btn-outline-light btn-sm fw-bold mb-0">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>

        <div class="card-body">
            @foreach($groupedItems as $groupKey => $groupRows)
                @php
                    [$divKey, $jenis] = explode('|', $groupKey);
                    $divLabel = $divisiMeta[$divKey]['label'] ?? $divKey;
                    $lastColLabel = $divisiMeta[$divKey]['last_col_label'] ?? 'Unit / PIC';
                @endphp

                <div class="mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <span class="badge bg-gradient-{{ $jenis === 'realisasi' ? 'primary' : 'warning' }} me-1">
                                {{ strtoupper($jenis) }}
                            </span>
                            {{ $divLabel }}
                        </h6>
                        <small class="text-muted">{{ $groupRows->count() }} kegiatan</small>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 0.78rem;">
                            <thead class="text-white text-center" style="background-color: #103D16;">
                                <tr>
                                    <th style="width: 36px;">No</th>
                                    <th style="min-width: 130px;">Kategori</th>
                                    <th style="min-width: 190px;">Aktivitas / Kegiatan</th>
                                    <th style="width: 55px;">Tipe</th>
                                    @foreach($period['days'] as $dayInfo)
                                        <th style="width: 32px; {{ $dayInfo['is_sunday'] ? 'background-color:#E01E26;' : '' }}">
                                            {{ $dayInfo['day_num'] }}
                                        </th>
                                    @endforeach
                                    <th style="width: 50px;">Total</th>
                                    <th style="width: 55px;">%</th>
                                    <th style="min-width: 85px;">Progres</th>
                                    <th style="min-width: 150px;">Keterangan</th>
                                    <th style="min-width: 100px;">{{ $lastColLabel }}</th>
                                    <th style="width: 110px;">Aksi Item</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($groupRows as $idx => $item)
                                    @php
                                        $planMap = $service->normalizeDayMap($item->plan_harian);
                                        $actualMap = $service->normalizeDayMap($item->actual_harian);
                                        $planTotal = (int) ($item->plan_total ?? array_sum($planMap));
                                        $actualTotal = (int) ($item->actual_total ?? array_sum($actualMap));
                                        $pct = $planTotal > 0 ? round(($actualTotal / $planTotal) * 100) : 0;
                                    @endphp
                                    <tr>
                                        <td rowspan="2" class="text-center fw-bold">{{ $idx + 1 }}</td>
                                        <td rowspan="2" class="fw-bold text-success">{{ $item->kategori }}</td>
                                        <td rowspan="2" class="fw-bold text-dark">{{ $item->judul_kegiatan }}</td>
                                        <td class="text-center fst-italic" style="background-color:#FCE4D6;">Plan</td>
                                        @foreach($period['days'] as $d)
                                            @php $pv = (int) ($planMap[$d['index']] ?? 0); @endphp
                                            <td class="text-center" style="background-color: {{ $pv > 0 ? '#FCE4D6' : '#FFFFFF' }};">
                                                {{ $pv > 0 ? $pv : '' }}
                                            </td>
                                        @endforeach
                                        <td class="text-center fw-bold">{{ $planTotal }}</td>
                                        <td rowspan="2" class="text-center fw-bold">{{ $pct }}%</td>
                                        <td rowspan="2" class="text-center">{{ $item->progres_pekerjaan ?: '-' }}</td>
                                        <td rowspan="2">{{ $item->keterangan ?: '-' }}</td>
                                        <td rowspan="2" class="text-center">{{ $item->unit_atau_pic ?: '-' }}</td>
                                        <td rowspan="2" class="text-center">
                                            <div class="d-inline-flex gap-1">
                                                <a href="{{ route('jadwal-kegiatan.show', $item->id) }}" class="btn btn-xs btn-info px-2 py-1 mb-0" title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('jadwal-kegiatan.edit', $item->id) }}" class="btn btn-xs btn-warning px-2 py-1 mb-0" title="Edit">
                                                    <i class="fas fa-pen"></i>
                                                </a>
                                                <form method="POST" action="{{ route('jadwal-kegiatan.destroy', $item->id) }}"
                                                      class="d-inline" onsubmit="return confirm('Hapus aktivitas ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-xs btn-danger px-2 py-1 mb-0" title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-center fst-italic" style="background-color:#FFF3BF;">Actual</td>
                                        @foreach($period['days'] as $d)
                                            @php $av = (int) ($actualMap[$d['index']] ?? 0); @endphp
                                            <td class="text-center fw-bold" style="background-color: {{ $av > 0 ? '#FFFF00' : '#FFFFFF' }};">
                                                {{ $av > 0 ? $av : '' }}
                                            </td>
                                        @endforeach
                                        <td class="text-center fw-bold">{{ $actualTotal }}</td>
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
@endsection
