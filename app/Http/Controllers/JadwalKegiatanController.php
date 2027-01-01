<?php

namespace App\Http\Controllers;

use App\Models\JadwalKegiatan;
use App\Models\JenisKegiatanJadwal;
use App\Services\JadwalKegiatanPptService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpPresentation\DocumentLayout;
use PhpOffice\PhpPresentation\IOFactory;
use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\Shape\AutoShape;
use PhpOffice\PhpPresentation\Shape\Drawing\File as DrawingFile;
use PhpOffice\PhpPresentation\Slide;
use PhpOffice\PhpPresentation\Style\Alignment;
use PhpOffice\PhpPresentation\Style\Border;
use PhpOffice\PhpPresentation\Style\Color;
use PhpOffice\PhpPresentation\Style\Fill;

class JadwalKegiatanController extends Controller
{
    private const DARK_GREEN = 'FF103D16';
    private const HERO_DARK_GREEN = 'FF0E3B16';
    private const LIGHT_GREEN = 'FF8CD156';
    private const BAR_LIGHT_GREEN = 'FFA6DF80';
    private const PALE_GREEN = 'FFD4F0BA';
    private const CATEGORY_GREEN = 'FFC6E0B4';
    private const PLAN_PEACH = 'FFFCE4D6';
    private const ACTUAL_YELLOW = 'FFFFFF00';
    private const SUNDAY_RED = 'FFE01E26';
    private const TEXT_DARK = 'FF243447';
    private const TEXT_MUTED = 'FF595959';
    private const WHITE = 'FFFFFFFF';
    private const GRID_BORDER = 'FFBFBFBF';

    public function index(Request $request, JadwalKegiatanPptService $service)
    {
        $data = $service->getWeeklyData($request->input('week_start'));

        return view('export.export-jadwal-ppt', compact('data'));
    }

    public function list(Request $request)
    {
        $tableExists = Schema::hasTable('jadwal_kegiatan');
        $viewMode = $request->input('mode') === 'periode' ? 'periode' : 'kegiatan';
        $jadwalData = collect();
        $stats = [
            'total_periode' => 0,
            'total_aktivitas' => 0,
            'total_plan' => 0,
            'total_actual' => 0,
            'avg_persen' => 0,
            'latest_periode' => '-',
        ];

        if ($tableExists) {
            $query = JadwalKegiatan::query();

            if ($request->filled('search')) {
                $s = $request->search;
                $query->where(function ($q) use ($s) {
                    $q->where('judul_kegiatan', 'like', "%{$s}%")
                        ->orWhere('kategori', 'like', "%{$s}%")
                        ->orWhere('keterangan', 'like', "%{$s}%")
                        ->orWhere('unit_atau_pic', 'like', "%{$s}%");
                });
            }

            if ($request->filled('divisi')) {
                $query->where('divisi', $request->divisi);
            }

            if ($request->filled('jenis_laporan')) {
                $query->where('jenis_laporan', $request->jenis_laporan);
            }

            if ($request->filled('tanggal_dari')) {
                $query->whereDate('tanggal_selesai', '>=', $request->tanggal_dari);
            }

            if ($request->filled('tanggal_sampai')) {
                $query->whereDate('tanggal_mulai', '<=', $request->tanggal_sampai);
            }

            $allStatsRow = JadwalKegiatan::query()
                ->selectRaw('
                    COUNT(*) as total_aktivitas,
                    SUM(COALESCE(plan_total, 0)) as total_plan,
                    SUM(COALESCE(actual_total, 0)) as total_actual,
                    COUNT(DISTINCT CONCAT(tanggal_mulai, "_", tanggal_selesai)) as total_periode
                ')
                ->first();

            $latestRow = JadwalKegiatan::query()
                ->select('tanggal_mulai', 'tanggal_selesai')
                ->orderByDesc('tanggal_mulai')
                ->first();

            $totalPlanAll = (int) ($allStatsRow->total_plan ?? 0);
            $totalActualAll = (int) ($allStatsRow->total_actual ?? 0);

            $stats = [
                'total_periode' => (int) ($allStatsRow->total_periode ?? 0),
                'total_aktivitas' => (int) ($allStatsRow->total_aktivitas ?? 0),
                'total_plan' => $totalPlanAll,
                'total_actual' => $totalActualAll,
                'avg_persen' => $totalPlanAll > 0 ? round(($totalActualAll / $totalPlanAll) * 100) : 0,
                'latest_periode' => $latestRow
                    ? Carbon::parse($latestRow->tanggal_mulai)->format('d M') . ' – ' . Carbon::parse($latestRow->tanggal_selesai)->format('d M Y')
                    : '-',
            ];

            if ($viewMode === 'periode') {
                $jadwalData = $query
                    ->selectRaw('
                        tanggal_mulai,
                        tanggal_selesai,
                        COUNT(*) as total_kegiatan,
                        SUM(COALESCE(plan_total, 0)) as total_plan,
                        SUM(COALESCE(actual_total, 0)) as total_actual,
                        GROUP_CONCAT(DISTINCT divisi ORDER BY divisi SEPARATOR ",") as divisi_list,
                        GROUP_CONCAT(DISTINCT jenis_laporan ORDER BY jenis_laporan SEPARATOR ",") as jenis_list,
                        GROUP_CONCAT(DISTINCT kategori ORDER BY kategori SEPARATOR ", ") as kategori_list
                    ')
                    ->groupBy('tanggal_mulai', 'tanggal_selesai')
                    ->orderByDesc('tanggal_mulai')
                    ->orderByDesc('tanggal_selesai')
                    ->paginate(15)
                    ->withQueryString();
            } else {
                $jadwalData = $query
                    ->orderByDesc('tanggal_mulai')
                    ->orderBy('divisi')
                    ->orderBy('jenis_laporan')
                    ->orderBy('urutan')
                    ->orderByDesc('id')
                    ->paginate(15)
                    ->withQueryString();
            }
        }

        return view('jadwal-kegiatan.index', [
            'jadwalData' => $jadwalData,
            'tableExists' => $tableExists,
            'viewMode' => $viewMode,
            'stats' => $stats,
            'divisiMeta' => JadwalKegiatanPptService::DIVISI_META,
        ]);
    }

    public function showPeriode(string $mulai, string $selesai, JadwalKegiatanPptService $service)
    {
        $items = JadwalKegiatan::query()
            ->whereDate('tanggal_mulai', $mulai)
            ->whereDate('tanggal_selesai', $selesai)
            ->orderBy('divisi')
            ->orderBy('jenis_laporan')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            return redirect()
                ->route('jadwal-kegiatan')
                ->with('error', 'Data jadwal kegiatan untuk periode tersebut tidak ditemukan.');
        }

        $period = $service->buildPeriodMeta(
            Carbon::parse($mulai)->startOfWeek(Carbon::MONDAY),
            Carbon::parse($mulai)->endOfWeek(Carbon::SUNDAY)
        );

        $hasRealisasi = $items->contains('jenis_laporan', 'realisasi');
        $weekStartForPpt = $hasRealisasi
            ? Carbon::parse($mulai)->startOfWeek(Carbon::MONDAY)->format('Y-m-d')
            : Carbon::parse($mulai)->startOfWeek(Carbon::MONDAY)->subWeek()->format('Y-m-d');

        $groupedItems = $items->groupBy(fn (JadwalKegiatan $row) => $row->divisi . '|' . $row->jenis_laporan);

        return view('jadwal-kegiatan.periode', [
            'mulai' => $mulai,
            'selesai' => $selesai,
            'period' => $period,
            'items' => $items,
            'groupedItems' => $groupedItems,
            'weekStartForPpt' => $weekStartForPpt,
            'divisiMeta' => JadwalKegiatanPptService::DIVISI_META,
            'service' => $service,
        ]);
    }

    public function destroyPeriode(string $mulai, string $selesai)
    {
        if (Schema::hasTable('jadwal_kegiatan')) {
            JadwalKegiatan::query()
                ->whereDate('tanggal_mulai', $mulai)
                ->whereDate('tanggal_selesai', $selesai)
                ->delete();
        }

        return redirect()
            ->route('jadwal-kegiatan')
            ->with('success', 'Seluruh jadwal kegiatan pada periode tersebut berhasil dihapus.');
    }

    public function show($id, JadwalKegiatanPptService $service)
    {
        $item = JadwalKegiatan::findOrFail($id);
        $planMap = $service->normalizeDayMap($item->plan_harian);
        $actualMap = $service->normalizeDayMap($item->actual_harian);
        $period = $service->buildPeriodMeta(
            Carbon::parse($item->tanggal_mulai)->startOfWeek(Carbon::MONDAY),
            Carbon::parse($item->tanggal_mulai)->endOfWeek(Carbon::SUNDAY)
        );
        $downloadWeekStart = $item->jenis_laporan === 'rencana'
            ? Carbon::parse($item->tanggal_mulai)->startOfWeek(Carbon::MONDAY)->subWeek()->format('Y-m-d')
            : Carbon::parse($item->tanggal_mulai)->startOfWeek(Carbon::MONDAY)->format('Y-m-d');

        return view('jadwal-kegiatan.show', [
            'item' => $item,
            'planMap' => $planMap,
            'actualMap' => $actualMap,
            'period' => $period,
            'downloadWeekStart' => $downloadWeekStart,
            'divisiMeta' => JadwalKegiatanPptService::DIVISI_META,
        ]);
    }

    public function edit($id, JadwalKegiatanPptService $service)
    {
        $item = JadwalKegiatan::findOrFail($id);
        $planMap = $service->normalizeDayMap($item->plan_harian);
        $actualMap = $service->normalizeDayMap($item->actual_harian);
        $categories = $service->getCategoriesForDivisi($item->divisi);

        return view('jadwal-kegiatan.edit', [
            'item' => $item,
            'planMap' => $planMap,
            'actualMap' => $actualMap,
            'categories' => $categories,
            'divisiMeta' => JadwalKegiatanPptService::DIVISI_META,
        ]);
    }

    public function update(Request $request, $id, JadwalKegiatanPptService $service)
    {
        $item = JadwalKegiatan::findOrFail($id);

        $validated = $request->validate([
            'divisi' => 'required|in:erosi_water_waste,revegetasi',
            'jenis_laporan' => 'required|in:realisasi,rencana',
            'kategori' => 'required|string|max:100',
            'judul_kegiatan' => 'required|string|max:255',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'plan_harian' => 'nullable|array',
            'actual_hari' => 'nullable|array',
            'actual_harian' => 'nullable|array',
            'progres_pekerjaan' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string|max:500',
            'unit_atau_pic' => 'nullable|string|max:150',
        ]);

        $planMap = $service->normalizeDayMap($request->input('plan_harian', []));
        $actualMap = $validated['jenis_laporan'] === 'rencana'
            ? array_fill(1, 7, 0)
            : $service->normalizeDayMap($request->input('actual_harian', []));

        $item->update([
            'divisi' => $validated['divisi'],
            'jenis_laporan' => $validated['jenis_laporan'],
            'kategori' => $validated['kategori'],
            'judul_kegiatan' => $validated['judul_kegiatan'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'plan_harian' => $planMap,
            'actual_harian' => $actualMap,
            'plan_total' => array_sum($planMap),
            'actual_total' => array_sum($actualMap),
            'progres_pekerjaan' => $validated['progres_pekerjaan'] ?? null,
            'keterangan' => $validated['keterangan'] ?? null,
            'unit_atau_pic' => $validated['unit_atau_pic'] ?? null,
        ]);

        return redirect()
            ->route('jadwal-kegiatan')
            ->with('success', 'Data jadwal kegiatan berhasil diperbarui.');
    }

    public function store(Request $request, JadwalKegiatanPptService $service)
    {
        if (!Schema::hasTable('jadwal_kegiatan')) {
            return back()->with('error', 'Tabel jadwal_kegiatan belum dimigrasi. Jalankan php artisan migrate terlebih dahulu.');
        }

        $validated = $request->validate([
            'divisi' => 'required|in:erosi_water_waste,revegetasi',
            'jenis_laporan' => 'required|in:realisasi,rencana',
            'kategori' => 'required|string|max:100',
            'judul_kegiatan' => 'required|string|max:255',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'plan_hari' => 'nullable|array',
            'actual_hari' => 'nullable|array',
            'progres_pekerjaan' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string|max:500',
            'unit_atau_pic' => 'nullable|string|max:150',
        ]);

        $planMap = $service->normalizeDayMap($request->input('plan_hari', []));
        $actualMap = $validated['jenis_laporan'] === 'rencana'
            ? array_fill(1, 7, 0)
            : $service->normalizeDayMap($request->input('actual_hari', []));

        JadwalKegiatan::create([
            'divisi' => $validated['divisi'],
            'jenis_laporan' => $validated['jenis_laporan'],
            'kategori' => $validated['kategori'],
            'judul_kegiatan' => $validated['judul_kegiatan'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'plan_harian' => $planMap,
            'actual_harian' => $actualMap,
            'plan_total' => array_sum($planMap),
            'actual_total' => array_sum($actualMap),
            'progres_pekerjaan' => $validated['progres_pekerjaan'] ?? null,
            'keterangan' => $validated['keterangan'] ?? null,
            'unit_atau_pic' => $validated['unit_atau_pic'] ?? null,
            'created_by' => Auth::id(),
        ]);

        $weekStart = $request->input('week_start')
            ?: Carbon::parse($validated['tanggal_mulai'])->startOfWeek(Carbon::MONDAY)->format('Y-m-d');

        return redirect()
            ->route('export-jadwal-ppt', ['week_start' => $weekStart])
            ->with('success', 'Kegiatan berhasil disimpan ke jadwal minggu terkait.');
    }

    public function saveBulk(Request $request, JadwalKegiatanPptService $service)
    {
        if (!Schema::hasTable('jadwal_kegiatan')) {
            return back()->with('error', 'Tabel jadwal_kegiatan belum dimigrasi. Jalankan php artisan migrate terlebih dahulu.');
        }

        $data = $service->getWeeklyData($request->input('week_start'));
        $submittedKeys = array_keys((array) $request->input('sections', []));
        $parsedSections = $this->parseSectionsFromRequest($request, $service, $data['sections']);

        $periodByKey = [
            'erosi_realisasi' => [JadwalKegiatanPptService::DIVISI_EROSI, 'realisasi', $data['week_start'], $data['week_end']],
            'erosi_rencana' => [JadwalKegiatanPptService::DIVISI_EROSI, 'rencana', $data['plan_week_start'], $data['plan_week_end']],
            'revegetasi_realisasi' => [JadwalKegiatanPptService::DIVISI_REVEGETASI, 'realisasi', $data['week_start'], $data['week_end']],
            'revegetasi_rencana' => [JadwalKegiatanPptService::DIVISI_REVEGETASI, 'rencana', $data['plan_week_start'], $data['plan_week_end']],
        ];

        $keysToSave = !empty($submittedKeys)
            ? array_values(array_intersect(array_keys($periodByKey), $submittedKeys))
            : array_keys($periodByKey);

        DB::transaction(function () use ($parsedSections, $periodByKey, $keysToSave) {
            foreach ($keysToSave as $key) {
                [$divisi, $jenis, $mulai, $selesai] = $periodByKey[$key];

                JadwalKegiatan::query()
                    ->where('divisi', $divisi)
                    ->whereDate('tanggal_mulai', '<=', $selesai)
                    ->whereDate('tanggal_selesai', '>=', $mulai)
                    ->when($jenis === 'rencana', fn ($q) => $q->where('jenis_laporan', 'rencana'))
                    ->delete();

                foreach ($parsedSections[$key] ?? [] as $order => $item) {
                    JadwalKegiatan::create([
                        'divisi' => $divisi,
                        'jenis_laporan' => $jenis,
                        'kategori' => $item['kategori'],
                        'judul_kegiatan' => $item['judul_kegiatan'],
                        'tanggal_mulai' => $mulai,
                        'tanggal_selesai' => $selesai,
                        'plan_harian' => $item['plan_harian'],
                        'actual_harian' => $item['actual_harian'],
                        'plan_total' => $item['plan_total'],
                        'actual_total' => $item['actual_total'],
                        'progres_pekerjaan' => $item['progres_pekerjaan'],
                        'keterangan' => $item['keterangan'],
                        'unit_atau_pic' => $item['unit_atau_pic'],
                        'urutan' => $order + 1,
                        'created_by' => Auth::id(),
                    ]);
                }
            }
        });

        return redirect()
            ->route('export-jadwal-ppt', ['week_start' => $data['week_start']])
            ->with('success', 'Jadwal kegiatan minggu ini berhasil disimpan ke database.');
    }

    public function destroy($id)
    {
        if (Schema::hasTable('jadwal_kegiatan')) {
            JadwalKegiatan::findOrFail($id)->delete();
        }

        return redirect()
            ->route('jadwal-kegiatan')
            ->with('success', 'Jadwal kegiatan berhasil dihapus.');
    }

    public function storeJenisKegiatan(Request $request, JadwalKegiatanPptService $service)
    {
        if (!$service->hasJenisTable()) {
            return back()->with('error', 'Tabel jenis_kegiatan_jadwal belum dimigrasi. Jalankan php artisan migrate terlebih dahulu.');
        }

        $validated = $request->validate([
            'divisi' => 'required|in:erosi_water_waste,revegetasi',
            'nama' => 'required|string|max:100',
            'urutan' => 'nullable|integer|min:0',
        ]);

        $nama = trim($validated['nama']);
        $divisi = $validated['divisi'];

        $service->ensureDefaultCategoriesSeeded($divisi);

        $exists = JenisKegiatanJadwal::query()
            ->where('divisi', $divisi)
            ->whereRaw('LOWER(nama) = ?', [strtolower($nama)])
            ->exists();

        if ($exists) {
            return back()->with('error', "Jenis kegiatan \"{$nama}\" sudah ada pada divisi tersebut.");
        }

        $maxUrutan = (int) JenisKegiatanJadwal::query()
            ->where('divisi', $divisi)
            ->max('urutan');

        JenisKegiatanJadwal::create([
            'divisi' => $divisi,
            'nama' => $nama,
            'urutan' => $validated['urutan'] ?? ($maxUrutan + 1),
        ]);

        return redirect()
            ->route('export-jadwal-ppt', ['week_start' => $request->input('week_start')])
            ->with('success', "Jenis kegiatan \"{$nama}\" berhasil ditambahkan.");
    }

    public function updateJenisKegiatan(Request $request, $id, JadwalKegiatanPptService $service)
    {
        if (!$service->hasJenisTable()) {
            return back()->with('error', 'Tabel jenis_kegiatan_jadwal belum dimigrasi. Jalankan php artisan migrate terlebih dahulu.');
        }

        $record = JenisKegiatanJadwal::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'urutan' => 'nullable|integer|min:0',
        ]);

        $newNama = trim($validated['nama']);
        $oldNama = $record->nama;

        $duplicate = JenisKegiatanJadwal::query()
            ->where('divisi', $record->divisi)
            ->where('id', '!=', $record->id)
            ->whereRaw('LOWER(nama) = ?', [strtolower($newNama)])
            ->exists();

        if ($duplicate) {
            return back()->with('error', "Jenis kegiatan \"{$newNama}\" sudah digunakan pada divisi tersebut.");
        }

        DB::transaction(function () use ($record, $oldNama, $newNama, $validated) {
            $record->update([
                'nama' => $newNama,
                'urutan' => $validated['urutan'] ?? $record->urutan,
            ]);

            if ($oldNama !== $newNama && Schema::hasTable('jadwal_kegiatan')) {
                JadwalKegiatan::query()
                    ->where('divisi', $record->divisi)
                    ->where('kategori', $oldNama)
                    ->update(['kategori' => $newNama]);
            }
        });

        return redirect()
            ->route('export-jadwal-ppt', ['week_start' => $request->input('week_start')])
            ->with('success', "Jenis kegiatan \"{$oldNama}\" berhasil diubah menjadi \"{$newNama}\".");
    }

    public function destroyJenisKegiatan(Request $request, $id, JadwalKegiatanPptService $service)
    {
        if (!$service->hasJenisTable()) {
            return back()->with('error', 'Tabel jenis_kegiatan_jadwal belum dimigrasi. Jalankan php artisan migrate terlebih dahulu.');
        }

        $record = JenisKegiatanJadwal::findOrFail($id);
        $nama = $record->nama;
        $record->delete();

        return redirect()
            ->route('export-jadwal-ppt', ['week_start' => $request->input('week_start')])
            ->with('success', "Jenis kegiatan \"{$nama}\" berhasil dihapus.");
    }

    public function exportPpt(Request $request, JadwalKegiatanPptService $service)
    {
        $data = $service->getWeeklyData($request->input('week_start'));

        foreach (['company_name', 'website', 'topics', 'week_label'] as $field) {
            if ($request->filled($field)) {
                $data[$field] = (string) $request->input($field);
            }
        }

        if ($request->has('sections')) {
            $data['sections'] = $this->parseSectionsFromRequest($request, $service, $data['sections']);
        }

        if ($request->has('include_divisi')) {
            $selectedDivs = (array) $request->input('include_divisi', []);
            $includeRencana = $request->boolean('include_rencana');
            $includeSections = [];

            foreach ($selectedDivs as $divSlug) {
                if (!in_array($divSlug, ['erosi', 'revegetasi'], true)) {
                    continue;
                }
                $includeSections[] = "{$divSlug}_realisasi";
                if ($includeRencana) {
                    $includeSections[] = "{$divSlug}_rencana";
                }
            }

            $data['include_sections'] = $includeSections;
        } else {
            $data['include_sections'] = $request->input('include_sections', [
                'erosi_realisasi',
                'erosi_rencana',
                'revegetasi_realisasi',
                'revegetasi_rencana',
            ]);
        }

        $ppt = $this->buildPresentation($data);
        $writer = IOFactory::createWriter($ppt, 'PowerPoint2007');
        $filename = sprintf('ENV_WEEKLY_%s.pptx', str_replace(' ', '_', $data['week_label']));

        return response()->streamDownload(
            function () use ($writer) {
                $writer->save('php://output');
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            ]
        );
    }

    /**
     * Parse 4 seksi kegiatan dinamis dari form request.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function parseSectionsFromRequest(Request $request, JadwalKegiatanPptService $service, array $fallback): array
    {
        $inputSections = $request->input('sections', []);
        if (!is_array($inputSections)) {
            return $fallback;
        }

        $result = [];
        foreach (['erosi_realisasi', 'erosi_rencana', 'revegetasi_realisasi', 'revegetasi_rencana'] as $secKey) {
            if (!array_key_exists($secKey, $inputSections)) {
                $result[$secKey] = $fallback[$secKey] ?? [];
                continue;
            }

            $rows = is_array($inputSections[$secKey]) ? $inputSections[$secKey] : [];
            $parsedRows = [];
            foreach ($rows as $row) {
                $judul = trim((string) ($row['judul_kegiatan'] ?? ''));
                if ($judul === '') {
                    continue;
                }
                $plan = $service->normalizeDayMap($row['plan_harian'] ?? []);
                $actual = str_ends_with($secKey, '_rencana')
                    ? array_fill(1, 7, 0)
                    : $service->normalizeDayMap($row['actual_harian'] ?? []);

                $parsedRows[] = [
                    'kategori' => trim((string) ($row['kategori'] ?? 'Kegiatan lainnya')) ?: 'Kegiatan lainnya',
                    'judul_kegiatan' => $judul,
                    'plan_harian' => $plan,
                    'actual_harian' => $actual,
                    'plan_total' => array_sum($plan),
                    'actual_total' => array_sum($actual),
                    'progres_pekerjaan' => trim((string) ($row['progres_pekerjaan'] ?? '')),
                    'keterangan' => trim((string) ($row['keterangan'] ?? '')),
                    'unit_atau_pic' => trim((string) ($row['unit_atau_pic'] ?? '')),
                ];
            }

            $result[$secKey] = $parsedRows;
        }

        return $result;
    }

    /**
     * Bangun presentasi lengkap sesuai template ENV WEEKLY (Realisasi & Rencana per divisi).
     */
    public function buildPresentation(array $data): PhpPresentation
    {
        $ppt = new PhpPresentation();
        $ppt->getLayout()->setDocumentLayout(DocumentLayout::LAYOUT_SCREEN_16X9);

        $ppt->getDocumentProperties()
            ->setCreator(config('app.name'))
            ->setTitle('ENV WEEKLY - ' . $data['week_label'])
            ->setSubject('Realisasi & Rencana Kegiatan Environment Weekly Meeting');

        $logoPath = $this->resolveLogoPath();
        $include = $data['include_sections'] ?? [
            'erosi_realisasi',
            'erosi_rencana',
            'revegetasi_realisasi',
            'revegetasi_rencana',
        ];

        // SLIDE 1: Cover Template Environment Weekly Meeting
        $this->buildCoverSlide($ppt->getActiveSlide(), $data, $logoPath);

        $slideNumber = 2;

        // SEKSI 1: EROSI, SEDIMENTASI, WATER & WASTE MANAGEMENT
        $erosiReal = in_array('erosi_realisasi', $include, true) ? ($data['sections']['erosi_realisasi'] ?? []) : [];
        $erosiPlan = in_array('erosi_rencana', $include, true) ? ($data['sections']['erosi_rencana'] ?? []) : [];

        if (!empty($erosiReal) || !empty($erosiPlan)) {
            $this->buildDividerSlide(
                $ppt->createSlide(),
                $data,
                JadwalKegiatanPptService::DIVISI_EROSI,
                array_merge($erosiReal, $erosiPlan),
                $logoPath,
                0
            );
            $slideNumber++;

            if (!empty($erosiReal)) {
                $slideNumber = $this->addMatrixSlides(
                    $ppt,
                    $data,
                    JadwalKegiatanPptService::DIVISI_EROSI,
                    'realisasi',
                    $erosiReal,
                    $data['realisasi_period'],
                    $logoPath,
                    $slideNumber
                );
            }

            if (!empty($erosiPlan)) {
                $slideNumber = $this->addMatrixSlides(
                    $ppt,
                    $data,
                    JadwalKegiatanPptService::DIVISI_EROSI,
                    'rencana',
                    $erosiPlan,
                    $data['rencana_period'],
                    $logoPath,
                    $slideNumber
                );
            }
        }

        // SEKSI 2: REKLAMASI & REVEGETASI
        $revReal = in_array('revegetasi_realisasi', $include, true) ? ($data['sections']['revegetasi_realisasi'] ?? []) : [];
        $revPlan = in_array('revegetasi_rencana', $include, true) ? ($data['sections']['revegetasi_rencana'] ?? []) : [];

        if (!empty($revReal) || !empty($revPlan)) {
            $this->buildDividerSlide(
                $ppt->createSlide(),
                $data,
                JadwalKegiatanPptService::DIVISI_REVEGETASI,
                array_merge($revReal, $revPlan),
                $logoPath,
                1
            );
            $slideNumber++;

            if (!empty($revReal)) {
                $slideNumber = $this->addMatrixSlides(
                    $ppt,
                    $data,
                    JadwalKegiatanPptService::DIVISI_REVEGETASI,
                    'realisasi',
                    $revReal,
                    $data['realisasi_period'],
                    $logoPath,
                    $slideNumber
                );
            }

            if (!empty($revPlan)) {
                $slideNumber = $this->addMatrixSlides(
                    $ppt,
                    $data,
                    JadwalKegiatanPptService::DIVISI_REVEGETASI,
                    'rencana',
                    $revPlan,
                    $data['rencana_period'],
                    $logoPath,
                    $slideNumber
                );
            }
        }

        // SLIDE TERAKHIR: Dokumentasi Kegiatan
        $this->buildDocumentationSlide($ppt->createSlide(), $data, $logoPath, $slideNumber);

        return $ppt;
    }

    /**
     * Bagi daftar kegiatan dinamis ke dalam beberapa slide bila baris melebihi kapasitas 1 slide.
     */
    private function addMatrixSlides(
        PhpPresentation $ppt,
        array $data,
        string $divisi,
        string $jenisLaporan,
        array $items,
        array $period,
        ?string $logoPath,
        int $startSlideNum
    ): int {
        $grouped = $this->groupItemsByCategory(
            $items,
            $divisi,
            $data['categories_by_divisi'][$divisi] ?? null
        );

        // Hitung total unit baris (1 subheader kategori + 2 baris per item), maks ~24 unit baris per slide (muat 10 aktivitas + 4 kategori seperti template)
        $pages = [];
        $currentPageGroups = [];
        $currentUnits = 0;
        $maxUnits = 24;

        foreach ($grouped as $catGroup) {
            $catChunks = array_chunk($catGroup['items'], 10);
            foreach ($catChunks as $chunk) {
                $neededUnits = 1 + (count($chunk) * 2);
                if ($currentUnits > 0 && ($currentUnits + $neededUnits) > $maxUnits) {
                    $pages[] = $currentPageGroups;
                    $currentPageGroups = [];
                    $currentUnits = 0;
                }
                $currentPageGroups[] = [
                    'num' => $catGroup['num'],
                    'name' => $catGroup['name'],
                    'items' => $chunk,
                ];
                $currentUnits += $neededUnits;
            }
        }
        if (!empty($currentPageGroups)) {
            $pages[] = $currentPageGroups;
        }

        $slideNum = $startSlideNum;
        foreach ($pages as $pageGroups) {
            $this->buildMatrixSlide(
                $ppt->createSlide(),
                $data,
                $divisi,
                $jenisLaporan,
                $pageGroups,
                $period,
                $logoPath,
                $slideNum
            );
            $slideNum++;
        }

        return $slideNum;
    }

    /**
     * Kelompokkan item berdasarkan kategori sesuai urutan template + kategori kustom baru di akhir.
     *
     * @return array<int, array{num: int, name: string, items: array<int, array<string, mixed>>}>
     */
    private function groupItemsByCategory(array $items, string $divisi, ?array $customOrder = null): array
    {
        $defaultOrder = $customOrder ?? (JadwalKegiatanPptService::DIVISI_META[$divisi]['categories'] ?? []);
        $buckets = [];

        foreach ($items as $item) {
            $cat = trim((string) ($item['kategori'] ?? 'Kegiatan lainnya')) ?: 'Kegiatan lainnya';
            $buckets[$cat][] = $item;
        }

        $ordered = [];
        $num = 1;

        foreach ($defaultOrder as $catName) {
            if (!empty($buckets[$catName])) {
                $ordered[] = [
                    'num' => $num++,
                    'name' => $catName,
                    'items' => $buckets[$catName],
                ];
                unset($buckets[$catName]);
            }
        }

        // Kategori tambahan/kustom yang dibuat pengguna minggu ini
        foreach ($buckets as $catName => $catItems) {
            $ordered[] = [
                'num' => $num++,
                'name' => $catName,
                'items' => $catItems,
            ];
        }

        return $ordered;
    }

    private function buildMatrixSlide(
        Slide $slide,
        array $data,
        string $divisi,
        string $jenisLaporan,
        array $pageGroups,
        array $period,
        ?string $logoPath,
        int $slideNum
    ): void {
        $meta = JadwalKegiatanPptService::DIVISI_META[$divisi];
        $headingTop = $jenisLaporan === 'rencana' ? 'RENCANA KEGIATAN' : 'REALISASI KEGIATAN';

        // Judul slide kiri atas sesuai gambar (3 baris atau 2 baris untuk Revegetasi)
        $this->addText($slide, $headingTop, 42, 16, 560, 22, 12, self::HERO_DARK_GREEN, true);
        $this->addText($slide, $meta['title_line_1'], 42, 36, 580, 28, 17, self::HERO_DARK_GREEN, true);
        if ($meta['title_line_2'] !== '') {
            $this->addText($slide, $meta['title_line_2'], 42, 62, 580, 26, 15, self::LIGHT_GREEN, true);
        }

        $this->addHeaderBrandBadge($slide, $data['company_name'], $slideNum);

        // Tabel Matriks 15 Kolom (Total Lebar = 904 px)
        $colWidths = [24, 196, 40, 24, 24, 24, 24, 24, 24, 24, 42, 64, 74, 204, 92];
        $tableW = array_sum($colWidths);
        $table = $slide->createTableShape(count($colWidths));
        $table->setOffsetX(28)->setOffsetY(92)->setWidth($tableW)->setHeight(340);

        // 3 Baris Header
        $hRow0 = $table->createRow()->setHeight(14);
        $hRow1 = $table->createRow()->setHeight(13);
        $hRow2 = $table->createRow()->setHeight(14);

        $staticHeaders = [
            0 => 'NO',
            1 => 'AKTIVITAS/KEGIATAN',
            2 => '',
            10 => 'TOTAL',
            11 => 'PERCENTAGE',
            12 => 'PROGRES PEKERJAAN',
            13 => 'KETERANGAN',
            14 => $meta['last_col_label'],
        ];

        foreach ($staticHeaders as $colIdx => $label) {
            $cell = $hRow0->getCell($colIdx);
            $cell->setWidth($colWidths[$colIdx])->setRowSpan(3);
            $this->styleHeaderCell($cell, $colIdx === 1 || $colIdx === 2 ? Alignment::HORIZONTAL_CENTER : Alignment::HORIZONTAL_CENTER);
            if ($colIdx === 1) {
                $cell->getBorders()->getRight()->setColor(new Color(self::DARK_GREEN));
            }
            if ($colIdx === 2) {
                $cell->getBorders()->getLeft()->setColor(new Color(self::DARK_GREEN));
            }
            if ($label !== '') {
                $run = $cell->createTextRun($label);
                $run->getFont()->setName('Arial')->setSize(7.5)->setBold(true)->setColor(new Color(self::WHITE));
            }
            // Set width pada sel vMerge di row1 & row2
            $hRow1->getCell($colIdx)->setWidth($colWidths[$colIdx]);
            $hRow2->getCell($colIdx)->setWidth($colWidths[$colIdx]);
        }

        // Header Kolom Tanggal: Row 0 = Month-YY (colSpan 7), Row 1 = Roman Week (colSpan 7), Row 2 = 7 angka tanggal
        $monthCell = $hRow0->getCell(3);
        $monthCell->setWidth($colWidths[3])->setColSpan(7);
        $this->styleHeaderCell($monthCell, Alignment::HORIZONTAL_CENTER);
        $monthCell->createTextRun($period['month_header'])->getFont()
            ->setName('Arial')->setSize(7.5)->setBold(true)->setColor(new Color(self::WHITE));

        $weekCell = $hRow1->getCell(3);
        $weekCell->setWidth($colWidths[3])->setColSpan(7);
        $this->styleHeaderCell($weekCell, Alignment::HORIZONTAL_CENTER);
        $weekCell->createTextRun($period['roman_week'])->getFont()
            ->setName('Arial')->setSize(7.5)->setBold(true)->setColor(new Color(self::WHITE));

        foreach ($period['days'] as $dIdx => $dayInfo) {
            $colIdx = 3 + $dIdx;
            $hRow0->getCell($colIdx)->setWidth($colWidths[$colIdx]);
            $hRow1->getCell($colIdx)->setWidth($colWidths[$colIdx]);
            $dayCell = $hRow2->getCell($colIdx);
            $dayCell->setWidth($colWidths[$colIdx]);
            $this->styleHeaderCell($dayCell, Alignment::HORIZONTAL_CENTER);
            if ($dayInfo['is_sunday']) {
                $dayCell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::SUNDAY_RED));
            }
            $dayCell->createTextRun($dayInfo['day_num'])->getFont()
                ->setName('Arial')->setSize(7)->setBold(true)->setColor(new Color(self::WHITE));
        }

        // Isi Kategori & Kegiatan
        $letterIndex = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j'];

        foreach ($pageGroups as $catGroup) {
            // Subheader Kategori (hijau muda)
            $catRow = $table->createRow()->setHeight(13);
            $cNum = $catRow->getCell(0);
            $cNum->setWidth($colWidths[0]);
            $this->styleBodyCell($cNum, self::CATEGORY_GREEN, Alignment::HORIZONTAL_CENTER);
            $cNum->createTextRun((string) $catGroup['num'])->getFont()
                ->setName('Arial')->setSize(7)->setBold(true)->setColor(new Color(self::TEXT_DARK));

            $cName = $catRow->getCell(1);
            $cName->setWidth($colWidths[1])->setColSpan(14);
            $this->styleBodyCell($cName, self::CATEGORY_GREEN, Alignment::HORIZONTAL_LEFT);
            $cName->createTextRun($catGroup['name'])->getFont()
                ->setName('Arial')->setSize(7)->setBold(true)->setColor(new Color(self::TEXT_DARK));

            for ($c = 2; $c < 15; $c++) {
                $catRow->getCell($c)->setWidth($colWidths[$c]);
            }

            // Tiap Aktivitas (2 baris: Plan & Actual)
            foreach ($catGroup['items'] as $itemIdx => $item) {
                $planRow = $table->createRow()->setHeight(12);
                $actRow = $table->createRow()->setHeight(12);

                $noLetter = $letterIndex[$itemIdx] ?? (string) ($itemIdx + 1);
                $planTotal = (int) ($item['plan_total'] ?? array_sum($item['plan_harian'] ?? []));
                $actualTotal = (int) ($item['actual_total'] ?? array_sum($item['actual_harian'] ?? []));

                if ($jenisLaporan === 'rencana') {
                    $pctText = '0%';
                } elseif ($planTotal > 0) {
                    $pctText = round(($actualTotal / $planTotal) * 100) . '%';
                } else {
                    $pctText = $actualTotal > 0 ? '0%' : '';
                }

                // Kolom yang di-merge 2 baris (NO, AKTIVITAS, PERCENTAGE, PROGRES, KETERANGAN, Unit/PIC)
                $mergedCols = [
                    0 => [$noLetter, Alignment::HORIZONTAL_CENTER],
                    1 => [$item['judul_kegiatan'], Alignment::HORIZONTAL_LEFT],
                    11 => [$pctText, Alignment::HORIZONTAL_CENTER],
                    12 => [(string) ($item['progres_pekerjaan'] ?? ''), Alignment::HORIZONTAL_CENTER],
                    13 => [(string) ($item['keterangan'] ?? ''), Alignment::HORIZONTAL_LEFT],
                    14 => [(string) ($item['unit_atau_pic'] ?? ''), Alignment::HORIZONTAL_CENTER],
                ];

                foreach ($mergedCols as $colIdx => [$text, $align]) {
                    $cell = $planRow->getCell($colIdx);
                    $cell->setWidth($colWidths[$colIdx])->setRowSpan(2);
                    $this->styleBodyCell($cell, self::WHITE, $align);
                    if ($text !== '') {
                        $cell->createTextRun($text)->getFont()
                            ->setName('Arial')->setSize(7)->setColor(new Color(self::TEXT_DARK));
                    }
                    $actRow->getCell($colIdx)->setWidth($colWidths[$colIdx]);
                }

                // Subkolom label Plan / Actual
                $pLabel = $planRow->getCell(2);
                $pLabel->setWidth($colWidths[2]);
                $this->styleBodyCell($pLabel, self::WHITE, Alignment::HORIZONTAL_LEFT);
                $pLabel->createTextRun('Plan')->getFont()
                    ->setName('Arial')->setSize(6.5)->setItalic(true)->setColor(new Color(self::TEXT_DARK));

                $aLabel = $actRow->getCell(2);
                $aLabel->setWidth($colWidths[2]);
                $this->styleBodyCell($aLabel, self::WHITE, Alignment::HORIZONTAL_LEFT);
                $aLabel->createTextRun('Actual')->getFont()
                    ->setName('Arial')->setSize(6.5)->setItalic(true)->setColor(new Color(self::TEXT_DARK));

                // 7 Kolom Harian Plan & Actual
                for ($d = 1; $d <= 7; $d++) {
                    $colIdx = 2 + $d;
                    $pVal = (int) ($item['plan_harian'][$d] ?? 0);
                    $aVal = (int) ($item['actual_harian'][$d] ?? 0);

                    $pCell = $planRow->getCell($colIdx);
                    $pCell->setWidth($colWidths[$colIdx]);
                    $this->styleBodyCell($pCell, $pVal > 0 ? self::PLAN_PEACH : self::WHITE, Alignment::HORIZONTAL_CENTER);
                    if ($pVal > 0) {
                        $pCell->createTextRun((string) $pVal)->getFont()
                            ->setName('Arial')->setSize(7)->setColor(new Color(self::TEXT_DARK));
                    }

                    $aCell = $actRow->getCell($colIdx);
                    $aCell->setWidth($colWidths[$colIdx]);
                    $this->styleBodyCell($aCell, $aVal > 0 ? self::ACTUAL_YELLOW : self::WHITE, Alignment::HORIZONTAL_CENTER);
                    if ($aVal > 0) {
                        $aCell->createTextRun((string) $aVal)->getFont()
                            ->setName('Arial')->setSize(7)->setBold(true)->setColor(new Color(self::TEXT_DARK));
                    }
                }

                // Kolom TOTAL (Plan & Actual)
                $pTotCell = $planRow->getCell(10);
                $pTotCell->setWidth($colWidths[10]);
                $this->styleBodyCell($pTotCell, self::WHITE, Alignment::HORIZONTAL_CENTER);
                $pTotCell->createTextRun((string) $planTotal)->getFont()
                    ->setName('Arial')->setSize(7)->setBold(true)->setColor(new Color(self::TEXT_DARK));

                $aTotCell = $actRow->getCell(10);
                $aTotCell->setWidth($colWidths[10]);
                $this->styleBodyCell($aTotCell, self::WHITE, Alignment::HORIZONTAL_CENTER);
                $aTotCell->createTextRun((string) $actualTotal)->getFont()
                    ->setName('Arial')->setSize(7)->setColor(new Color(self::TEXT_DARK));
            }
        }

        $this->addTemplateFooter($slide, $data, $logoPath);
    }

    private function buildCoverSlide(Slide $slide, array $data, ?string $logoPath): void
    {
        $darkPanel = $slide->createAutoShape();
        $darkPanel->setType(AutoShape::TYPE_ROUNDED_RECTANGLE)
            ->setOffsetX(522)->setOffsetY(-18)->setWidth(456)->setHeight(415);
        $darkPanel->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::DARK_GREEN));
        $darkPanel->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        $topLine = $slide->createAutoShape();
        $topLine->setType(AutoShape::TYPE_RECTANGLE)
            ->setOffsetX(522)->setOffsetY(54)->setWidth(250)->setHeight(2);
        $topLine->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::WHITE));
        $topLine->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        $brandParts = explode(' ', $data['company_name'], 3);
        $brandLine1 = count($brandParts) >= 2 ? $brandParts[0] . ' ' . $brandParts[1] : $data['company_name'];
        $brandLine2 = $brandParts[2] ?? '';

        $brandBox = $slide->createRichTextShape()
            ->setOffsetX(775)->setOffsetY(34)->setWidth(158)->setHeight(44);
        $p1 = $brandBox->getActiveParagraph();
        $p1->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $p1->createTextRun($brandLine1)->getFont()->setName('Arial')->setSize(13)->setBold(true)->setColor(new Color(self::WHITE));
        if ($brandLine2 !== '') {
            $p2 = $brandBox->createParagraph();
            $p2->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $p2->createTextRun($brandLine2)->getFont()->setName('Arial')->setSize(13)->setBold(true)->setColor(new Color(self::LIGHT_GREEN));
        }

        $this->addDotGrid($slide, 882, 82, 4, 2, 6, 12, self::LIGHT_GREEN);

        $paleStrip = $slide->createAutoShape();
        $paleStrip->setType(AutoShape::TYPE_RECTANGLE)
            ->setOffsetX(522)->setOffsetY(112)->setWidth(438)->setHeight(22);
        $paleStrip->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::PALE_GREEN));
        $paleStrip->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        $webIcon = $slide->createRichTextShape()
            ->setOffsetX(34)->setOffsetY(18)->setWidth(32)->setHeight(32);
        $webIcon->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::DARK_GREEN));
        $webIcon->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $webIcon->createTextRun('W')->getFont()->setName('Arial')->setSize(12)->setBold(true)->setColor(new Color(self::WHITE));

        $webText = $slide->createRichTextShape()
            ->setOffsetX(72)->setOffsetY(14)->setWidth(250)->setHeight(38);
        $webText->getActiveParagraph()->createTextRun('Website')->getFont()
            ->setName('Arial')->setSize(9)->setBold(true)->setColor(new Color(self::TEXT_DARK));
        $webText->createParagraph()->createTextRun($data['website'])->getFont()
            ->setName('Arial')->setSize(8)->setColor(new Color(self::HERO_DARK_GREEN));

        $this->addText($slide, 'ENVIRONMENT', 36, 134, 370, 38, 24, self::LIGHT_GREEN, true);
        $this->addText($slide, 'WEEKLY', 34, 168, 380, 62, 42, self::HERO_DARK_GREEN, true);
        $this->addText($slide, 'M E E T I N G', 36, 230, 370, 36, 22, self::LIGHT_GREEN, true);

        $heroLine = $slide->createAutoShape();
        $heroLine->setType(AutoShape::TYPE_RECTANGLE)
            ->setOffsetX(36)->setOffsetY(276)->setWidth(340)->setHeight(1);
        $heroLine->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::TEXT_DARK));
        $heroLine->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        $this->addText($slide, $data['week_label'], 36, 286, 370, 28, 13, self::TEXT_DARK, false);

        $topicPill = $slide->createAutoShape();
        $topicPill->setType(AutoShape::TYPE_ROUNDED_RECTANGLE)
            ->setOffsetX(36)->setOffsetY(346)->setWidth(330)->setHeight(30);
        $topicPill->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::DARK_GREEN));
        $topicPill->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        $topicText = $slide->createRichTextShape()
            ->setOffsetX(36)->setOffsetY(346)->setWidth(330)->setHeight(30);
        $topicText->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $topicText->createTextRun($data['topics'])->getFont()
            ->setName('Arial')->setSize(9)->setBold(true)->setColor(new Color(self::WHITE));

        $photos = $data['photos'] ?? [];
        foreach ([445, 606, 767] as $idx => $px) {
            $frame = $slide->createRichTextShape()
                ->setOffsetX($px)->setOffsetY(152)->setWidth(148)->setHeight(242);
            $frame->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::PALE_GREEN));
            $frame->getBorder()->setLineStyle(Border::LINE_SINGLE)->setLineWidth(2)->setColor(new Color(self::WHITE));

            if (isset($photos[$idx]['path']) && is_file($photos[$idx]['path'])) {
                $img = new DrawingFile();
                $img->setName('Cover Photo ' . ($idx + 1))
                    ->setPath($photos[$idx]['path'])
                    ->setResizeProportional(false)
                    ->setOffsetX($px + 3)->setOffsetY(155)->setWidth(142)->setHeight(236);
                $slide->addShape($img);
            }
        }

        $this->addCoverBadge($slide, 535, 408, 'A', 'Action', 'Enviact - Environment Action');
        $this->addCoverBadge($slide, 735, 408, 'E', 'Edukasi', 'ENV ED - Environment Edukasi');

        $this->addTemplateFooter($slide, $data, $logoPath);
    }

    private function buildDividerSlide(
        Slide $slide,
        array $data,
        string $divisi,
        array $items,
        ?string $logoPath,
        int $photoIndex
    ): void {
        $meta = JadwalKegiatanPptService::DIVISI_META[$divisi];
        $photos = $data['photos'] ?? [];
        $photo = $photos[$photoIndex] ?? ($photos[0] ?? null);

        $rightBg = $slide->createRichTextShape()
            ->setOffsetX(495)->setOffsetY(74)->setWidth(440)->setHeight(390);
        $rightBg->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::PALE_GREEN));
        $rightBg->getBorder()->setLineStyle(Border::LINE_NONE);

        if ($photo && is_file($photo['path'])) {
            $img = new DrawingFile();
            $img->setName('Section Photo')
                ->setPath($photo['path'])
                ->setResizeProportional(false)
                ->setOffsetX(495)->setOffsetY(74)->setWidth(440)->setHeight(390);
            $slide->addShape($img);
        }

        $this->addHeaderBrandBadge($slide, $data['company_name'], null);

        $this->addText($slide, $meta['divider_title'], 42, 132, 430, 100, 22, self::HERO_DARK_GREEN, true);

        $categories = array_values(array_unique(array_map(
            fn ($item) => $item['kategori'] ?? 'Kegiatan lainnya',
            $items
        )));
        $categories = array_slice($categories, 0, 5);

        $y = 250;
        foreach ($categories as $cat) {
            $dot = $slide->createAutoShape();
            $dot->setType(AutoShape::TYPE_OVAL)
                ->setOffsetX(46)->setOffsetY($y + 6)->setWidth(10)->setHeight(10);
            $dot->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::DARK_GREEN));
            $dot->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

            $this->addText($slide, $cat, 64, $y, 395, 22, 11, self::TEXT_DARK, true);
            $y += 28;
        }

        $this->addTemplateFooter($slide, $data, $logoPath);
    }

    private function buildDocumentationSlide(Slide $slide, array $data, ?string $logoPath, int $slideNum): void
    {
        $this->addText($slide, 'DOKUMENTASI KEGIATAN', 28, 14, 670, 30, 17, self::HERO_DARK_GREEN, true);
        $this->addText(
            $slide,
            $data['realisasi_period']['date_range_label'],
            28, 42, 670, 20,
            9.5, self::TEXT_MUTED, false
        );

        $this->addHeaderBrandBadge($slide, $data['company_name'], $slideNum);

        $accentBar = $slide->createAutoShape();
        $accentBar->setType(AutoShape::TYPE_RECTANGLE)
            ->setOffsetX(28)->setOffsetY(65)->setWidth(904)->setHeight(4);
        $accentBar->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::LIGHT_GREEN));
        $accentBar->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        $photos = array_slice($data['photos'] ?? [], 0, 6);
        $cardW = 288;
        $cardH = 148;
        $gapX = 20;
        $gapY = 18;
        $startX = 28;
        $startY = 82;

        for ($i = 0; $i < 6; $i++) {
            $col = $i % 3;
            $row = intdiv($i, 3);
            $x = $startX + ($col * ($cardW + $gapX));
            $y = $startY + ($row * ($cardH + 24 + $gapY));

            $frame = $slide->createRichTextShape()
                ->setOffsetX($x)->setOffsetY($y)->setWidth($cardW)->setHeight($cardH);
            $frame->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FFF4F9F1'));
            $frame->getBorder()->setLineStyle(Border::LINE_SINGLE)->setLineWidth(1.5)->setColor(new Color(self::DARK_GREEN));

            if (isset($photos[$i]['path']) && is_file($photos[$i]['path'])) {
                $img = new DrawingFile();
                $img->setName('Dokumentasi ' . ($i + 1))
                    ->setPath($photos[$i]['path'])
                    ->setResizeProportional(false)
                    ->setOffsetX($x + 2)->setOffsetY($y + 2)->setWidth($cardW - 4)->setHeight($cardH - 4);
                $slide->addShape($img);
            } else {
                $frame->getActiveParagraph()->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $frame->createTextRun('Foto Dokumentasi ' . ($i + 1))->getFont()
                    ->setName('Arial')->setSize(9)->setColor(new Color(self::TEXT_MUTED));
            }

            $caption = $photos[$i]['caption'] ?? ('Kegiatan Lapangan #' . ($i + 1));
            $capBox = $slide->createRichTextShape()
                ->setOffsetX($x)->setOffsetY($y + $cardH + 2)->setWidth($cardW)->setHeight(20);
            $capBox->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $capBox->createTextRun($caption)->getFont()
                ->setName('Arial')->setSize(8)->setBold(true)->setColor(new Color(self::TEXT_DARK));
        }

        $this->addTemplateFooter($slide, $data, $logoPath);
    }

    private function addHeaderBrandBadge(Slide $slide, string $companyName, ?int $slideNum): void
    {
        $badge = $slide->createAutoShape();
        $badge->setType(AutoShape::TYPE_ROUNDED_RECTANGLE)
            ->setOffsetX(704)->setOffsetY(14)->setWidth(228)->setHeight(58);
        $badge->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::DARK_GREEN));
        $badge->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        $brandParts = explode(' ', $companyName, 3);
        $line1 = count($brandParts) >= 2 ? $brandParts[0] . ' ' . $brandParts[1] : $companyName;
        $line2 = $brandParts[2] ?? '';

        $brandText = $slide->createRichTextShape()
            ->setOffsetX(718)->setOffsetY(18)->setWidth(150)->setHeight(50);
        $p1 = $brandText->getActiveParagraph();
        $p1->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $p1->createTextRun($line1)->getFont()->setName('Arial')->setSize(10)->setBold(true)->setColor(new Color(self::WHITE));
        if ($line2 !== '') {
            $p2 = $brandText->createParagraph();
            $p2->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $p2->createTextRun($line2)->getFont()->setName('Arial')->setSize(10)->setBold(true)->setColor(new Color(self::LIGHT_GREEN));
        }

        if ($slideNum !== null) {
            $numBox = $slide->createRichTextShape()
                ->setOffsetX(880)->setOffsetY(22)->setWidth(38)->setHeight(42);
            $numBox->getBorder()->setLineStyle(Border::LINE_SINGLE)->setLineWidth(1)->setColor(new Color(self::LIGHT_GREEN));
            $numBox->getActiveParagraph()->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $numBox->createTextRun((string) $slideNum)->getFont()
                ->setName('Arial')->setSize(14)->setBold(true)->setColor(new Color(self::WHITE));
        }
    }

    private function addTemplateFooter(Slide $slide, array $data, ?string $logoPath): void
    {
        $bar = $slide->createAutoShape();
        $bar->setType(AutoShape::TYPE_ROUNDED_RECTANGLE)
            ->setOffsetX(34)->setOffsetY(478)->setWidth(892)->setHeight(34);
        $bar->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::BAR_LIGHT_GREEN));
        $bar->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        $leftBadge = $slide->createAutoShape();
        $leftBadge->setType(AutoShape::TYPE_ROUNDED_RECTANGLE)
            ->setOffsetX(28)->setOffsetY(448)->setWidth(204)->setHeight(74);
        $leftBadge->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::DARK_GREEN));
        $leftBadge->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        $logoBg = $slide->createAutoShape();
        $logoBg->setType(AutoShape::TYPE_ROUNDED_RECTANGLE)
            ->setOffsetX(40)->setOffsetY(460)->setWidth(48)->setHeight(48);
        $logoBg->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::WHITE));
        $logoBg->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        if ($logoPath !== null) {
            $logo = new DrawingFile();
            $logo->setName('Logo PT NKA')
                ->setPath($logoPath)
                ->setResizeProportional(true)
                ->setOffsetX(44)->setOffsetY(464)->setWidth(40)->setHeight(40);
            $slide->addShape($logo);
        }

        $badgeTxt = $slide->createRichTextShape()
            ->setOffsetX(96)->setOffsetY(462)->setWidth(128)->setHeight(46);
        $badgeTxt->getActiveParagraph()->createTextRun('Weekly Meeting')->getFont()
            ->setName('Arial')->setSize(10)->setBold(true)->setColor(new Color(self::WHITE));
        $badgeTxt->createParagraph()->createTextRun('PT NKA ' . $data['tahun'])->getFont()
            ->setName('Arial')->setSize(9)->setColor(new Color(self::PALE_GREEN));

        $c1 = $slide->createAutoShape();
        $c1->setType(AutoShape::TYPE_OVAL)->setOffsetX(700)->setOffsetY(488)->setWidth(14)->setHeight(14);
        $c1->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FF5C9B2E'));
        $c1->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        $c2 = $slide->createAutoShape();
        $c2->setType(AutoShape::TYPE_OVAL)->setOffsetX(718)->setOffsetY(488)->setWidth(14)->setHeight(14);
        $c2->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::LIGHT_GREEN));
        $c2->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        $this->addText($slide, 'Environment PT NKA', 738, 484, 180, 22, 9.5, self::DARK_GREEN, true);
    }

    private function addCoverBadge(Slide $slide, int $x, int $y, string $iconChar, string $title, string $sub): void
    {
        $circle = $slide->createRichTextShape()
            ->setOffsetX($x)->setOffsetY($y)->setWidth(28)->setHeight(28);
        $circle->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::DARK_GREEN));
        $circle->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $circle->createTextRun($iconChar)->getFont()->setName('Arial')->setSize(11)->setBold(true)->setColor(new Color(self::WHITE));

        $txt = $slide->createRichTextShape()
            ->setOffsetX($x + 34)->setOffsetY($y - 2)->setWidth(155)->setHeight(34);
        $txt->getActiveParagraph()->createTextRun($title)->getFont()
            ->setName('Arial')->setSize(9)->setBold(true)->setColor(new Color(self::DARK_GREEN));
        $txt->createParagraph()->createTextRun($sub)->getFont()
            ->setName('Arial')->setSize(7.5)->setColor(new Color(self::TEXT_DARK));
    }

    private function addDotGrid(
        Slide $slide,
        int $startX,
        int $startY,
        int $cols,
        int $rows,
        int $diameter,
        int $spacing,
        string $colorHex
    ): void {
        for ($r = 0; $r < $rows; $r++) {
            for ($c = 0; $c < $cols; $c++) {
                $dot = $slide->createAutoShape();
                $dot->setType(AutoShape::TYPE_OVAL)
                    ->setOffsetX($startX + ($c * $spacing))
                    ->setOffsetY($startY + ($r * $spacing))
                    ->setWidth($diameter)->setHeight($diameter);
                $dot->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($colorHex));
                $dot->getOutline()->getFill()->setFillType(Fill::FILL_NONE);
            }
        }
    }

    private function styleHeaderCell($cell, string $hAlign): void
    {
        $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::DARK_GREEN));
        $cell->getActiveParagraph()->getAlignment()
            ->setHorizontal($hAlign)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setMarginLeft(2)->setMarginRight(2)->setMarginTop(1)->setMarginBottom(1);

        $borders = $cell->getBorders();
        foreach (['getTop', 'getBottom', 'getLeft', 'getRight'] as $getter) {
            $borders->{$getter}()
                ->setLineStyle(Border::LINE_SINGLE)
                ->setLineWidth(0.5)
                ->setColor(new Color(self::WHITE));
        }
    }

    private function styleBodyCell($cell, string $bgHex, string $hAlign): void
    {
        $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($bgHex));
        $cell->getActiveParagraph()->getAlignment()
            ->setHorizontal($hAlign)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setMarginLeft(2)->setMarginRight(2)->setMarginTop(1)->setMarginBottom(1);

        $borders = $cell->getBorders();
        foreach (['getTop', 'getBottom', 'getLeft', 'getRight'] as $getter) {
            $borders->{$getter}()
                ->setLineStyle(Border::LINE_SINGLE)
                ->setLineWidth(0.5)
                ->setColor(new Color(self::GRID_BORDER));
        }
    }

    private function addText(
        Slide $slide,
        string $text,
        int $x,
        int $y,
        int $width,
        int $height,
        int $fontSize,
        string $color,
        bool $bold = false
    ): void {
        $shape = $slide->createRichTextShape()
            ->setOffsetX($x)->setOffsetY($y)->setWidth($width)->setHeight($height);

        $shape->createTextRun($text)
            ->getFont()
            ->setName('Arial')
            ->setSize($fontSize)
            ->setBold($bold)
            ->setColor(new Color($color));
    }

    private function resolveLogoPath(): ?string
    {
        foreach ([public_path('images/logoperusahaan.png'), public_path('assets/img/logoperusahaan.png')] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
