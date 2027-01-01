@extends('layouts.user_type.auth')

@section('content')
@php
    $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
@endphp

<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-header text-white d-flex justify-content-between align-items-center"
             style="background: linear-gradient(135deg, #103D16, #2E7D32); border-radius: 16px 16px 0 0;">
            <div>
                <h5 class="text-white mb-0">
                    <i class="fas fa-edit me-2"></i>Edit Jadwal Kegiatan
                </h5>
                <small class="text-white opacity-8">{{ $item->judul_kegiatan }}</small>
            </div>
            <a href="{{ route('jadwal-kegiatan') }}" class="btn btn-light btn-sm fw-bold mb-0">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger text-white">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('jadwal-kegiatan.update', $item->id) }}">
                @csrf
                @method('PUT')

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label text-xs text-uppercase fw-bold">Divisi *</label>
                        <select name="divisi" class="form-select" required>
                            @foreach($divisiMeta as $key => $meta)
                                <option value="{{ $key }}" {{ old('divisi', $item->divisi) === $key ? 'selected' : '' }}>
                                    {{ $meta['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-xs text-uppercase fw-bold">Jenis Laporan *</label>
                        <select name="jenis_laporan" class="form-select" required>
                            <option value="realisasi" {{ old('jenis_laporan', $item->jenis_laporan) === 'realisasi' ? 'selected' : '' }}>Realisasi Kegiatan</option>
                            <option value="rencana" {{ old('jenis_laporan', $item->jenis_laporan) === 'rencana' ? 'selected' : '' }}>Rencana Kegiatan</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-xs text-uppercase fw-bold">Jenis / Kategori *</label>
                        @php
                            $selectedKat = old('kategori', $item->kategori);
                            $editCatOptions = $categories ?? [];
                            if ($selectedKat && !in_array($selectedKat, $editCatOptions, true)) {
                                $editCatOptions[] = $selectedKat;
                            }
                        @endphp
                        <select name="kategori" class="form-select" required>
                            @foreach($editCatOptions as $cat)
                                <option value="{{ $cat }}" {{ $selectedKat === $cat ? 'selected' : '' }}>
                                    {{ $cat }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label text-xs text-uppercase fw-bold">Aktivitas / Kegiatan *</label>
                        <input type="text" name="judul_kegiatan" class="form-control"
                               value="{{ old('judul_kegiatan', $item->judul_kegiatan) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-xs text-uppercase fw-bold">Tanggal Mulai *</label>
                        <input type="date" name="tanggal_mulai" class="form-control"
                               value="{{ old('tanggal_mulai', \Carbon\Carbon::parse($item->tanggal_mulai)->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-xs text-uppercase fw-bold">Tanggal Selesai *</label>
                        <input type="date" name="tanggal_selesai" class="form-control"
                               value="{{ old('tanggal_selesai', \Carbon\Carbon::parse($item->tanggal_selesai)->format('Y-m-d')) }}" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-xs text-uppercase fw-bold">Progres Pekerjaan</label>
                        <input type="text" name="progres_pekerjaan" class="form-control"
                               value="{{ old('progres_pekerjaan', $item->progres_pekerjaan) }}" placeholder="Continue / Close / 85%">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-xs text-uppercase fw-bold">Unit / PIC</label>
                        <input type="text" name="unit_atau_pic" class="form-control"
                               value="{{ old('unit_atau_pic', $item->unit_atau_pic) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-xs text-uppercase fw-bold">Keterangan</label>
                        <input type="text" name="keterangan" class="form-control"
                               value="{{ old('keterangan', $item->keterangan) }}">
                    </div>
                </div>

                <h6 class="fw-bold text-dark mb-2">Jadwal Harian (Plan &amp; Actual)</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered table-sm text-center align-middle" style="font-size: 0.82rem;">
                        <thead class="text-white" style="background-color: #103D16;">
                            <tr>
                                <th style="width: 110px;">Tipe</th>
                                @foreach($dayNames as $dNum => $dName)
                                    <th>{{ $dName }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-bold" style="background-color:#FCE4D6;">Plan</td>
                                @foreach($dayNames as $dNum => $dName)
                                    <td style="background-color:#FCE4D6;">
                                        <input type="checkbox" class="form-check-input"
                                               name="plan_harian[{{ $dNum }}]" value="1"
                                               {{ ((int) ($planMap[$dNum] ?? 0)) > 0 ? 'checked' : '' }}>
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <td class="fw-bold" style="background-color:#FFF3BF;">Actual</td>
                                @foreach($dayNames as $dNum => $dName)
                                    <td style="background-color:#FFF3BF;">
                                        <input type="checkbox" class="form-check-input"
                                               name="actual_harian[{{ $dNum }}]" value="1"
                                               {{ ((int) ($actualMap[$dNum] ?? 0)) > 0 ? 'checked' : '' }}>
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('jadwal-kegiatan') }}" class="btn btn-outline-secondary mb-0">Batal</a>
                    <button type="submit" class="btn bg-gradient-success fw-bold mb-0">
                        <i class="fas fa-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
