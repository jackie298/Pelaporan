<?php

namespace App\Http\Controllers;

use App\Services\DashboardReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpPresentation\DocumentLayout;
use PhpOffice\PhpPresentation\IOFactory;
use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\Shape\AutoShape;
use PhpOffice\PhpPresentation\Shape\Chart;
use PhpOffice\PhpPresentation\Shape\Chart\Axis;
use PhpOffice\PhpPresentation\Shape\Chart\Legend;
use PhpOffice\PhpPresentation\Shape\Chart\Marker;
use PhpOffice\PhpPresentation\Shape\Chart\Series;
use PhpOffice\PhpPresentation\Shape\Chart\Type\Bar;
use PhpOffice\PhpPresentation\Shape\Chart\Type\Line;
use PhpOffice\PhpPresentation\Shape\Drawing\File as DrawingFile;
use PhpOffice\PhpPresentation\Shape\RichText;
use PhpOffice\PhpPresentation\Slide;
use PhpOffice\PhpPresentation\Style\Alignment;
use PhpOffice\PhpPresentation\Style\Border;
use PhpOffice\PhpPresentation\Style\Color;
use PhpOffice\PhpPresentation\Style\Fill;
use PhpOffice\PhpPresentation\Style\Outline;

class DashboardExportController extends Controller
{
    private const COLOR_NAVY = 'FF0E3A5D';
    private const COLOR_TEXT = 'FF243447';
    private const COLOR_DARK = 'FF111111';
    private const COLOR_MUTED = 'FF595959';
    private const COLOR_WHITE = 'FFFFFFFF';
    private const COLOR_GREEN_BORDER = 'FF70AD47';
    private const COLOR_TARGET = 'FF006B5A';
    private const COLOR_REALISASI = 'FFDF1B22';
    private const COLOR_GRID = 'FFD9D9D9';
    private const COLOR_RING = 'FF1A2B3C';
    private const COLOR_TEAL_CARD = 'FF74A3A6';
    private const COLOR_PEACH_CARD = 'FFFAD7BA';
    private const COLOR_ACCENT_ORANGE = 'FFDF8B26';
    private const COLOR_DOT_ORANGE = 'FFF4A236';
    private const COLOR_LINE_BLUE = 'FF4472C4';
    private const COLOR_LINE_ORANGE = 'FFED7D31';
    private const COLOR_LINE_GRAY = 'FFA5A5A5';

    public function index(Request $request, DashboardReportService $reportService)
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = max(2020, min(2099, $tahun));
        $bulan = max(1, min(12, $bulan));

        $data = $reportService->getMonevData($tahun, $bulan);
        $bulanList = DashboardReportService::BULAN_NAMA;

        return view('export.export-ppt', compact('data', 'bulanList', 'tahun', 'bulan'));
    }

    public function exportPpt(Request $request, DashboardReportService $reportService)
    {
        if ($request->filled('start') && !$request->filled('tahun')) {
            $parsed = Carbon::parse($request->input('end', $request->input('start')));
            $tahun = $parsed->year;
            $bulan = $parsed->month;
        } else {
            $validated = $request->validate([
                'tahun' => ['nullable', 'integer', 'min:2020', 'max:2099'],
                'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
            ]);
            $tahun = (int) ($validated['tahun'] ?? now()->year);
            $bulan = (int) ($validated['bulan'] ?? now()->month);
        }

        $data = $reportService->getMonevData($tahun, $bulan);
        $ppt = $this->buildPresentation($data);

        $writer = IOFactory::createWriter($ppt, 'PowerPoint2007');
        $filename = sprintf('Monev_ENV_%s_%d.pptx', $data['nama_bulan'], $data['tahun']);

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
     * Bangun objek PhpPresentation lengkap dari data Monev.
     */
    public function buildPresentation(array $data): PhpPresentation
    {
        $ppt = new PhpPresentation();
        $ppt->getLayout()->setDocumentLayout(DocumentLayout::LAYOUT_SCREEN_16X9);

        $ppt->getDocumentProperties()
            ->setCreator(config('app.name'))
            ->setTitle('Monev ENV ' . $data['nama_bulan'] . ' ' . $data['tahun'])
            ->setSubject('Monitoring dan Evaluasi Divisi Lingkungan');

        $logoPath = $this->resolveLogoPath();

        // SLIDE 1: Cover
        $coverSlide = $ppt->getActiveSlide();
        $this->buildCoverSlide($coverSlide, $data, $logoPath);

        // SLIDE 2: Kegiatan Reklamasi & Penanaman
        $reklamasiSlide = $ppt->createSlide();
        $this->buildReklamasiSlide($reklamasiSlide, $data, $logoPath);

        // SLIDE 3: Kegiatan Perawatan Tanaman (Ha)
        if (!empty($data['perawatan_tanaman'])) {
            $perawatanSlide = $ppt->createSlide();
            $this->buildPerawatanTanamanSlide($perawatanSlide, $data, $logoPath);
        }

        // SLIDE 4+: Pemantauan Kualitas Lingkungan (TSS & pH) per lokasi Settling Pond
        foreach ($data['water_quality'] ?? [] as $wqLocation) {
            $wqSlide = $ppt->createSlide();
            $this->buildWaterQualitySlide($wqSlide, $data, $wqLocation, $logoPath);
        }

        return $ppt;
    }

    private function buildCoverSlide(Slide $slide, array $data, ?string $logoPath): void
    {
        // Dekorasi lingkaran merah di pojok kanan bawah
        $outerArc = $slide->createAutoShape();
        $outerArc->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(765)
            ->setOffsetY(350)
            ->setWidth(250)
            ->setHeight(250);
        $outerArc->getFill()->setFillType(Fill::FILL_NONE);
        $outerArc->getOutline()->setWidth(2)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->setStartColor(new Color('FFF5C2C4'));

        $accentCircle = $slide->createAutoShape();
        $accentCircle->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(785)
            ->setOffsetY(370)
            ->setWidth(220)
            ->setHeight(220);
        $accentCircle->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_REALISASI));
        $accentCircle->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        if ($logoPath !== null) {
            $this->addImage($slide, $logoPath, 34, 24, 54, 54);
        }

        $this->addText(
            $slide,
            'Monitoring dan Evaluasi Divisi Lingkungan',
            100, 215, 760, 46,
            24, self::COLOR_NAVY, true
        );

        $this->addText(
            $slide,
            'Periode Bulan ' . $data['nama_bulan'] . ' ' . $data['tahun'],
            100, 265, 760, 36,
            16, self::COLOR_TEXT, false
        );
    }

    private function buildReklamasiSlide(Slide $slide, array $data, ?string $logoPath): void
    {
        $namaBulan = $data['nama_bulan'];
        $tahun = $data['tahun'];

        // Dekorasi oranye pojok kanan bawah (diletakkan paling belakang)
        $decorRing = $slide->createAutoShape();
        $decorRing->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(828)
            ->setOffsetY(434)
            ->setWidth(172)
            ->setHeight(172);
        $decorRing->getFill()->setFillType(Fill::FILL_NONE);
        $decorRing->getOutline()->setWidth(1)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->setStartColor(new Color('FFF6D8AE'));

        $decorCircle = $slide->createAutoShape();
        $decorCircle->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(846)
            ->setOffsetY(452)
            ->setWidth(144)
            ->setHeight(144);
        $decorCircle->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_ACCENT_ORANGE));
        $decorCircle->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        // Header judul & logo
        $this->addText(
            $slide,
            "Kegiatan Reklamasi Bulan {$namaBulan} {$tahun}",
            26, 14, 780, 36,
            18, self::COLOR_NAVY, true
        );

        if ($logoPath !== null) {
            $this->addImage($slide, $logoPath, 876, 8, 54, 54);
        }

        // Panel Atas: Realisasi Reklamasi
        $rek = $data['reklamasi'];
        $maxRekMonthly = !empty($rek['target']) ? max(array_merge($rek['target'], array_filter($rek['realisasi'], fn ($v) => $v !== null))) : 0;
        $rekAxisMax = max(5, (int) ceil($maxRekMonthly * 1.4));

        $this->addChartSection($slide, [
            'box_y' => 58,
            'title' => "Realisasi Reklamasi Tahun {$tahun}",
            'labels' => $data['labels'],
            'target' => $rek['target'],
            'realisasi' => $rek['realisasi'],
            'total_target' => $rek['total_target'],
            'total_realisasi' => $rek['total_realisasi'],
            'decimals' => 2,
            'dlbl_format' => '0.00',
            'y_axis_visible' => true,
            'y_axis_max' => $rekAxisMax,
            'y_axis_format' => '0.00',
            'include_target_total_in_chart' => false,
            'chart_x' => 28,
            'chart_w' => 668,
        ]);

        $this->addSummaryBlock($slide, [
            'top_y' => 68,
            'persentase' => $rek['persentase'],
            'card_bg' => self::COLOR_TEAL_CARD,
            'line1_label' => "Luas Realisasi Reklamasi s/d {$namaBulan} {$tahun} : ",
            'line1_value' => number_format($rek['total_realisasi'], 2, '.', '') . ' ha',
            'line2_label' => "Luas Rencana Reklamasi Tahun {$tahun} : ",
            'line2_value' => number_format($rek['total_target'], 2, '.', '') . ' ha',
            'card_h' => 76,
        ]);

        // Panel Bawah: Realisasi Penanaman
        $pen = $data['penanaman'];

        $this->addChartSection($slide, [
            'box_y' => 296,
            'title' => "Realisasi Penanaman Tahun {$tahun}",
            'labels' => $data['labels'],
            'target' => $pen['target'],
            'realisasi' => $pen['realisasi'],
            'total_target' => $pen['total_target'],
            'total_realisasi' => $pen['total_realisasi'],
            'decimals' => 0,
            'dlbl_format' => '0',
            'y_axis_visible' => false,
            'y_axis_max' => null,
            'y_axis_format' => '0',
            'include_target_total_in_chart' => true,
            'chart_x' => 84,
            'chart_w' => 612,
        ]);

        $this->addSummaryBlock($slide, [
            'top_y' => 306,
            'persentase' => $pen['persentase'],
            'card_bg' => self::COLOR_PEACH_CARD,
            'line1_label' => "Penanaman s/d {$namaBulan} {$tahun} : ",
            'line1_value' => $pen['total_realisasi'] . ' Pohon',
            'line2_label' => "Rencana Penanaman Tahun {$tahun} : ",
            'line2_value' => $pen['total_target'] . ' Pohon',
            'card_h' => 64,
        ]);
    }

    /**
     * Gambar satu kotak section lengkap: border hijau, judul, bar chart, tabel data, dan legenda.
     */
    private function addChartSection(Slide $slide, array $cfg): void
    {
        $boxX = 24;
        $boxY = $cfg['box_y'];
        $boxW = 680;
        $boxH = 228;

        // Kotak bingkai luar hijau
        $box = $slide->createRichTextShape()
            ->setOffsetX($boxX)
            ->setOffsetY($boxY)
            ->setWidth($boxW)
            ->setHeight($boxH);
        $box->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_WHITE));
        $box->getBorder()
            ->setLineStyle(Border::LINE_SINGLE)
            ->setLineWidth(1.5)
            ->setColor(new Color(self::COLOR_GREEN_BORDER));

        // Judul box di tengah atas
        $titleBox = $slide->createRichTextShape()
            ->setOffsetX(235)
            ->setOffsetY($boxY + 6)
            ->setWidth(258)
            ->setHeight(22);
        $titleBox->setInsetTop(2)->setInsetBottom(2)->setInsetLeft(4)->setInsetRight(4);
        $titleBox->getBorder()
            ->setLineStyle(Border::LINE_SINGLE)
            ->setLineWidth(0.75)
            ->setColor(new Color(self::COLOR_TEXT));
        $titleParagraph = $titleBox->getActiveParagraph();
        $titleParagraph->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $titleRun = $titleBox->createTextRun($cfg['title']);
        $titleRun->getFont()
            ->setName('Arial')
            ->setSize(11)
            ->setBold(true)
            ->setColor(new Color(self::COLOR_TEXT));

        // Data series untuk Bar Chart
        $categories = array_merge($cfg['labels'], ['Total']);
        $targetChartValues = array_merge(
            $cfg['target'],
            [$cfg['include_target_total_in_chart'] ? $cfg['total_target'] : null]
        );
        $realisasiChartValues = array_merge(
            $cfg['realisasi'],
            [$cfg['total_realisasi']]
        );

        $targetAssoc = array_combine($categories, $targetChartValues);
        $realisasiAssoc = array_combine($categories, $realisasiChartValues);

        $chart = $slide->createChartShape();
        $chart->setName($cfg['title'])
            ->setOffsetX($cfg['chart_x'])
            ->setOffsetY($boxY + 26)
            ->setWidth($cfg['chart_w'])
            ->setHeight(130);
        $chart->setDisplayBlankAs(Chart::BLANKAS_GAP);
        $chart->setIncludeSpreadsheet(true);
        $chart->getTitle()->setVisible(false);
        $chart->getLegend()->setVisible(false);
        $chart->getFill()->setFillType(Fill::FILL_NONE);
        $chart->getBorder()->setLineStyle(Border::LINE_NONE);

        $targetSeries = new Series('Target', $targetAssoc);
        $targetSeries->setShowValue(false);
        $targetSeries->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_TARGET));

        $realisasiSeries = new Series('Realisasi', $realisasiAssoc);
        $realisasiSeries->setShowValue(true);
        $realisasiSeries->setLabelPosition(Series::LABEL_OUTSIDEEND);
        $realisasiSeries->setDlblNumFormat($cfg['dlbl_format']);
        $realisasiSeries->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_REALISASI));
        $realisasiSeries->getFont()->setName('Arial')->setSize(7)->setBold(true)->setColor(new Color(self::COLOR_TEXT));

        $bar = new Bar();
        $bar->setBarDirection(Bar::DIRECTION_VERTICAL);
        $bar->setBarGrouping(Bar::GROUPING_CLUSTERED);
        $bar->setGapWidthPercent(120);
        $bar->setOverlapWidthPercent(-15);
        $bar->addSeries($targetSeries);
        $bar->addSeries($realisasiSeries);

        $plotArea = $chart->getPlotArea();
        $plotArea->setType($bar);

        $axisX = $plotArea->getAxisX();
        $axisX->setTitle('');
        $axisX->setIsVisible(false);

        $axisY = $plotArea->getAxisY();
        $axisY->setTitle('');
        $axisY->setMinBounds(0);
        if ($cfg['y_axis_max'] !== null) {
            $axisY->setMaxBounds($cfg['y_axis_max']);
            $axisY->setMajorUnit((float) $cfg['y_axis_max']);
        }
        $axisY->setFormatCode($cfg['y_axis_format']);
        $axisY->setIsVisible($cfg['y_axis_visible']);
        $axisY->getTickLabelFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_MUTED));

        // Tabel Data tepat di bawah grafik
        $this->addDataTable(
            $slide,
            32,
            $boxY + 156,
            $categories,
            $cfg['target'],
            $cfg['realisasi'],
            $cfg['total_target'],
            $cfg['total_realisasi'],
            $cfg['decimals']
        );

        // Legenda di bagian bawah kotak
        $legend = $slide->createRichTextShape()
            ->setOffsetX($boxX)
            ->setOffsetY($boxY + 207)
            ->setWidth($boxW)
            ->setHeight(16);
        $legend->setInsetTop(0)->setInsetBottom(0);
        $legend->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $r1 = $legend->createTextRun('■ ');
        $r1->getFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_TARGET));
        $r2 = $legend->createTextRun('Target    ');
        $r2->getFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_TEXT));
        $r3 = $legend->createTextRun('■ ');
        $r3->getFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_REALISASI));
        $r4 = $legend->createTextRun('Realisasi');
        $r4->getFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_TEXT));
    }

    /**
     * Buat tabel data Target vs Realisasi 14 kolom (Label + 12 Bulan + Total).
     */
    private function addDataTable(
        Slide $slide,
        int $x,
        int $y,
        array $categories,
        array $target,
        array $realisasi,
        float|int $totalTarget,
        float|int $totalRealisasi,
        int $decimals
    ): void {
        $labelColW = 66;
        $dataColW = 46;
        $totalCols = 14;
        $tableW = $labelColW + ($dataColW * 13);

        $table = $slide->createTableShape($totalCols);
        $table->setOffsetX($x)->setOffsetY($y)->setWidth($tableW)->setHeight(48);

        $formatVal = fn ($val): string => $val === null
            ? ''
            : ($decimals > 0 ? number_format((float) $val, $decimals, '.', '') : (string) ((int) $val));

        $rowsData = [
            ['type' => 'header', 'values' => array_merge([''], $categories)],
            ['type' => 'target', 'label' => 'Target', 'color' => self::COLOR_TARGET, 'values' => array_merge($target, [$totalTarget])],
            ['type' => 'realisasi', 'label' => 'Realisasi', 'color' => self::COLOR_REALISASI, 'values' => array_merge($realisasi, [$totalRealisasi])],
        ];

        foreach ($rowsData as $rowDef) {
            $row = $table->createRow();
            $row->setHeight(16);

            if ($rowDef['type'] === 'header') {
                foreach ($rowDef['values'] as $colIdx => $text) {
                    $cell = $row->getCell($colIdx);
                    $cell->setWidth($colIdx === 0 ? $labelColW : $dataColW);
                    $this->styleTableCell($cell);
                    if ($text !== '') {
                        $run = $cell->createTextRun((string) $text);
                        $run->getFont()->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_TEXT));
                    }
                }
                continue;
            }

            // Kolom 0: simbol warna + label
            $labelCell = $row->getCell(0);
            $labelCell->setWidth($labelColW);
            $this->styleTableCell($labelCell, Alignment::HORIZONTAL_LEFT);

            $squareRun = $labelCell->createTextRun('■ ');
            $squareRun->getFont()->setName('Arial')->setSize(7)->setColor(new Color($rowDef['color']));
            $labelRun = $labelCell->createTextRun($rowDef['label']);
            $labelRun->getFont()->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_TEXT));

            foreach ($rowDef['values'] as $idx => $val) {
                $cell = $row->getCell($idx + 1);
                $cell->setWidth($dataColW);
                $this->styleTableCell($cell);
                $formatted = $formatVal($val);
                if ($formatted !== '') {
                    $run = $cell->createTextRun($formatted);
                    $run->getFont()->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_TEXT));
                }
            }
        }
    }

    private function styleTableCell($cell, string $hAlign = Alignment::HORIZONTAL_CENTER): void
    {
        $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_WHITE));
        $cell->getActiveParagraph()->getAlignment()
            ->setHorizontal($hAlign)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $borders = $cell->getBorders();
        foreach (['getTop', 'getBottom', 'getLeft', 'getRight'] as $getter) {
            $borders->{$getter}()
                ->setLineStyle(Border::LINE_SINGLE)
                ->setLineWidth(0.5)
                ->setColor(new Color(self::COLOR_GRID));
        }
    }

    /**
     * Gambar ring persentase dan kotak ringkasan di kolom kanan.
     */
    private function addSummaryBlock(Slide $slide, array $cfg): void
    {
        $topY = $cfg['top_y'];

        // Lingkaran persentase
        $ring = $slide->createAutoShape();
        $ring->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(778)
            ->setOffsetY($topY)
            ->setWidth(96)
            ->setHeight(96);
        $ring->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_WHITE));
        $ring->getOutline()->setWidth(4)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->setStartColor(new Color(self::COLOR_RING));

        $pctText = $slide->createRichTextShape()
            ->setOffsetX(778)
            ->setOffsetY($topY + 30)
            ->setWidth(96)
            ->setHeight(36);
        $pctText->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $pctRun = $pctText->createTextRun(number_format($cfg['persentase'], 2, '.', '') . '%');
        $pctRun->getFont()->setName('Arial')->setSize(13)->setBold(true)->setColor(new Color(self::COLOR_TEXT));

        // Kotak ringkasan berwarna di bawah lingkaran
        $card = $slide->createRichTextShape()
            ->setOffsetX(716)
            ->setOffsetY($topY + 106)
            ->setWidth(220)
            ->setHeight($cfg['card_h']);
        $card->setInsetTop(6)->setInsetBottom(6)->setInsetLeft(8)->setInsetRight(8);
        $card->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($cfg['card_bg']));
        $card->getBorder()->setLineStyle(Border::LINE_NONE);

        $p1 = $card->getActiveParagraph();
        $p1->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $r1a = $p1->createTextRun($cfg['line1_label']);
        $r1a->getFont()->setName('Arial')->setSize(9)->setColor(new Color(self::COLOR_DARK));
        $r1b = $p1->createTextRun($cfg['line1_value']);
        $r1b->getFont()->setName('Arial')->setSize(9)->setBold(true)->setColor(new Color(self::COLOR_DARK));

        $p2 = $card->createParagraph();
        $p2->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $r2a = $p2->createTextRun($cfg['line2_label']);
        $r2a->getFont()->setName('Arial')->setSize(9)->setColor(new Color(self::COLOR_DARK));
        $r2b = $p2->createTextRun($cfg['line2_value']);
        $r2b->getFont()->setName('Arial')->setSize(9)->setBold(true)->setColor(new Color(self::COLOR_DARK));
    }

    /**
     * Slide Pemantauan Kualitas Lingkungan (TSS & pH) per lokasi Settling Pond.
     */
    private function buildWaterQualitySlide(Slide $slide, array $data, array $wq, ?string $logoPath): void
    {
        // Dekorasi pojok kiri bawah (grid titik 4x3 oranye)
        $this->addDotGrid($slide, 26, 464, 4, 3, 10, 22, self::COLOR_DOT_ORANGE);

        // Dekorasi lingkaran oranye pojok kanan bawah
        $decorCircle = $slide->createAutoShape();
        $decorCircle->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(850)
            ->setOffsetY(448)
            ->setWidth(120)
            ->setHeight(120);
        $decorCircle->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_DOT_ORANGE));
        $decorCircle->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        // Header judul 2 baris di tengah atas
        $header = $slide->createRichTextShape()
            ->setOffsetX(110)
            ->setOffsetY(14)
            ->setWidth(710)
            ->setHeight(44);
        $header->setInsetTop(2)->setInsetBottom(2);

        $h1 = $header->getActiveParagraph();
        $h1->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $r1 = $h1->createTextRun(
            'PEMANTAUAN KUALITAS LINGKUNGAN BULAN ' . strtoupper($data['nama_bulan']) . ' ' . $data['tahun']
        );
        $r1->getFont()->setName('Arial')->setSize(13)->setBold(true)->setColor(new Color(self::COLOR_DARK));

        $h2 = $header->createParagraph();
        $h2->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $r2 = $h2->createTextRun(strtoupper($wq['lokasi']));
        $r2->getFont()->setName('Arial')->setSize(13)->setBold(true)->setColor(new Color(self::COLOR_DARK));

        if ($logoPath !== null) {
            $this->addImage($slide, $logoPath, 876, 10, 52, 52);
        }

        $days = $wq['days'];
        $dayCount = count($days);

        // Grafik Atas: TSS
        $tssNonNull = array_filter($wq['tss'], fn ($v) => $v !== null);
        $maxTssVal = !empty($tssNonNull) ? max($tssNonNull) : 0;
        $tssAxisMax = max(100, (int) (ceil(max($maxTssVal, $wq['bm_tss']) / 50) * 50));

        $tssSeries = [
            $this->createLineSeries('TSS', array_combine($days, $wq['tss']), self::COLOR_LINE_BLUE, true, 5),
            $this->createLineSeries(
                'Baku Mutu',
                array_combine($days, array_fill(0, $dayCount, $wq['bm_tss'])),
                self::COLOR_LINE_ORANGE,
                false,
                4
            ),
        ];

        $this->addLineChart($slide, [
            'title' => 'TSS',
            'x' => 48,
            'y' => 66,
            'w' => 612,
            'h' => 192,
            'series' => $tssSeries,
            'y_min' => 0,
            'y_max' => $tssAxisMax,
            'y_major' => (float) $tssAxisMax,
            'y_format' => '0',
        ]);

        // Grafik Bawah: pH
        $phSeries = [
            $this->createLineSeries('pH', array_combine($days, $wq['ph']), self::COLOR_LINE_BLUE, true, 5),
            $this->createLineSeries(
                'BM Atas',
                array_combine($days, array_fill(0, $dayCount, $wq['bm_ph_atas'])),
                self::COLOR_LINE_ORANGE,
                false,
                4
            ),
            $this->createLineSeries(
                'BM Bawah',
                array_combine($days, array_fill(0, $dayCount, $wq['bm_ph_bawah'])),
                self::COLOR_LINE_GRAY,
                false,
                4
            ),
        ];

        $this->addLineChart($slide, [
            'title' => 'pH',
            'x' => 48,
            'y' => 262,
            'w' => 612,
            'h' => 196,
            'series' => $phSeries,
            'y_min' => 0,
            'y_max' => 12,
            'y_major' => 12.0,
            'y_format' => '0',
        ]);

        // Panel kanan: 2 frame foto dokumentasi
        $photos = $wq['photos'] ?? [];
        $this->addPhotoPanel($slide, $photos[0] ?? null, 682, 72, 236, 178, 'Dokumentasi Foto 1');
        $this->addPhotoPanel($slide, $photos[1] ?? null, 682, 258, 236, 178, 'Dokumentasi Foto 2');
    }

    private function addLineChart(Slide $slide, array $cfg): void
    {
        $chart = $slide->createChartShape();
        $chart->setName($cfg['title'])
            ->setOffsetX($cfg['x'])
            ->setOffsetY($cfg['y'])
            ->setWidth($cfg['w'])
            ->setHeight($cfg['h']);
        $chart->setDisplayBlankAs(Chart::BLANKAS_GAP);
        $chart->setIncludeSpreadsheet(true);
        $chart->getFill()->setFillType(Fill::FILL_NONE);
        $chart->getBorder()->setLineStyle(Border::LINE_NONE);

        $title = $chart->getTitle();
        $title->setVisible(true)->setText($cfg['title']);
        $title->getFont()->setName('Arial')->setSize(13)->setBold(false)->setColor(new Color(self::COLOR_MUTED));

        $legend = $chart->getLegend();
        $legend->setVisible(true)->setPosition(Legend::POSITION_BOTTOM);
        $legend->getFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_MUTED));

        $line = new Line();
        $line->setIsSmooth(false);
        foreach ($cfg['series'] as $series) {
            $line->addSeries($series);
        }

        $plotArea = $chart->getPlotArea();
        $plotArea->setType($line);

        $axisX = $plotArea->getAxisX();
        $axisX->setTitle('');
        $axisX->setMajorUnit(1);
        $axisX->getTickLabelFont()->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_MUTED));

        $axisY = $plotArea->getAxisY();
        $axisY->setTitle('');
        $axisY->setMinBounds($cfg['y_min']);
        $axisY->setMaxBounds($cfg['y_max']);
        $axisY->setMajorUnit($cfg['y_major']);
        $axisY->setFormatCode($cfg['y_format']);
        $axisY->getTickLabelFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_MUTED));
    }

    private function createLineSeries(
        string $title,
        array $values,
        string $colorHex,
        bool $showValues,
        int $markerSize
    ): Series {
        $series = new Series($title, $values);
        $series->setShowValue($showValues);
        $series->setLabelPosition(Series::LABEL_TOP);
        $series->getFont()->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_TEXT));

        $outline = new Outline();
        $outline->setWidth(2)->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($colorHex));
        $series->setOutline($outline);

        $marker = $series->getMarker();
        $marker->setSymbol(Marker::SYMBOL_CIRCLE)->setSize($markerSize);
        $marker->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($colorHex));
        $marker->getBorder()->setLineStyle(Border::LINE_SINGLE)->setColor(new Color($colorHex));

        return $series;
    }

    private function addPhotoPanel(
        Slide $slide,
        ?string $photoPath,
        int $x,
        int $y,
        int $w,
        int $h,
        string $placeholderLabel
    ): void {
        $frame = $slide->createRichTextShape()
            ->setOffsetX($x)
            ->setOffsetY($y)
            ->setWidth($w)
            ->setHeight($h);
        $frame->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FFF8FAFC'));
        $frame->getBorder()
            ->setLineStyle(Border::LINE_SINGLE)
            ->setLineWidth(2)
            ->setColor(new Color(self::COLOR_TARGET));

        if ($photoPath !== null && is_file($photoPath)) {
            $img = new DrawingFile();
            $img->setName($placeholderLabel)
                ->setPath($photoPath)
                ->setResizeProportional(false)
                ->setOffsetX($x + 3)
                ->setOffsetY($y + 3)
                ->setWidth($w - 6)
                ->setHeight($h - 6);
            $slide->addShape($img);
            return;
        }

        $frame->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $run = $frame->createTextRun($placeholderLabel . "\n(Belum ada dokumentasi)");
        $run->getFont()->setName('Arial')->setSize(9)->setColor(new Color(self::COLOR_MUTED));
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
                    ->setWidth($diameter)
                    ->setHeight($diameter);
                $dot->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($colorHex));
                $dot->getOutline()->getFill()->setFillType(Fill::FILL_NONE);
            }
        }
    }

    /**
     * Slide Kegiatan Perawatan Tanaman (Luas Ha Multi-Tahun dari jumlah_tanaman * 9.09 / 10000).
     */
    private function buildPerawatanTanamanSlide(Slide $slide, array $data, ?string $logoPath): void
    {
        $namaBulan = $data['nama_bulan'];
        $tahun = $data['tahun'];
        $pt = $data['perawatan_tanaman'];
        $years = $pt['years'] ?? [];
        $bulanLabels = $pt['bulan_labels'] ?? ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $categories = array_merge($bulanLabels, ['Total']);

        // Dekorasi oranye pojok kanan bawah
        $decorRing = $slide->createAutoShape();
        $decorRing->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(828)
            ->setOffsetY(434)
            ->setWidth(172)
            ->setHeight(172);
        $decorRing->getFill()->setFillType(Fill::FILL_NONE);
        $decorRing->getOutline()->setWidth(1)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->setStartColor(new Color('FFF6D8AE'));

        $decorCircle = $slide->createAutoShape();
        $decorCircle->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(846)
            ->setOffsetY(452)
            ->setWidth(144)
            ->setHeight(144);
        $decorCircle->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_ACCENT_ORANGE));
        $decorCircle->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        // Header judul & logo
        $this->addText(
            $slide,
            "Kegiatan Perawatan Tanaman Bulan {$namaBulan} {$tahun}",
            26, 14, 780, 36,
            18, self::COLOR_NAVY, true
        );

        if ($logoPath !== null) {
            $this->addImage($slide, $logoPath, 876, 8, 54, 54);
        }

        // Subjudul grafik
        $subTitle = $slide->createRichTextShape()
            ->setOffsetX(26)
            ->setOffsetY(92)
            ->setWidth(880)
            ->setHeight(22);
        $subTitle->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $subRun = $subTitle->createTextRun('PERAWATAN TANAMAN (HA)');
        $subRun->getFont()->setName('Arial')->setSize(10.5)->setBold(true)->setColor(new Color(self::COLOR_MUTED));

        $palette = [
            self::COLOR_LINE_BLUE,
            'FF92D050',
            'FF548235',
            self::COLOR_LINE_ORANGE,
            self::COLOR_TARGET,
        ];

        $maxMonthly = 0.0;
        foreach ($years as $yrData) {
            foreach ($yrData['values'] as $v) {
                if ($v !== null && $v > $maxMonthly) {
                    $maxMonthly = (float) $v;
                }
            }
        }
        $yAxisMax = max(10, (int) ceil($maxMonthly * 1.25));
        $yMajor = $yAxisMax <= 12 ? 1.0 : (float) ceil($yAxisMax / 10);

        // Grafik Batang Multi-Tahun
        $chart = $slide->createChartShape();
        $chart->setName('Perawatan Tanaman (Ha)')
            ->setOffsetX(76)
            ->setOffsetY(116)
            ->setWidth(838)
            ->setHeight(168);
        $chart->setDisplayBlankAs(Chart::BLANKAS_GAP);
        $chart->setIncludeSpreadsheet(true);
        $chart->getTitle()->setVisible(false);
        $chart->getLegend()->setVisible(false);
        $chart->getFill()->setFillType(Fill::FILL_NONE);
        $chart->getBorder()->setLineStyle(Border::LINE_NONE);

        $bar = new Bar();
        $bar->setBarDirection(Bar::DIRECTION_VERTICAL);
        $bar->setBarGrouping(Bar::GROUPING_CLUSTERED);
        $bar->setGapWidthPercent(120);
        $bar->setOverlapWidthPercent(-15);

        foreach ($years as $idx => $yrData) {
            $colorHex = $palette[$idx % count($palette)];
            $vals = array_merge($yrData['values'], [$yrData['total'] > 0 ? $yrData['total'] : null]);
            $series = new Series((string) $yrData['tahun'], array_combine($categories, $vals));
            $series->setShowValue(true);
            $series->setLabelPosition(Series::LABEL_OUTSIDEEND);
            $series->setDlblNumFormat('0.###');
            $series->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($colorHex));
            $series->getFont()->setName('Arial')->setSize(6.5)->setColor(new Color(self::COLOR_TEXT));
            $bar->addSeries($series);
        }

        $plotArea = $chart->getPlotArea();
        $plotArea->setType($bar);

        $axisX = $plotArea->getAxisX();
        $axisX->setTitle('');
        $axisX->setIsVisible(false);

        $axisY = $plotArea->getAxisY();
        $axisY->setTitle('');
        $axisY->setCrossesAt(Axis::CROSSES_MAX);
        $axisY->setMinBounds(0);
        $axisY->setMaxBounds($yAxisMax);
        $axisY->setMajorUnit($yMajor);
        $axisY->setFormatCode('0');
        $axisY->getTickLabelFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_MUTED));

        // Tabel Data di bawah grafik (14 kolom)
        $labelColW = 54;
        $dataColW = 62;
        $tableW = $labelColW + ($dataColW * 13);
        $rowCount = 1 + count($years);
        $table = $slide->createTableShape(14);
        $table->setOffsetX(26)->setOffsetY(284)->setWidth($tableW)->setHeight($rowCount * 18);

        $headerRow = $table->createRow()->setHeight(18);
        $h0 = $headerRow->getCell(0);
        $h0->setWidth($labelColW);
        $this->styleTableCell($h0);
        foreach ($categories as $cIdx => $catLabel) {
            $cell = $headerRow->getCell($cIdx + 1);
            $cell->setWidth($dataColW);
            $this->styleTableCell($cell);
            $cell->createTextRun($catLabel)->getFont()
                ->setName('Arial')->setSize(6.5)->setColor(new Color(self::COLOR_TEXT));
        }

        $formatHa = static function (?float $val): string {
            if ($val === null || $val <= 0) {
                return '';
            }

            return rtrim(rtrim(number_format($val, 3, '.', ''), '0'), '.');
        };

        foreach ($years as $idx => $yrData) {
            $colorHex = $palette[$idx % count($palette)];
            $row = $table->createRow()->setHeight(18);

            $lblCell = $row->getCell(0);
            $lblCell->setWidth($labelColW);
            $this->styleTableCell($lblCell, Alignment::HORIZONTAL_LEFT);
            $sq = $lblCell->createTextRun('■ ');
            $sq->getFont()->setName('Arial')->setSize(7)->setColor(new Color($colorHex));
            $yrRun = $lblCell->createTextRun((string) $yrData['tahun']);
            $yrRun->getFont()->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_TEXT));

            foreach ($yrData['values'] as $mIdx => $val) {
                $cell = $row->getCell($mIdx + 1);
                $cell->setWidth($dataColW);
                $this->styleTableCell($cell);
                $txt = $formatHa($val);
                if ($txt !== '') {
                    $cell->createTextRun($txt)->getFont()
                        ->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_TEXT));
                }
            }

            $totCell = $row->getCell(13);
            $totCell->setWidth($dataColW);
            $this->styleTableCell($totCell);
            $totTxt = $formatHa((float) $yrData['total']);
            if ($totTxt !== '') {
                $totCell->createTextRun($totTxt)->getFont()
                    ->setName('Arial')->setSize(7)->setBold(true)->setColor(new Color(self::COLOR_TEXT));
            }
        }

        // Kotak Total Luas s/d Bulan Terpilih + Ring Persentase di bawah tabel
        $summaryBox = $slide->createRichTextShape()
            ->setOffsetX(232)
            ->setOffsetY(426)
            ->setWidth(240)
            ->setHeight(28);
        $summaryBox->setInsetTop(4)->setInsetBottom(4)->setInsetLeft(8)->setInsetRight(8);
        $summaryBox->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_PEACH_CARD));
        $summaryBox->getBorder()->setLineStyle(Border::LINE_NONE);
        $sp = $summaryBox->getActiveParagraph();
        $sp->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sr1 = $sp->createTextRun("Total Luas Perawatan Tanaman s/d {$namaBulan} : ");
        $sr1->getFont()->setName('Arial')->setSize(8.5)->setColor(new Color(self::COLOR_DARK));
        $sr2 = $sp->createTextRun(number_format((float) $pt['total_sd_bulan'], 2, '.', '') . ' ha');
        $sr2->getFont()->setName('Arial')->setSize(8.5)->setBold(true)->setColor(new Color(self::COLOR_DARK));

        $ring = $slide->createAutoShape();
        $ring->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(486)
            ->setOffsetY(398)
            ->setWidth(92)
            ->setHeight(92);
        $ring->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_WHITE));
        $ring->getOutline()->setWidth(4)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->setStartColor(new Color(self::COLOR_RING));

        $pctText = $slide->createRichTextShape()
            ->setOffsetX(486)
            ->setOffsetY(426)
            ->setWidth(92)
            ->setHeight(36);
        $pctText->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $pctRun = $pctText->createTextRun(number_format((float) $pt['persentase'], 1, '.', '') . '%');
        $pctRun->getFont()->setName('Arial')->setSize(13)->setBold(true)->setColor(new Color(self::COLOR_TEXT));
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
            ->setOffsetX($x)
            ->setOffsetY($y)
            ->setWidth($width)
            ->setHeight($height);

        $shape->createTextRun($text)
            ->getFont()
            ->setName('Arial')
            ->setSize($fontSize)
            ->setBold($bold)
            ->setColor(new Color($color));
    }

    private function addImage(Slide $slide, string $path, int $x, int $y, int $width, int $height): void
    {
        $shape = new DrawingFile();
        $shape->setName('Logo Perusahaan')
            ->setPath($path)
            ->setResizeProportional(true)
            ->setOffsetX($x)
            ->setOffsetY($y)
            ->setWidth($width)
            ->setHeight($height);
        $slide->addShape($shape);
    }

    private function resolveLogoPath(): ?string
    {
        $candidates = [
            public_path('images/logoperusahaan.png'),
            public_path('assets/img/logoperusahaan.png'),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
