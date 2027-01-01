<?php

namespace App\Services;

use App\Models\DokumentasiKegiatan;
use App\Models\JadwalKegiatan;
use App\Models\JenisKegiatanJadwal;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class JadwalKegiatanPptService
{
    public const DIVISI_EROSI = 'erosi_water_waste';
    public const DIVISI_REVEGETASI = 'revegetasi';

    private ?bool $cachedTableExists = null;
    private ?bool $cachedJenisTableExists = null;

    public const DIVISI_META = [
        self::DIVISI_EROSI => [
            'label' => 'Erosi, Sedimentasi, Water & Waste Management',
            'title_line_1' => 'EROSI, SEDIMENTASI',
            'title_line_2' => 'WATER & WASTE MANAGEMENT',
            'divider_title' => "EROSI SEDIMENTASI,\nWASTE & WATER MANAGEMENT",
            'last_col_label' => 'Unit',
            'categories' => [
                'Erosi & Sedimentasi',
                'Water Management',
                'Limbah B3',
                'Kegiatan lainnya',
            ],
        ],
        self::DIVISI_REVEGETASI => [
            'label' => 'Revegetasi',
            'title_line_1' => 'REVEGETASI',
            'title_line_2' => '',
            'divider_title' => "REKLAMASI &\nREVEGETASI",
            'last_col_label' => 'PIC',
            'categories' => [
                'Penataan Lahan',
                'Revegetasi',
                'Pengembangan Nursery',
                'Kegiatan lainnya',
            ],
        ],
    ];

    /**
     * Siapkan data lengkap untuk halaman builder & export PPT Weekly Meeting.
     */
    public function getWeeklyData(?string $weekStart = null): array
    {
        $realStart = $weekStart
            ? Carbon::parse($weekStart)->startOfWeek(Carbon::MONDAY)
            : Carbon::now()->startOfWeek(Carbon::MONDAY);
        $realEnd = (clone $realStart)->endOfWeek(Carbon::SUNDAY);

        $planStart = (clone $realStart)->addWeek();
        $planEnd = (clone $planStart)->endOfWeek(Carbon::SUNDAY);

        $realPeriod = $this->buildPeriodMeta($realStart, $realEnd);
        $planPeriod = $this->buildPeriodMeta($planStart, $planEnd);

        $sections = [
            'erosi_realisasi' => $this->loadSectionItems(self::DIVISI_EROSI, 'realisasi', $realStart, $realEnd),
            'erosi_rencana' => $this->loadSectionItems(self::DIVISI_EROSI, 'rencana', $planStart, $planEnd),
            'revegetasi_realisasi' => $this->loadSectionItems(self::DIVISI_REVEGETASI, 'realisasi', $realStart, $realEnd),
            'revegetasi_rencana' => $this->loadSectionItems(self::DIVISI_REVEGETASI, 'rencana', $planStart, $planEnd),
        ];

        $nextWeekErosiCount = $this->countWeekRecords(self::DIVISI_EROSI, $planStart, $planEnd);
        $nextWeekRevCount = $this->countWeekRecords(self::DIVISI_REVEGETASI, $planStart, $planEnd);

        $categoriesByDivisi = $this->getCategoriesByDivisi();
        $divisiMeta = self::DIVISI_META;
        foreach ($categoriesByDivisi as $divKey => $cats) {
            if (isset($divisiMeta[$divKey])) {
                $divisiMeta[$divKey]['categories'] = $cats;
            }
        }

        return [
            'week_start' => $realStart->format('Y-m-d'),
            'week_end' => $realEnd->format('Y-m-d'),
            'plan_week_start' => $planStart->format('Y-m-d'),
            'plan_week_end' => $planEnd->format('Y-m-d'),
            'tahun' => $planStart->year,
            'week_label' => $planPeriod['cover_week_label'],
            'realisasi_period' => $realPeriod,
            'rencana_period' => $planPeriod,
            'sections' => $sections,
            'next_week_count' => [
                'erosi' => $nextWeekErosiCount,
                'revegetasi' => $nextWeekRevCount,
                'total' => $nextWeekErosiCount + $nextWeekRevCount,
            ],
            'divisi_meta' => $divisiMeta,
            'categories_by_divisi' => $categoriesByDivisi,
            'jenis_kegiatan_records' => $this->getJenisKegiatanRecords(),
            'jenis_table_exists' => $this->hasJenisTable(),
            'photos' => $this->resolveWeeklyPhotos($realStart, $planEnd),
            'table_exists' => $this->hasJadwalTable(),
            'company_name' => 'Nusa Karya Arindo',
            'website' => 'https://environmentptnka.com/',
            'topics' => 'Waste Water Management | Reklamasi & Nursery',
        ];
    }

    public function buildPeriodMeta(Carbon $start, Carbon $end): array
    {
        $weekOfMonth = (int) ceil($start->day / 7);
        $ordinal = match ($weekOfMonth) {
            1 => '1st',
            2 => '2nd',
            3 => '3rd',
            default => $weekOfMonth . 'th',
        };
        $roman = match ($weekOfMonth) {
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            default => 'V',
        };

        $namaBulan = DashboardReportService::BULAN_NAMA[$start->month] ?? $start->format('F');
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $d = (clone $start)->addDays($i);
            $days[] = [
                'index' => $i + 1,
                'day_num' => (string) $d->day,
                'date' => $d->format('Y-m-d'),
                'is_sunday' => $d->dayOfWeekIso === 7,
            ];
        }

        return [
            'start' => $start->format('Y-m-d'),
            'end' => $end->format('Y-m-d'),
            'month_header' => $start->format('F-y'),
            'roman_week' => $roman,
            'cover_week_label' => "{$ordinal} Week Of {$namaBulan} {$start->year}",
            'date_range_label' => $start->format('d M') . ' - ' . $end->format('d M Y'),
            'days' => $days,
        ];
    }

    /**
     * Ambil daftar kegiatan dinamis per divisi dari DB (1 jadwal per minggu) atau contoh default.
     *
     * @return array<int, array<string, mixed>>
     */
    private function loadSectionItems(string $divisi, string $jenisLaporan, Carbon $start, Carbon $end): array
    {
        if ($this->hasJadwalTable()) {
            $baseQuery = JadwalKegiatan::query()
                ->where('divisi', $divisi)
                ->whereDate('tanggal_mulai', '<=', $end->format('Y-m-d'))
                ->whereDate('tanggal_selesai', '>=', $start->format('Y-m-d'));

            // Prioritaskan record sesuai jenis_laporan; jika tidak ada, gunakan record minggu tersebut tanpa perlu input ulang
            $records = (clone $baseQuery)
                ->where('jenis_laporan', $jenisLaporan)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get();

            if ($records->isEmpty()) {
                $records = $baseQuery
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get();
            }

            if ($records->isNotEmpty()) {
                $isRencana = $jenisLaporan === 'rencana';

                return $records->map(function (JadwalKegiatan $row) use ($isRencana) {
                    $planHarian = $this->normalizeDayMap($row->plan_harian);
                    $actualHarian = $isRencana
                        ? array_fill(1, 7, 0)
                        : $this->normalizeDayMap($row->actual_harian);
                    $planTotal = $row->plan_total ?? array_sum($planHarian);
                    $actualTotal = $isRencana ? 0 : ($row->actual_total ?? array_sum($actualHarian));

                    return [
                        'id' => $row->id,
                        'kategori' => $row->kategori,
                        'judul_kegiatan' => $row->judul_kegiatan,
                        'plan_harian' => $planHarian,
                        'actual_harian' => $actualHarian,
                        'plan_total' => (int) $planTotal,
                        'actual_total' => (int) $actualTotal,
                        'progres_pekerjaan' => (string) ($row->progres_pekerjaan ?? ''),
                        'keterangan' => (string) ($row->keterangan ?? ''),
                        'unit_atau_pic' => (string) ($row->unit_atau_pic ?? ''),
                    ];
                })->values()->all();
            }
        }

        return $this->defaultItemsFor($divisi, $jenisLaporan);
    }

    /**
     * Hitung jumlah record jadwal yang sudah tersimpan di database pada satu minggu & divisi.
     */
    private function countWeekRecords(string $divisi, Carbon $start, Carbon $end): int
    {
        if (!$this->hasJadwalTable()) {
            return 0;
        }

        try {
            return JadwalKegiatan::query()
                ->where('divisi', $divisi)
                ->whereDate('tanggal_mulai', '<=', $end->format('Y-m-d'))
                ->whereDate('tanggal_selesai', '>=', $start->format('Y-m-d'))
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Normalisasi array hari (indeks 1..7) menjadi array 7 elemen [1 => int, ..., 7 => int].
     *
     * @return array<int, int>
     */
    public function normalizeDayMap(mixed $raw): array
    {
        $map = array_fill(1, 7, 0);
        if (!is_array($raw)) {
            return $map;
        }

        foreach ($raw as $k => $v) {
            // Bisa berupa list indeks [1, 2, 3] atau associative [1 => 1, 2 => 1]
            if (is_int($k) && $k >= 0 && $k <= 6 && is_int($v) && $v >= 1 && $v <= 7 && !isset($raw[7])) {
                $map[$v] = 1;
                continue;
            }
            $dayIdx = (int) $k;
            if ($dayIdx >= 1 && $dayIdx <= 7) {
                $map[$dayIdx] = max(0, (int) $v);
            }
        }

        return $map;
    }

    /**
     * Contoh default sesuai gambar template (bisa diubah/ditambah/dihapus tiap minggu).
     *
     * @return array<int, array<string, mixed>>
     */
    public function defaultItemsFor(string $divisi, string $jenisLaporan): array
    {
        $isRencana = $jenisLaporan === 'rencana';

        if ($divisi === self::DIVISI_EROSI) {
            $items = [
                [
                    'kategori' => 'Erosi & Sedimentasi',
                    'judul_kegiatan' => 'Maintenance Settling Pond Rey',
                    'plan_harian' => [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 1],
                    'actual_harian' => $isRencana ? [] : [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 1],
                    'progres_pekerjaan' => 'Continue',
                    'keterangan' => 'Keruk & Loading Material',
                    'unit_atau_pic' => 'Exca AFB 265 PT SMA',
                ],
                [
                    'kategori' => 'Erosi & Sedimentasi',
                    'judul_kegiatan' => 'Maintenance Settling Pond Nabila',
                    'plan_harian' => [1 => 1, 2 => 1, 3 => 1, 4 => 0, 5 => 0, 6 => 0, 7 => 0],
                    'actual_harian' => $isRencana ? [] : [1 => 1, 2 => 1, 3 => 1, 4 => 0, 5 => 0, 6 => 0, 7 => 0],
                    'progres_pekerjaan' => '85%',
                    'keterangan' => 'Keruk & Loading Material',
                    'unit_atau_pic' => 'Exca 238 & LA 264 PT SMA',
                ],
                [
                    'kategori' => 'Water Management',
                    'judul_kegiatan' => 'Pengambilan & Pengujian Sampel Air',
                    'plan_harian' => [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 1],
                    'actual_harian' => $isRencana ? [] : [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 1],
                    'progres_pekerjaan' => 'Continue',
                    'keterangan' => 'Settling Pond Rey Nabila & Jetty Lama',
                    'unit_atau_pic' => 'Waste Management',
                ],
                [
                    'kategori' => 'Limbah B3',
                    'judul_kegiatan' => 'Limbah Masuk',
                    'plan_harian' => [1 => 0, 2 => 1, 3 => 0, 4 => 1, 5 => 0, 6 => 1, 7 => 0],
                    'actual_harian' => $isRencana ? [] : [1 => 0, 2 => 1, 3 => 0, 4 => 1, 5 => 0, 6 => 0, 7 => 0],
                    'progres_pekerjaan' => '',
                    'keterangan' => 'Kontraktor PT. NKA',
                    'unit_atau_pic' => 'Waste Management',
                ],
                [
                    'kategori' => 'Limbah B3',
                    'judul_kegiatan' => 'Sampah Domestik',
                    'plan_harian' => [1 => 0, 2 => 1, 3 => 0, 4 => 1, 5 => 0, 6 => 1, 7 => 0],
                    'actual_harian' => $isRencana ? [] : [1 => 0, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 0, 7 => 0],
                    'progres_pekerjaan' => '',
                    'keterangan' => 'Office, Site Moronopo & TPA Bomalolai',
                    'unit_atau_pic' => 'Waste Management',
                ],
                [
                    'kategori' => 'Kegiatan lainnya',
                    'judul_kegiatan' => 'Pemasangan Gorong2 Komp 4 dan 5',
                    'plan_harian' => [1 => 1, 2 => 1, 3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 0],
                    'actual_harian' => $isRencana ? [] : [1 => 1, 2 => 1, 3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 0],
                    'progres_pekerjaan' => 'Continue',
                    'keterangan' => 'Settling Pond Rey Kompartement 4 - 5',
                    'unit_atau_pic' => 'Waste Management',
                ],
            ];
        } else {
            $items = [
                [
                    'kategori' => 'Penataan Lahan',
                    'judul_kegiatan' => 'Regreding Quary Virgin',
                    'plan_harian' => [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 1],
                    'actual_harian' => $isRencana ? [] : [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 1],
                    'progres_pekerjaan' => '42%',
                    'keterangan' => 'Penataan Bench dan Jalan Akses Exca 242 & BD 35 PT SMA',
                    'unit_atau_pic' => 'Sukriwan',
                ],
                [
                    'kategori' => 'Penataan Lahan',
                    'judul_kegiatan' => 'Pancoran Atas',
                    'plan_harian' => [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 1],
                    'actual_harian' => $isRencana ? [] : [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 1],
                    'progres_pekerjaan' => '33%',
                    'keterangan' => 'Jaga Dumpingan Top Soil Exca 263 PT. SMA',
                    'unit_atau_pic' => 'Sukriwan',
                ],
                [
                    'kategori' => 'Revegetasi',
                    'judul_kegiatan' => 'Pemupukan NPK',
                    'plan_harian' => [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 0, 7 => 0],
                    'actual_harian' => $isRencana ? [] : [1 => 1, 2 => 1, 3 => 1, 4 => 0, 5 => 0, 6 => 0, 7 => 0],
                    'progres_pekerjaan' => 'Continue',
                    'keterangan' => 'sebanyak 1560, lokasi : WD Simpati, Lembah Simpati',
                    'unit_atau_pic' => 'Madzrul',
                ],
                [
                    'kategori' => 'Revegetasi',
                    'judul_kegiatan' => 'Penyiraman Tanaman',
                    'plan_harian' => [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 1],
                    'actual_harian' => $isRencana ? [] : [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 0],
                    'progres_pekerjaan' => 'Continue',
                    'keterangan' => 'Soka, Dams 1, Rumah2 NKA, Mawar Saka, Puncak Danis',
                    'unit_atau_pic' => 'Fauji',
                ],
                [
                    'kategori' => 'Pengembangan Nursery',
                    'judul_kegiatan' => 'Penyiraman Tanaman',
                    'plan_harian' => [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 1],
                    'actual_harian' => $isRencana ? [] : [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => 1, 7 => 0],
                    'progres_pekerjaan' => 'Continue',
                    'keterangan' => 'Penyiraman tanaman di Nursery',
                    'unit_atau_pic' => 'Fauji',
                ],
                [
                    'kategori' => 'Pengembangan Nursery',
                    'judul_kegiatan' => 'Housekeeping',
                    'plan_harian' => [1 => 0, 2 => 0, 3 => 0, 4 => 1, 5 => 0, 6 => 0, 7 => 0],
                    'actual_harian' => $isRencana ? [] : [1 => 0, 2 => 0, 3 => 0, 4 => 1, 5 => 0, 6 => 0, 7 => 0],
                    'progres_pekerjaan' => 'Continue',
                    'keterangan' => 'Pembersihan Areal Kerja di Nursery',
                    'unit_atau_pic' => 'Fauji',
                ],
                [
                    'kategori' => 'Kegiatan lainnya',
                    'judul_kegiatan' => 'Kegiatan Lain',
                    'plan_harian' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 0],
                    'actual_harian' => $isRencana ? [] : [1 => 0, 2 => 1, 3 => 1, 4 => 0, 5 => 1, 6 => 0, 7 => 0],
                    'progres_pekerjaan' => 'Continue',
                    'keterangan' => 'Support Bibit & Sosialisasi Lingkungan',
                    'unit_atau_pic' => 'All Team',
                ],
            ];
        }

        return array_map(function (array $item) {
            $plan = $this->normalizeDayMap($item['plan_harian']);
            $actual = $this->normalizeDayMap($item['actual_harian']);

            return [
                'id' => null,
                'kategori' => $item['kategori'],
                'judul_kegiatan' => $item['judul_kegiatan'],
                'plan_harian' => $plan,
                'actual_harian' => $actual,
                'plan_total' => array_sum($plan),
                'actual_total' => array_sum($actual),
                'progres_pekerjaan' => $item['progres_pekerjaan'],
                'keterangan' => $item['keterangan'],
                'unit_atau_pic' => $item['unit_atau_pic'],
            ];
        }, $items);
    }

    /**
     * Kumpulkan foto dari DokumentasiKegiatan minggu terkait, lalu lengkapi dengan foto slideshow lokal.
     *
     * @return array<int, array{path: string, caption: string}>
     */
    private function resolveWeeklyPhotos(Carbon $start, Carbon $end): array
    {
        $photos = [];
        $allowedExt = ['jpg', 'jpeg', 'png'];

        if ($this->hasJadwalTable()) {
            try {
                $docs = DokumentasiKegiatan::query()
                    ->whereBetween('tanggal', [
                        $start->copy()->subDays(14)->format('Y-m-d'),
                        $end->format('Y-m-d'),
                    ])
                    ->orderByDesc('tanggal')
                    ->limit(10)
                    ->get();

                foreach ($docs as $doc) {
                    $files = is_array($doc->file_dokumentasi) ? $doc->file_dokumentasi : [];
                    foreach ($files as $relPath) {
                        $ext = strtolower(pathinfo((string) $relPath, PATHINFO_EXTENSION));
                        if (!in_array($ext, $allowedExt, true)) {
                            continue;
                        }
                        $fullPath = storage_path('app/public/' . ltrim((string) $relPath, '/\\'));
                        if (is_file($fullPath)) {
                            $photos[] = [
                                'path' => $fullPath,
                                'caption' => $doc->judul . ($doc->lokasi ? ' (' . $doc->lokasi . ')' : ''),
                            ];
                            if (count($photos) >= 6) {
                                return $photos;
                            }
                        }
                    }
                }
            } catch (\Throwable) {
                // Abaikan jika tabel belum tersedia
            }
        }

        $fallbackDir = public_path('assets/img/slide-show');
        if (is_dir($fallbackDir)) {
            $files = glob($fallbackDir . DIRECTORY_SEPARATOR . '*.{jpg,jpeg,png}', GLOB_BRACE) ?: [];
            sort($files);
            foreach ($files as $idx => $file) {
                $photos[] = [
                    'path' => $file,
                    'caption' => 'Dokumentasi Kegiatan Lapangan #' . ($idx + 1),
                ];
                if (count($photos) >= 6) {
                    break;
                }
            }
        }

        return $photos;
    }

    private function hasJadwalTable(): bool
    {
        if ($this->cachedTableExists !== null) {
            return $this->cachedTableExists;
        }

        try {
            return $this->cachedTableExists = Schema::hasTable('jadwal_kegiatan');
        } catch (\Throwable) {
            return $this->cachedTableExists = false;
        }
    }

    public function hasJenisTable(): bool
    {
        if ($this->cachedJenisTableExists !== null) {
            return $this->cachedJenisTableExists;
        }

        try {
            return $this->cachedJenisTableExists = Schema::hasTable('jenis_kegiatan_jadwal');
        } catch (\Throwable) {
            return $this->cachedJenisTableExists = false;
        }
    }

    /**
     * Ambil daftar nama jenis kegiatan (kategori) per divisi dari database atau default.
     *
     * @return array<string, array<int, string>>
     */
    public function getCategoriesByDivisi(): array
    {
        $result = [];
        foreach (self::DIVISI_META as $divKey => $meta) {
            $result[$divKey] = $this->getCategoriesForDivisi($divKey);
        }

        return $result;
    }

    /**
     * Ambil daftar nama jenis kegiatan untuk satu divisi.
     *
     * @return array<int, string>
     */
    public function getCategoriesForDivisi(string $divisi): array
    {
        if ($this->hasJenisTable()) {
            try {
                $rows = JenisKegiatanJadwal::query()
                    ->where('divisi', $divisi)
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->pluck('nama')
                    ->all();

                if (!empty($rows)) {
                    return $rows;
                }
            } catch (\Throwable) {
                // Fallback ke default
            }
        }

        return self::DIVISI_META[$divisi]['categories'] ?? [];
    }

    /**
     * Ambil daftar record jenis kegiatan per divisi untuk UI manajemen (Tambah/Edit/Hapus).
     *
     * @return array<string, array<int, array{id: ?int, divisi: string, nama: string, urutan: int}>>
     */
    public function getJenisKegiatanRecords(): array
    {
        $result = [];
        $hasTable = $this->hasJenisTable();

        foreach (self::DIVISI_META as $divKey => $meta) {
            $records = [];
            if ($hasTable) {
                try {
                    $dbRows = JenisKegiatanJadwal::query()
                        ->where('divisi', $divKey)
                        ->orderBy('urutan')
                        ->orderBy('id')
                        ->get();

                    foreach ($dbRows as $row) {
                        $records[] = [
                            'id' => (int) $row->id,
                            'divisi' => (string) $row->divisi,
                            'nama' => (string) $row->nama,
                            'urutan' => (int) $row->urutan,
                        ];
                    }
                } catch (\Throwable) {
                    $records = [];
                }
            }

            if (empty($records)) {
                foreach ($meta['categories'] as $idx => $catName) {
                    $records[] = [
                        'id' => null,
                        'divisi' => $divKey,
                        'nama' => $catName,
                        'urutan' => $idx + 1,
                    ];
                }
            }

            $result[$divKey] = $records;
        }

        return $result;
    }

    /**
     * Seed jenis kegiatan default ke database jika divisi tersebut masih kosong.
     */
    public function ensureDefaultCategoriesSeeded(string $divisi): void
    {
        if (!$this->hasJenisTable()) {
            return;
        }

        $exists = JenisKegiatanJadwal::query()->where('divisi', $divisi)->exists();
        if ($exists) {
            return;
        }

        $defaults = self::DIVISI_META[$divisi]['categories'] ?? [];
        foreach ($defaults as $idx => $nama) {
            JenisKegiatanJadwal::firstOrCreate(
                ['divisi' => $divisi, 'nama' => $nama],
                ['urutan' => $idx + 1]
            );
        }
    }
}
