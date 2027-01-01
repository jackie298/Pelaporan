<?php

namespace App\Http\Controllers;

use App\Services\DashboardReportService;
use Illuminate\Http\Request;
use PhpOffice\PhpPresentation\DocumentLayout;
use PhpOffice\PhpPresentation\IOFactory;
use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\Shape\AutoShape;
use PhpOffice\PhpPresentation\Shape\Chart;
use PhpOffice\PhpPresentation\Shape\Chart\Legend;
use PhpOffice\PhpPresentation\Shape\Chart\Marker;
use PhpOffice\PhpPresentation\Shape\Chart\Series;
use PhpOffice\PhpPresentation\Shape\Chart\Type\Bar;
use PhpOffice\PhpPresentation\Shape\Chart\Type\Line;
use PhpOffice\PhpPresentation\Shape\Drawing\File as DrawingFile;
use PhpOffice\PhpPresentation\Slide;
use PhpOffice\PhpPresentation\Style\Alignment;
use PhpOffice\PhpPresentation\Style\Border;
use PhpOffice\PhpPresentation\Style\Color;
use PhpOffice\PhpPresentation\Style\Fill;
use PhpOffice\PhpPresentation\Style\Outline;

class HseCommitteeExportController extends Controller
{
    // Palet warna resmi HSE Committee Meeting (sesuai contoh slide)
    private const COLOR_NAVY = 'FF16325C';          // RGB 22, 50, 92
    private const COLOR_NAVY_BANNER = 'CC16325C';   // RGB 22, 50, 92 (80% opacity)
    private const COLOR_BLUE = 'FF0862A4';          // RGB 8, 98, 164
    private const COLOR_PALE_BLUE = 'FFCEE0ED';     // RGB 206, 224, 237
    private const COLOR_RED = 'FFED1C24';           // RGB 237, 28, 36
    private const COLOR_TEAL_DARK = 'FF0D726D';     // RGB 13, 114, 109
    private const COLOR_TEAL_LIGHT = 'FFA8CCCA';    // RGB 168, 204, 202
    private const COLOR_ORANGE = 'FFF69840';        // RGB 246, 152, 64
    private const COLOR_GREEN_BORDER = 'FF274E13';  // Border panel & judul Penanaman
    private const COLOR_GREEN_SERIES = 'FF8CC152';  // Hijau seri tahunan Perawatan Tanaman

    private const COLOR_TEXT = 'FF243447';
    private const COLOR_DARK = 'FF111111';
    private const COLOR_MUTED = 'FF595959';
    private const COLOR_WHITE = 'FFFFFFFF';
    private const COLOR_GRID = 'FFD9D9D9';

    private const LABELS_REKLAMASI = [
        'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
        'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
    ];

    private const LABELS_PENANAMAN = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    public function index(Request $request, DashboardReportService $reportService)
    {
        $tahun = max(2020, min(2099, (int) $request->input('tahun', now()->year)));
        $bulan = max(1, min(12, (int) $request->input('bulan', now()->month)));

        $data = $reportService->getMonevData($tahun, $bulan);
        $bulanList = DashboardReportService::BULAN_NAMA;

        return view('export.export-hse-ppt', compact('data', 'bulanList', 'tahun', 'bulan'));
    }

    public function exportPpt(Request $request, DashboardReportService $reportService)
    {
        $validated = $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2099'],
            'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
            'cover_title' => ['nullable', 'string', 'max:100'],
            'cover_badge_text' => ['nullable', 'string', 'max:30'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $tahun = (int) ($validated['tahun'] ?? now()->year);
        $bulan = (int) ($validated['bulan'] ?? now()->month);

        $data = $reportService->getMonevData($tahun, $bulan);
        $data['cover_title'] = trim((string) ($validated['cover_title'] ?? '')) ?: 'Kinerja Environment';
        $data['cover_badge_text'] = trim((string) ($validated['cover_badge_text'] ?? '')) ?: 'Environment';

        $tempBgPath = null;
        if ($request->hasFile('cover_image')) {
            $tempBgPath = $this->cropCoverImageTo16x9($request->file('cover_image')->getRealPath());
            if ($tempBgPath !== null) {
                $data['cover_bg_path'] = $tempBgPath;
            }
        }

        try {
            $ppt = $this->buildPresentation($data);
            $writer = IOFactory::createWriter($ppt, 'PowerPoint2007');
            $filename = sprintf('HSE_Committee_Meeting_%s_%d.pptx', $data['nama_bulan'], $data['tahun']);

            return response()->streamDownload(
                function () use ($writer, $tempBgPath) {
                    $writer->save('php://output');
                    if ($tempBgPath !== null && is_file($tempBgPath)) {
                        @unlink($tempBgPath);
                    }
                },
                $filename,
                [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                ]
            );
        } catch (\Throwable $e) {
            if ($tempBgPath !== null && is_file($tempBgPath)) {
                @unlink($tempBgPath);
            }
            throw $e;
        }
    }

    /**
     * Bangun presentasi HSE Committee Meeting:
     * Slide 1: Cover, Slide 2: Reklamasi & Penanaman, Slide 3: Perawatan Tanaman,
     * Slide 4: Settling Pond Rey Nabila, Slide 5: Settling Pond Jetty Lama.
     */
    public function buildPresentation(array $data): PhpPresentation
    {
        $ppt = new PhpPresentation();
        $ppt->getLayout()->setDocumentLayout(DocumentLayout::LAYOUT_SCREEN_16X9);

        $ppt->getDocumentProperties()
            ->setCreator(config('app.name'))
            ->setTitle('HSE Committee Meeting ' . $data['nama_bulan'] . ' ' . $data['tahun'])
            ->setSubject('Kinerja Environment - Reklamasi, Perawatan Tanaman & Kualitas Air');

        $logoPath = $this->resolveLogoPath();
        $coverBgPath = $data['cover_bg_path'] ?? $this->resolveCoverBgPath();
        $badgePath = $this->resolveEnvBadgePath();

        // SLIDE 1: Cover "Kinerja Environment"
        $this->buildCoverSlide($ppt->getActiveSlide(), $data, $coverBgPath, $badgePath);

        // SLIDE 2: Kegiatan Reklamasi & Penanaman
        $this->buildReklamasiSlide($ppt->createSlide(), $data, $logoPath);

        // SLIDE 3: Kegiatan Perawatan Tanaman (Ha)
        if (!empty($data['perawatan_tanaman'])) {
            $this->buildPerawatanTanamanSlide($ppt->createSlide(), $data, $logoPath);
        }

        // SLIDE 4 & 5: Water Management (Settling Pond Rey Nabila & Settling Pond Jetty Lama)
        foreach ($data['water_quality'] ?? [] as $wqLocation) {
            $this->buildWaterQualitySlide($ppt->createSlide(), $data, $wqLocation, $logoPath);
        }

        return $ppt;
    }

    private function buildCoverSlide(Slide $slide, array $data, ?string $coverBgPath, ?string $badgePath): void
    {
        // Background foto penuh 16:9
        if ($coverBgPath !== null && is_file($coverBgPath)) {
            $bgImg = new DrawingFile();
            $bgImg->setName('Cover Background')
                ->setPath($coverBgPath)
                ->setResizeProportional(false)
                ->setOffsetX(0)
                ->setOffsetY(0)
                ->setWidth(960)
                ->setHeight(540);
            $slide->addShape($bgImg);
        } else {
            $fallbackBg = $slide->createAutoShape();
            $fallbackBg->setType(AutoShape::TYPE_RECTANGLE)
                ->setOffsetX(0)
                ->setOffsetY(0)
                ->setWidth(960)
                ->setHeight(540);
            $fallbackBg->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_NAVY));
            $fallbackBg->getOutline()->getFill()->setFillType(Fill::FILL_NONE);
        }

        // Banner biru tua semi-transparan di tengah slide (RGB 22, 50, 92, opacity 80%)
        $banner = $slide->createAutoShape();
        $banner->setType(AutoShape::TYPE_RECTANGLE)
            ->setOffsetX(0)
            ->setOffsetY(162)
            ->setWidth(960)
            ->setHeight(192);
        $banner->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_NAVY_BANNER));
        $banner->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        // Badge lingkaran hijau + ikon tunas daun + teks "Environment"
        if ($badgePath !== null && is_file($badgePath)) {
            $badgeImg = new DrawingFile();
            $badgeImg->setName('Environment Icon')
                ->setPath($badgePath)
                ->setResizeProportional(true)
                ->setOffsetX(62)
                ->setOffsetY(194)
                ->setWidth(128)
                ->setHeight(128);
            $slide->addShape($badgeImg);
        } else {
            $greenCircle = $slide->createAutoShape();
            $greenCircle->setType(AutoShape::TYPE_OVAL)
                ->setOffsetX(62)
                ->setOffsetY(194)
                ->setWidth(128)
                ->setHeight(128);
            $greenCircle->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FF00AD6F'));
            $greenCircle->getOutline()->getFill()->setFillType(Fill::FILL_NONE);
        }

        $badgeLabel = $data['cover_badge_text'] ?? 'Environment';
        $badgeTextShape = $slide->createRichTextShape()
            ->setOffsetX(62)
            ->setOffsetY(282)
            ->setWidth(128)
            ->setHeight(26);
        $badgeTextShape->setInsetTop(0)->setInsetBottom(0)->setInsetLeft(0)->setInsetRight(0);
        $badgeTextShape->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $bRun = $badgeTextShape->createTextRun($badgeLabel);
        $bRun->getFont()
            ->setName('Arial')
            ->setSize(12)
            ->setBold(true)
            ->setColor(new Color(self::COLOR_WHITE));

        // Judul Cover: "Kinerja Environment" (Bold Italic Putih)
        $coverTitle = $data['cover_title'] ?? 'Kinerja Environment';
        $titleShape = $slide->createRichTextShape()
            ->setOffsetX(218)
            ->setOffsetY(216)
            ->setWidth(690)
            ->setHeight(82);
        $titleShape->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $tRun = $titleShape->createTextRun($coverTitle);
        $tRun->getFont()
            ->setName('Arial')
            ->setSize(42)
            ->setBold(true)
            ->setItalic(true)
            ->setColor(new Color(self::COLOR_WHITE));

        // Dekorasi kiri bawah: grid titik oranye 4 x 3
        $this->addDotGrid($slide, 28, 434, 4, 3, 11, 27, self::COLOR_ORANGE);

        // Dekorasi kanan bawah: lingkaran oranye besar + ring titik putih
        $this->addOrangeCornerDecor($slide, 792, 386, 206, 808, 436, 44);
    }

    private function buildReklamasiSlide(Slide $slide, array $data, ?string $logoPath): void
    {
        $namaBulan = $data['nama_bulan'];
        $tahun = $data['tahun'];

        // Dekorasi kanan bawah (diletakkan di belakang agar tidak menutupi teks kartu)
        $this->addOrangeCornerDecor($slide, 826, 432, 174, 838, 468, 42);

        // Header judul & logo perusahaan
        $this->addText(
            $slide,
            "Kegiatan Reklamasi Bulan {$namaBulan} {$tahun}",
            28, 16, 770, 36,
            19, self::COLOR_NAVY, true
        );

        if ($logoPath !== null) {
            $logo = new DrawingFile();
            $logo->setName('Logo Perusahaan')
                ->setPath($logoPath)
                ->setResizeProportional(true)
                ->setOffsetX(872)
                ->setOffsetY(8)
                ->setWidth(56)
                ->setHeight(56);
            $slide->addShape($logo);
        }

        // Panel Atas: Realisasi Reklamasi (bingkai oranye, box judul merah, kartu teal)
        $rek = $data['reklamasi'];
        $maxRekMonthly = !empty($rek['target'])
            ? max(array_merge($rek['target'], array_filter($rek['realisasi'], fn ($v) => $v !== null)))
            : 0;
        $rekAxisMax = max(5, (int) ceil($maxRekMonthly * 1.4));

        $this->addChartSection($slide, [
            'box_y' => 62,
            'box_h' => 222,
            'outer_border_color' => self::COLOR_ORANGE,
            'title_border_color' => self::COLOR_RED,
            'title' => "Realisasi Reklamasi Tahun {$tahun}",
            'labels' => self::LABELS_REKLAMASI,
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
            'top_y' => 76,
            'persentase' => $rek['persentase'],
            'card_bg' => self::COLOR_TEAL_LIGHT,
            'line1_label' => "Luas Realisasi Reklamasi s/d {$namaBulan} {$tahun} : ",
            'line1_value' => number_format((float) $rek['total_realisasi'], 2, '.', '') . ' ha',
            'line2_label' => "Luas Rencana Reklamasi Tahun {$tahun} : ",
            'line2_value' => number_format((float) $rek['total_target'], 2, '.', '') . ' ha',
            'card_h' => 76,
        ]);

        // Panel Bawah: Realisasi Penanaman (bingkai hijau tua, box judul hijau tua, kartu biru pucat)
        $pen = $data['penanaman'];

        $this->addChartSection($slide, [
            'box_y' => 296,
            'box_h' => 224,
            'outer_border_color' => self::COLOR_GREEN_BORDER,
            'title_border_color' => self::COLOR_GREEN_BORDER,
            'title' => "Realisasi Penanaman Tahun {$tahun}",
            'labels' => self::LABELS_PENANAMAN,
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
            'top_y' => 310,
            'persentase' => $pen['persentase'],
            'card_bg' => self::COLOR_PALE_BLUE,
            'line1_label' => "Penanaman s/d {$namaBulan} {$tahun} : ",
            'line1_value' => ((int) $pen['total_realisasi']) . ' Pohon',
            'line2_label' => "Rencana Penanaman Tahun {$tahun} : ",
            'line2_value' => ((int) $pen['total_target']) . ' Pohon',
            'card_h' => 68,
        ]);
    }

    private function addChartSection(Slide $slide, array $cfg): void
    {
        $boxX = 24;
        $boxY = $cfg['box_y'];
        $boxW = 680;
        $boxH = $cfg['box_h'];

        // Kotak bingkai luar
        $box = $slide->createRichTextShape()
            ->setOffsetX($boxX)
            ->setOffsetY($boxY)
            ->setWidth($boxW)
            ->setHeight($boxH);
        $box->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_WHITE));
        $box->getBorder()
            ->setLineStyle(Border::LINE_SINGLE)
            ->setLineWidth(1.5)
            ->setColor(new Color($cfg['outer_border_color']));

        // Judul section di tengah atas dengan border khusus
        $titleBox = $slide->createRichTextShape()
            ->setOffsetX(235)
            ->setOffsetY($boxY + 6)
            ->setWidth(258)
            ->setHeight(22);
        $titleBox->setInsetTop(2)->setInsetBottom(2)->setInsetLeft(4)->setInsetRight(4);
        $titleBox->getBorder()
            ->setLineStyle(Border::LINE_SINGLE)
            ->setLineWidth(1.0)
            ->setColor(new Color($cfg['title_border_color']));
        $titleBox->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $titleBox->createTextRun($cfg['title'])
            ->getFont()
            ->setName('Arial')
            ->setSize(11)
            ->setBold(true)
            ->setColor(new Color(self::COLOR_TEXT));

        // Data series Bar Chart
        $categories = array_merge($cfg['labels'], ['Total']);
        $targetChartValues = array_merge(
            $cfg['target'],
            [$cfg['include_target_total_in_chart'] ? $cfg['total_target'] : null]
        );
        $realisasiChartValues = array_merge(
            $cfg['realisasi'],
            [$cfg['total_realisasi']]
        );

        $chart = $slide->createChartShape();
        $chart->setName($cfg['title'])
            ->setOffsetX($cfg['chart_x'])
            ->setOffsetY($boxY + 26)
            ->setWidth($cfg['chart_w'])
            ->setHeight(126);
        $chart->setDisplayBlankAs(Chart::BLANKAS_GAP);
        $chart->setIncludeSpreadsheet(true);
        $chart->getTitle()->setVisible(false);
        $chart->getLegend()->setVisible(false);
        $chart->getFill()->setFillType(Fill::FILL_NONE);
        $chart->getBorder()->setLineStyle(Border::LINE_NONE);

        $targetSeries = new Series('Target', array_combine($categories, $targetChartValues));
        $targetSeries->setShowValue(false);
        $targetSeries->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_TEAL_DARK));

        $realisasiSeries = new Series('Realisasi', array_combine($categories, $realisasiChartValues));
        $realisasiSeries->setShowValue(true);
        $realisasiSeries->setLabelPosition(Series::LABEL_OUTSIDEEND);
        $realisasiSeries->setDlblNumFormat($cfg['dlbl_format']);
        $realisasiSeries->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_RED));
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

        // Tabel data tepat di bawah grafik
        $this->addDataTable(
            $slide,
            32,
            $boxY + 152,
            $categories,
            $cfg['target'],
            $cfg['realisasi'],
            $cfg['total_target'],
            $cfg['total_realisasi'],
            $cfg['decimals']
        );

        // Legenda bawah
        $legend = $slide->createRichTextShape()
            ->setOffsetX($boxX)
            ->setOffsetY($boxY + 203)
            ->setWidth($boxW)
            ->setHeight(16);
        $legend->setInsetTop(0)->setInsetBottom(0);
        $legend->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $legend->createTextRun('■ ')->getFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_TEAL_DARK));
        $legend->createTextRun('Target    ')->getFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_TEXT));
        $legend->createTextRun('■ ')->getFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_RED));
        $legend->createTextRun('Realisasi')->getFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_TEXT));
    }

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
        $tableW = $labelColW + ($dataColW * 13);

        $table = $slide->createTableShape(14);
        $table->setOffsetX($x)->setOffsetY($y)->setWidth($tableW)->setHeight(48);

        $formatVal = static fn ($val): string => $val === null
            ? ''
            : ($decimals > 0 ? number_format((float) $val, $decimals, '.', '') : (string) ((int) $val));

        $rowsData = [
            ['type' => 'header', 'values' => array_merge([''], $categories)],
            ['type' => 'target', 'label' => 'Target', 'color' => self::COLOR_TEAL_DARK, 'values' => array_merge($target, [$totalTarget])],
            ['type' => 'realisasi', 'label' => 'Realisasi', 'color' => self::COLOR_RED, 'values' => array_merge($realisasi, [$totalRealisasi])],
        ];

        foreach ($rowsData as $rowDef) {
            $row = $table->createRow()->setHeight(16);

            if ($rowDef['type'] === 'header') {
                foreach ($rowDef['values'] as $colIdx => $text) {
                    $cell = $row->getCell($colIdx);
                    $cell->setWidth($colIdx === 0 ? $labelColW : $dataColW);
                    $this->styleTableCell($cell);
                    if ($text !== '') {
                        $cell->createTextRun((string) $text)->getFont()
                            ->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_TEXT));
                    }
                }
                continue;
            }

            $labelCell = $row->getCell(0);
            $labelCell->setWidth($labelColW);
            $this->styleTableCell($labelCell, Alignment::HORIZONTAL_LEFT);
            $labelCell->createTextRun('■ ')->getFont()->setName('Arial')->setSize(7)->setColor(new Color($rowDef['color']));
            $labelCell->createTextRun($rowDef['label'])->getFont()->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_TEXT));

            foreach ($rowDef['values'] as $idx => $val) {
                $cell = $row->getCell($idx + 1);
                $cell->setWidth($dataColW);
                $this->styleTableCell($cell);
                $formatted = $formatVal($val);
                if ($formatted !== '') {
                    $cell->createTextRun($formatted)->getFont()
                        ->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_TEXT));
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

    private function addSummaryBlock(Slide $slide, array $cfg): void
    {
        $topY = $cfg['top_y'];

        // Ring persentase dengan border navy (#16325C)
        $ring = $slide->createAutoShape();
        $ring->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(778)
            ->setOffsetY($topY)
            ->setWidth(96)
            ->setHeight(96);
        $ring->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_WHITE));
        $ring->getOutline()->setWidth(4)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->setStartColor(new Color(self::COLOR_NAVY));

        $pctText = $slide->createRichTextShape()
            ->setOffsetX(778)
            ->setOffsetY($topY + 30)
            ->setWidth(96)
            ->setHeight(36);
        $pctText->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $pctText->createTextRun(number_format((float) $cfg['persentase'], 2, '.', '') . '%')
            ->getFont()
            ->setName('Arial')
            ->setSize(13)
            ->setBold(true)
            ->setColor(new Color(self::COLOR_TEXT));

        // Kartu ringkasan berwarna
        $card = $slide->createRichTextShape()
            ->setOffsetX(714)
            ->setOffsetY($topY + 106)
            ->setWidth(224)
            ->setHeight($cfg['card_h']);
        $card->setInsetTop(6)->setInsetBottom(6)->setInsetLeft(8)->setInsetRight(8);
        $card->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($cfg['card_bg']));
        $card->getBorder()->setLineStyle(Border::LINE_NONE);

        $p1 = $card->getActiveParagraph();
        $p1->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $p1->createTextRun($cfg['line1_label'])->getFont()->setName('Arial')->setSize(9)->setColor(new Color(self::COLOR_DARK));
        $p1->createTextRun($cfg['line1_value'])->getFont()->setName('Arial')->setSize(9)->setBold(true)->setColor(new Color(self::COLOR_DARK));

        $p2 = $card->createParagraph();
        $p2->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $p2->createTextRun($cfg['line2_label'])->getFont()->setName('Arial')->setSize(9)->setColor(new Color(self::COLOR_DARK));
        $p2->createTextRun($cfg['line2_value'])->getFont()->setName('Arial')->setSize(9)->setBold(true)->setColor(new Color(self::COLOR_DARK));
    }

    /**
     * SLIDE 3: Kegiatan Perawatan Tanaman (Ha) — palet warna HSE Committee Meeting.
     */
    private function buildPerawatanTanamanSlide(Slide $slide, array $data, ?string $logoPath): void
    {
        $namaBulan = $data['nama_bulan'];
        $tahun = $data['tahun'];
        $pt = $data['perawatan_tanaman'];
        $years = $pt['years'] ?? [];
        $bulanLabels = $pt['bulan_labels'] ?? [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        // Dekorasi lingkaran oranye + ring titik putih di kanan bawah
        $this->addOrangeCornerDecor($slide, 800, 422, 198, 816, 466, 46);

        // Header judul navy & logo kanan atas
        $this->addText(
            $slide,
            "Kegiatan Perawatan Tanaman Bulan {$namaBulan} {$tahun}",
            28, 16, 770, 36,
            19, self::COLOR_NAVY, true
        );

        if ($logoPath !== null) {
            $logo = new DrawingFile();
            $logo->setName('Logo Perusahaan')
                ->setPath($logoPath)
                ->setResizeProportional(true)
                ->setOffsetX(872)
                ->setOffsetY(8)
                ->setWidth(56)
                ->setHeight(56);
            $slide->addShape($logo);
        }

        // Subjudul grafik
        $subTitle = $slide->createRichTextShape()
            ->setOffsetX(40)
            ->setOffsetY(84)
            ->setWidth(860)
            ->setHeight(24);
        $subTitle->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $subTitle->createTextRun('PERAWATAN TANAMAN (HA)')
            ->getFont()
            ->setName('Arial')
            ->setSize(12)
            ->setBold(true)
            ->setColor(new Color(self::COLOR_MUTED));

        // Palet seri tahunan sesuai gambar (Navy, Biru, Hijau Muda, Oranye, Teal)
        $palette = [
            self::COLOR_NAVY,
            self::COLOR_BLUE,
            self::COLOR_GREEN_SERIES,
            'FFED7D31',
            self::COLOR_TEAL_DARK,
        ];

        // Legenda horizontal di bawah subjudul
        $legendShape = $slide->createRichTextShape()
            ->setOffsetX(40)
            ->setOffsetY(110)
            ->setWidth(860)
            ->setHeight(18);
        $legendShape->setInsetTop(0)->setInsetBottom(0);
        $legendShape->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        foreach ($years as $idx => $yrData) {
            $colorHex = $palette[$idx % count($palette)];
            $legendShape->createTextRun('■ ')->getFont()->setName('Arial')->setSize(8)->setColor(new Color($colorHex));
            $suffix = $idx < count($years) - 1 ? '    ' : '';
            $legendShape->createTextRun($yrData['tahun'] . $suffix)->getFont()->setName('Arial')->setSize(8)->setColor(new Color(self::COLOR_MUTED));
        }

        $maxMonthly = 0.0;
        foreach ($years as $yrData) {
            foreach ($yrData['values'] as $v) {
                if ($v !== null && $v > $maxMonthly) {
                    $maxMonthly = (float) $v;
                }
            }
        }
        $yAxisMax = max(6, (int) ceil($maxMonthly * 1.25));

        // Grafik batang multi-tahun (12 bulan Januari-Desember, tanpa kolom Total sesuai gambar)
        $chart = $slide->createChartShape();
        $chart->setName('Perawatan Tanaman (Ha)')
            ->setOffsetX(110)
            ->setOffsetY(134)
            ->setWidth(770)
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
        $bar->setGapWidthPercent(140);
        $bar->setOverlapWidthPercent(-20);

        foreach ($years as $idx => $yrData) {
            $colorHex = $palette[$idx % count($palette)];
            $series = new Series((string) $yrData['tahun'], array_combine($bulanLabels, $yrData['values']));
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
        $axisY->setMinBounds(0);
        $axisY->setMaxBounds($yAxisMax);
        $axisY->setIsVisible(false);

        // Tabel Data di bawah grafik (13 kolom: Label Tahun + 12 bulan)
        $labelColW = 54;
        $dataColW = 64;
        $tableW = $labelColW + ($dataColW * 12);
        $rowCount = 1 + count($years);
        $table = $slide->createTableShape(13);
        $table->setOffsetX(58)->setOffsetY(304)->setWidth($tableW)->setHeight($rowCount * 19);

        $headerRow = $table->createRow()->setHeight(19);
        $h0 = $headerRow->getCell(0);
        $h0->setWidth($labelColW);
        $this->styleTableCell($h0);
        foreach ($bulanLabels as $mIdx => $label) {
            $cell = $headerRow->getCell($mIdx + 1);
            $cell->setWidth($dataColW);
            $this->styleTableCell($cell);
            $cell->createTextRun($label)->getFont()
                ->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_TEXT));
        }

        $formatHa = static function (?float $val): string {
            if ($val === null || $val <= 0) {
                return '';
            }

            return rtrim(rtrim(number_format($val, 3, '.', ''), '0'), '.');
        };

        foreach ($years as $idx => $yrData) {
            $colorHex = $palette[$idx % count($palette)];
            $row = $table->createRow()->setHeight(19);

            $lblCell = $row->getCell(0);
            $lblCell->setWidth($labelColW);
            $this->styleTableCell($lblCell, Alignment::HORIZONTAL_LEFT);
            $lblCell->createTextRun('■ ')->getFont()->setName('Arial')->setSize(7)->setColor(new Color($colorHex));
            $lblCell->createTextRun((string) $yrData['tahun'])->getFont()->setName('Arial')->setSize(7)->setColor(new Color(self::COLOR_TEXT));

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
        }

        // Kartu ringkasan biru pucat (#CEE0ED) + lingkaran persentase navy (#16325C)
        $summaryY = 304 + ($rowCount * 19) + 26;
        $summaryBox = $slide->createRichTextShape()
            ->setOffsetX(76)
            ->setOffsetY($summaryY + 12)
            ->setWidth(290)
            ->setHeight(30);
        $summaryBox->setInsetTop(4)->setInsetBottom(4)->setInsetLeft(10)->setInsetRight(10);
        $summaryBox->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_PALE_BLUE));
        $summaryBox->getBorder()->setLineStyle(Border::LINE_NONE);
        $sp = $summaryBox->getActiveParagraph();
        $sp->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sp->createTextRun("Total Luas Perawatan Tanaman s/d {$namaBulan} : ")->getFont()
            ->setName('Arial')->setSize(9)->setColor(new Color(self::COLOR_DARK));
        $sp->createTextRun(number_format((float) $pt['total_sd_bulan'], 2, '.', '') . ' ha')->getFont()
            ->setName('Arial')->setSize(9)->setBold(true)->setColor(new Color(self::COLOR_DARK));

        $ring = $slide->createAutoShape();
        $ring->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(382)
            ->setOffsetY($summaryY - 12)
            ->setWidth(96)
            ->setHeight(96);
        $ring->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_WHITE));
        $ring->getOutline()->setWidth(4)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->setStartColor(new Color(self::COLOR_NAVY));

        $pctText = $slide->createRichTextShape()
            ->setOffsetX(382)
            ->setOffsetY($summaryY + 18)
            ->setWidth(96)
            ->setHeight(36);
        $pctText->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $pctText->createTextRun(number_format((float) $pt['persentase'], 2, '.', '') . '%')
            ->getFont()
            ->setName('Arial')
            ->setSize(13)
            ->setBold(true)
            ->setColor(new Color(self::COLOR_TEXT));
    }

    /**
     * SLIDE 4 & 5: Water Management (TSS & pH) per lokasi Settling Pond — palet biru HSE Committee.
     */
    private function buildWaterQualitySlide(Slide $slide, array $data, array $wq, ?string $logoPath): void
    {
        // Dekorasi pojok kiri bawah: grid titik oranye 4x3
        $this->addDotGrid($slide, 26, 456, 4, 3, 10, 22, self::COLOR_ORANGE);

        // Dekorasi lingkaran oranye polos pojok kanan bawah
        $decorCircle = $slide->createAutoShape();
        $decorCircle->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX(850)
            ->setOffsetY(444)
            ->setWidth(124)
            ->setHeight(124);
        $decorCircle->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_ORANGE));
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
        $h1->createTextRun(
            'PEMANTAUAN KUALITAS LINGKUNGAN BULAN ' . strtoupper($data['nama_bulan']) . ' ' . $data['tahun']
        )->getFont()->setName('Arial')->setSize(13)->setBold(true)->setColor(new Color(self::COLOR_DARK));

        $h2 = $header->createParagraph();
        $h2->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $h2->createTextRun(strtoupper($wq['lokasi']))
            ->getFont()->setName('Arial')->setSize(13)->setBold(true)->setColor(new Color(self::COLOR_DARK));

        if ($logoPath !== null) {
            $logo = new DrawingFile();
            $logo->setName('Logo Perusahaan')
                ->setPath($logoPath)
                ->setResizeProportional(true)
                ->setOffsetX(872)
                ->setOffsetY(10)
                ->setWidth(54)
                ->setHeight(54);
            $slide->addShape($logo);
        }

        $days = $wq['days'];
        $dayCount = count($days);

        // Grafik Atas: TSS (palet biru HSE: TSS = navy #16325C, Baku Mutu = biru #0862A4)
        $tssNonNull = array_filter($wq['tss'], fn ($v) => $v !== null);
        $maxTssVal = !empty($tssNonNull) ? max($tssNonNull) : 0;
        $tssAxisMax = max(100, (int) (ceil(max($maxTssVal, $wq['bm_tss']) / 50) * 50));

        $tssSeries = [
            $this->createLineSeries('TSS', array_combine($days, $wq['tss']), self::COLOR_NAVY, true, 5),
            $this->createLineSeries(
                'Baku Mutu',
                array_combine($days, array_fill(0, $dayCount, $wq['bm_tss'])),
                self::COLOR_BLUE,
                false,
                4
            ),
        ];

        $this->addLineChart($slide, [
            'title' => 'TSS',
            'x' => 48,
            'y' => 68,
            'w' => 612,
            'h' => 190,
            'series' => $tssSeries,
            'y_min' => 0,
            'y_max' => $tssAxisMax,
            'y_major' => (float) $tssAxisMax,
            'y_format' => '0',
        ]);

        // Grafik Bawah: pH (pH = navy #16325C, BM Atas = biru #0862A4, BM Bawah = biru pucat #CEE0ED)
        $phSeries = [
            $this->createLineSeries('pH', array_combine($days, $wq['ph']), self::COLOR_NAVY, true, 5),
            $this->createLineSeries(
                'BM Atas',
                array_combine($days, array_fill(0, $dayCount, $wq['bm_ph_atas'])),
                self::COLOR_BLUE,
                false,
                4
            ),
            $this->createLineSeries(
                'BM Bawah',
                array_combine($days, array_fill(0, $dayCount, $wq['bm_ph_bawah'])),
                self::COLOR_PALE_BLUE,
                false,
                4
            ),
        ];

        $this->addLineChart($slide, [
            'title' => 'pH',
            'x' => 48,
            'y' => 262,
            'w' => 612,
            'h' => 192,
            'series' => $phSeries,
            'y_min' => 0,
            'y_max' => 12,
            'y_major' => 12.0,
            'y_format' => '0',
        ]);

        // Panel kanan: 2 foto dokumentasi bertumpuk dengan border teal (#0D726D)
        $photos = $wq['photos'] ?? [];
        $this->addPhotoPanel($slide, $photos[0] ?? null, 682, 74, 236, 176, 'Dokumentasi Foto 1');
        $this->addPhotoPanel($slide, $photos[1] ?? null, 682, 258, 236, 176, 'Dokumentasi Foto 2');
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
            ->setLineWidth(1.5)
            ->setColor(new Color(self::COLOR_TEAL_DARK));

        if ($photoPath !== null && is_file($photoPath)) {
            $img = new DrawingFile();
            $img->setName($placeholderLabel)
                ->setPath($photoPath)
                ->setResizeProportional(false)
                ->setOffsetX($x + 2)
                ->setOffsetY($y + 2)
                ->setWidth($w - 4)
                ->setHeight($h - 4);
            $slide->addShape($img);

            return;
        }

        $frame->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $frame->createTextRun($placeholderLabel . "\n(Belum ada dokumentasi)")
            ->getFont()->setName('Arial')->setSize(9)->setColor(new Color(self::COLOR_MUTED));
    }

    /**
     * Gambar dekorasi lingkaran oranye besar + ring titik-titik putih (persis seperti template HSE).
     */
    private function addOrangeCornerDecor(
        Slide $slide,
        int $circleX,
        int $circleY,
        int $circleSize,
        int $dotCenterX,
        int $dotCenterY,
        int $dotRadius
    ): void {
        $circle = $slide->createAutoShape();
        $circle->setType(AutoShape::TYPE_OVAL)
            ->setOffsetX($circleX)
            ->setOffsetY($circleY)
            ->setWidth($circleSize)
            ->setHeight($circleSize);
        $circle->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_ORANGE));
        $circle->getOutline()->getFill()->setFillType(Fill::FILL_NONE);

        // Ring titik putih (28 titik kecil membentuk lingkaran putus-putus yang rapi di semua viewer)
        $dotCount = 28;
        $dotDiameter = 4;
        for ($i = 0; $i < $dotCount; $i++) {
            $angle = (2 * M_PI * $i) / $dotCount;
            $dx = (int) round($dotCenterX + cos($angle) * $dotRadius - ($dotDiameter / 2));
            $dy = (int) round($dotCenterY + sin($angle) * $dotRadius - ($dotDiameter / 2));

            $dot = $slide->createAutoShape();
            $dot->setType(AutoShape::TYPE_OVAL)
                ->setOffsetX($dx)
                ->setOffsetY($dy)
                ->setWidth($dotDiameter)
                ->setHeight($dotDiameter);
            $dot->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::COLOR_WHITE));
            $dot->getOutline()->getFill()->setFillType(Fill::FILL_NONE);
        }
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

    /**
     * Crop gambar cover unggahan pengguna ke rasio 16:9 agar tidak gepeng.
     */
    private function cropCoverImageTo16x9(string $sourcePath): ?string
    {
        if (!function_exists('imagecreatefromstring') || !is_file($sourcePath)) {
            return null;
        }

        $raw = @file_get_contents($sourcePath);
        if ($raw === false) {
            return null;
        }

        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return null;
        }

        $sw = imagesx($src);
        $sh = imagesy($src);
        $targetRatio = 16 / 9;
        $srcRatio = $sw / max(1, $sh);

        if ($srcRatio > $targetRatio) {
            $cropH = $sh;
            $cropW = (int) round($sh * $targetRatio);
            $cropX = (int) round(($sw - $cropW) / 2);
            $cropY = 0;
        } else {
            $cropW = $sw;
            $cropH = (int) round($sw / $targetRatio);
            $cropX = 0;
            $cropY = (int) round(($sh - $cropH) / 2);
        }

        $dst = imagecreatetruecolor(1280, 720);
        imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, 1280, 720, $cropW, $cropH);
        $tmpPath = tempnam(sys_get_temp_dir(), 'hse_bg_') . '.jpg';
        imagejpeg($dst, $tmpPath, 90);
        imagedestroy($src);
        imagedestroy($dst);

        return $tmpPath;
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

    private function resolveCoverBgPath(): ?string
    {
        foreach ([
            public_path('assets/img/hse-cover-bg.jpg'),
            public_path('assets/img/slide-show/foto17.jpeg'),
        ] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function resolveEnvBadgePath(): ?string
    {
        $path = public_path('assets/img/hse-environment-badge.png');

        return is_file($path) ? $path : null;
    }
}
