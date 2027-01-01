<?php

namespace App\Services;

use App\Models\DokumentasiKegiatan;
use App\Models\Reklamasi;
use App\Models\RencanaReklamasi;
use App\Models\RencanaRevegetasi;
use App\Models\Revegetasi;
use App\Models\WasteWaterManagement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardReportService
{
    public const BULAN_KEYS = [
        'januari', 'februari', 'maret', 'april', 'mei', 'juni',
        'juli', 'agustus', 'september', 'oktober', 'november', 'desember',
    ];

    public const BULAN_SINGKAT = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    public const BULAN_NAMA = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public const SETTLING_PONDS = [
        'Settling Pond Rey Nabila',
        'Settling Pond Jetty Lama',
    ];

    public const BM_TSS = 75.0;
    public const BM_PH_ATAS = 9.0;
    public const BM_PH_BAWAH = 6.0;
    public const LUAS_PER_POHON_M2 = 9.09;

    /**
     * Ambil data Monitoring & Evaluasi (Reklamasi, Penanaman, & Kualitas Air Limbah) untuk export PPT.
     */
    public function getMonevData(int $tahun, int $bulan): array
    {
        $bulan = max(1, min(12, $bulan));

        $targetReklamasi = $this->resolveMonthlyTargets(RencanaReklamasi::class, $tahun, true);
        $realisasiReklamasiRaw = Reklamasi::query()
            ->selectRaw('MONTH(tanggal_reklamasi) as bulan, SUM(luas_direklamasi) as total')
            ->whereYear('tanggal_reklamasi', $tahun)
            ->whereMonth('tanggal_reklamasi', '<=', $bulan)
            ->groupBy('bulan')
            ->pluck('total', 'bulan')
            ->toArray();

        $realisasiReklamasi = [];
        for ($m = 1; $m <= 12; $m++) {
            $realisasiReklamasi[] = $m <= $bulan
                ? round((float) ($realisasiReklamasiRaw[$m] ?? 0), 2)
                : null;
        }

        $totalTargetReklamasi = round(array_sum($targetReklamasi), 2);
        $totalRealisasiReklamasi = round(array_sum(array_filter($realisasiReklamasi, fn ($v) => $v !== null)), 2);
        $persenReklamasi = $totalTargetReklamasi > 0
            ? round(($totalRealisasiReklamasi / $totalTargetReklamasi) * 100, 2)
            : 0.0;

        $targetPenanaman = $this->resolveMonthlyTargets(RencanaRevegetasi::class, $tahun, false);
        $realisasiPenanamanRaw = Revegetasi::query()
            ->selectRaw('MONTH(tanggal_monitoring) as bulan, SUM(jumlah_tanaman) as total')
            ->whereYear('tanggal_monitoring', $tahun)
            ->whereMonth('tanggal_monitoring', '<=', $bulan)
            ->groupBy('bulan')
            ->pluck('total', 'bulan')
            ->toArray();

        $realisasiPenanaman = [];
        for ($m = 1; $m <= 12; $m++) {
            $realisasiPenanaman[] = $m <= $bulan
                ? (int) ($realisasiPenanamanRaw[$m] ?? 0)
                : null;
        }

        $totalTargetPenanaman = (int) array_sum($targetPenanaman);
        $totalRealisasiPenanaman = (int) array_sum(array_filter($realisasiPenanaman, fn ($v) => $v !== null));
        $persenPenanaman = $totalTargetPenanaman > 0
            ? round(($totalRealisasiPenanaman / $totalTargetPenanaman) * 100, 2)
            : 0.0;

        $waterQuality = [];
        foreach (self::SETTLING_PONDS as $lokasi) {
            $waterQuality[] = $this->getWaterQualityByLocation($lokasi, $tahun, $bulan);
        }

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'nama_bulan' => self::BULAN_NAMA[$bulan],
            'labels' => self::BULAN_SINGKAT,
            'reklamasi' => [
                'target' => $targetReklamasi,
                'realisasi' => $realisasiReklamasi,
                'total_target' => $totalTargetReklamasi,
                'total_realisasi' => $totalRealisasiReklamasi,
                'persentase' => $persenReklamasi,
            ],
            'penanaman' => [
                'target' => $targetPenanaman,
                'realisasi' => $realisasiPenanaman,
                'total_target' => $totalTargetPenanaman,
                'total_realisasi' => $totalRealisasiPenanaman,
                'persentase' => $persenPenanaman,
            ],
            'perawatan_tanaman' => $this->getPerawatanTanamanData($tahun, $bulan),
            'water_quality' => $waterQuality,
        ];
    }

    /**
     * Hitung luas perawatan tanaman (ha) multi-tahun dari jumlah_tanaman * 9.09 / 10000.
     */
    private function getPerawatanTanamanData(int $tahun, int $bulan): array
    {
        $rows = Revegetasi::query()
            ->selectRaw('YEAR(tanggal_monitoring) as yr, MONTH(tanggal_monitoring) as mo, SUM(COALESCE(jumlah_tanaman, 0)) as total_pohon')
            ->whereYear('tanggal_monitoring', '<=', $tahun)
            ->groupByRaw('YEAR(tanggal_monitoring), MONTH(tanggal_monitoring)')
            ->orderByRaw('YEAR(tanggal_monitoring) asc, MONTH(tanggal_monitoring) asc')
            ->get();

        $years = $rows->pluck('yr')->unique()->map(fn ($y) => (int) $y)->values()->all();
        if (empty($years)) {
            $years = [$tahun];
        }

        // Ambil maksimal 5 tahun terakhir agar grafik dan tabel tetap proporsional
        if (count($years) > 5) {
            $years = array_slice($years, -5);
        }

        $lookup = [];
        foreach ($rows as $r) {
            $lookup[(int) $r->yr][(int) $r->mo] = (int) $r->total_pohon;
        }

        $seriesByYear = [];
        $totalSdBulan = 0.0;

        foreach ($years as $yr) {
            $monthlyHa = [];
            for ($m = 1; $m <= 12; $m++) {
                if ($m <= $bulan) {
                    $pohon = $lookup[$yr][$m] ?? 0;
                    $ha = $pohon > 0 ? round(($pohon * self::LUAS_PER_POHON_M2) / 10000, 3) : null;
                    $monthlyHa[] = $ha;
                } else {
                    $monthlyHa[] = null;
                }
            }

            $yearTotal = round(array_sum(array_filter($monthlyHa, fn ($v) => $v !== null)), 3);
            $totalSdBulan += $yearTotal;

            $seriesByYear[] = [
                'tahun' => $yr,
                'values' => $monthlyHa,
                'total' => $yearTotal,
            ];
        }

        $totalPohonAllYears = (float) Revegetasi::query()->sum('jumlah_tanaman');
        $totalAllYearsHa = round(($totalPohonAllYears * self::LUAS_PER_POHON_M2) / 10000, 3);
        $totalSdBulanRounded = round($totalSdBulan, 2);
        $persentase = $totalAllYearsHa > 0
            ? round(($totalSdBulan / $totalAllYearsHa) * 100, 1)
            : 0.0;

        return [
            'bulan_labels' => array_values(self::BULAN_NAMA),
            'years' => $seriesByYear,
            'total_sd_bulan' => $totalSdBulanRounded,
            'total_all_years' => round($totalAllYearsHa, 2),
            'persentase' => $persentase,
        ];
    }

    /**
     * Ambil data harian TSS & pH beserta foto dokumentasi untuk satu lokasi Settling Pond.
     */
    private function getWaterQualityByLocation(string $lokasi, int $tahun, int $bulan): array
    {
        $daysInMonth = Carbon::createFromDate($tahun, $bulan, 1)->daysInMonth;
        $days = array_map('strval', range(1, $daysInMonth));

        $baseQuery = WasteWaterManagement::query()
            ->where('lokasi_sampling', $lokasi)
            ->whereYear('tanggal_sampling', $tahun)
            ->whereMonth('tanggal_sampling', $bulan);

        // Prioritaskan data sampler outlet (sesuai evaluasi baku mutu), fallback ke semua sampler jika belum ada outlet
        $hasOutlet = (clone $baseQuery)->where('sampler', 'outlet')->exists();
        if ($hasOutlet) {
            $baseQuery->where('sampler', 'outlet');
        }

        $dailyRecords = $baseQuery
            ->selectRaw('DAY(tanggal_sampling) as hari, AVG(tss) as avg_tss, AVG(ph) as avg_ph')
            ->groupBy('hari')
            ->get()
            ->keyBy('hari');

        $tss = [];
        $ph = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $row = $dailyRecords->get($d);
            $tss[] = ($row && $row->avg_tss !== null) ? round((float) $row->avg_tss, 2) : null;
            $ph[] = ($row && $row->avg_ph !== null) ? round((float) $row->avg_ph, 1) : null;
        }

        return [
            'lokasi' => $lokasi,
            'days' => $days,
            'tss' => $tss,
            'ph' => $ph,
            'bm_tss' => self::BM_TSS,
            'bm_ph_atas' => self::BM_PH_ATAS,
            'bm_ph_bawah' => self::BM_PH_BAWAH,
            'photos' => $this->resolveLocationPhotos($lokasi, $tahun, $bulan),
        ];
    }

    /**
     * Cari maksimal 2 foto dokumentasi kegiatan pada lokasi dan periode terkait.
     *
     * @return array<int, string>
     */
    private function resolveLocationPhotos(string $lokasi, int $tahun, int $bulan): array
    {
        $keyword = trim(str_ireplace('Settling Pond', '', $lokasi));
        if ($keyword === '') {
            $keyword = $lokasi;
        }

        $docs = DokumentasiKegiatan::query()
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->where(function ($q) use ($lokasi, $keyword) {
                $q->where('lokasi', 'like', "%{$lokasi}%")
                    ->orWhere('lokasi', 'like', "%{$keyword}%")
                    ->orWhere('judul', 'like', "%{$keyword}%");
            })
            ->orderByDesc('tanggal')
            ->limit(5)
            ->get();

        $photos = [];
        $allowedExt = ['jpg', 'jpeg', 'png'];

        foreach ($docs as $doc) {
            $files = is_array($doc->file_dokumentasi) ? $doc->file_dokumentasi : [];
            foreach ($files as $relPath) {
                $ext = strtolower(pathinfo((string) $relPath, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExt, true)) {
                    continue;
                }
                $fullPath = storage_path('app/public/' . ltrim((string) $relPath, '/\\'));
                if (is_file($fullPath)) {
                    $photos[] = $fullPath;
                    if (count($photos) >= 2) {
                        return $photos;
                    }
                }
            }
        }

        return $photos;
    }

    /**
     * Ambil target bulanan dari model Rencana (agregasi per lokasi atau nasional).
     *
     * @return array<int, float|int>
     */
    private function resolveMonthlyTargets(string $modelClass, int $tahun, bool $asFloat): array
    {
        $rencanaLokasi = $modelClass::tahun($tahun)->denganLokasi()->get();
        $totals = array_fill(0, 12, $asFloat ? 0.0 : 0);

        if ($rencanaLokasi->isNotEmpty()) {
            foreach ($rencanaLokasi as $row) {
                foreach (self::BULAN_KEYS as $index => $key) {
                    $val = $row->{$key} ?? 0;
                    $totals[$index] += $asFloat ? (float) $val : (int) $val;
                }
            }

            return $asFloat ? array_map(fn ($v) => round($v, 2), $totals) : $totals;
        }

        $rencanaNasional = $modelClass::tahun($tahun)->tanpaLokasi()->first();
        if ($rencanaNasional) {
            foreach (self::BULAN_KEYS as $index => $key) {
                $val = $rencanaNasional->{$key} ?? 0;
                $totals[$index] = $asFloat ? round((float) $val, 2) : (int) $val;
            }
        }

        return $totals;
    }

    /**
     * Query ringkas data reklamasi berdasarkan rentang tanggal.
     */
    public function getData(string $start, string $end): array
    {
        $query = DB::table('reklamasi')
            ->whereNull('deleted_at')
            ->whereBetween('tanggal_reklamasi', [$start, $end]);

        $total = (clone $query)->count();
        $selesai = (clone $query)->where('status_kesesuaian', 'sesuai')->count();
        $proses = (clone $query)->where('status_kesesuaian', 'tidak_sesuai')->count();
        $rataRata = (clone $query)->avg('luas_direklamasi');

        $monthlyData = (clone $query)
            ->selectRaw('YEAR(tanggal_reklamasi) as tahun, MONTH(tanggal_reklamasi) as bulan, COUNT(*) as total')
            ->groupByRaw('YEAR(tanggal_reklamasi), MONTH(tanggal_reklamasi)')
            ->orderByRaw('YEAR(tanggal_reklamasi), MONTH(tanggal_reklamasi)')
            ->get();

        $labels = [];
        $values = [];

        foreach ($monthlyData as $item) {
            $labels[] = sprintf('%02d/%d', $item->bulan, $item->tahun);
            $values[] = (int) $item->total;
        }

        return [
            'start' => $start,
            'end' => $end,
            'total' => $total,
            'selesai' => $selesai,
            'proses' => $proses,
            'rata_rata' => round((float) $rataRata, 2),
            'labels' => $labels,
            'values' => $values,
        ];
    }
}
