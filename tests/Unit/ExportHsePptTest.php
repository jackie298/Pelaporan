<?php

namespace Tests\Unit;

use App\Http\Controllers\HseCommitteeExportController;
use Illuminate\Foundation\Testing\TestCase;
use PhpOffice\PhpPresentation\IOFactory;
use Tests\CreatesApplication;
use ZipArchive;

class ExportHsePptTest extends TestCase
{
    use CreatesApplication;

    public function test_builds_valid_5_slide_hse_committee_meeting_pptx(): void
    {
        $days = array_map('strval', range(1, 30));
        $sampleTss = [24, 9, 21, 16, 23, 19, 21, 15, 21, 16, 14, 18, 16, 13, 15, 9, 11, 14, 15, 17, 13, 8, 11, 8, 12, 9, 15, 6, 11, 16];
        $samplePh = [8.1, 8.2, 7.9, 8.1, 8.2, 8.0, 7.9, 7.8, 8.0, 8.1, 8.2, 8.3, 8.2, 8.0, 7.7, 7.8, 8.0, 8.1, 8.2, 7.5, 7.9, 7.9, 7.8, 7.7, 7.3, 8.0, 7.5, 8.0, 7.5, 7.8];

        $sampleData = [
            'tahun' => 2026,
            'bulan' => 9,
            'nama_bulan' => 'September',
            'cover_title' => 'Kinerja Environment',
            'cover_badge_text' => 'Environment',
            'reklamasi' => [
                'target' => [1.37, 0.80, 1.47, 1.00, 1.97, 1.67, 1.67, 1.67, 1.67, 1.64, 1.82, 1.82],
                'realisasi' => [1.52, 0.80, 1.58, 1.01, 1.11, 1.53, 2.28, 2.21, 1.51, null, null, null],
                'total_target' => 18.57,
                'total_realisasi' => 13.55,
                'persentase' => 72.97,
            ],
            'penanaman' => [
                'target' => [500, 1771, 1067, 1507, 1507, 1837, 1837, 2057, 2057, 2013, 2343, 2013],
                'realisasi' => [500, 2182, 1174, 3855, 1544, 1320, 4470, 1200, 400, null, null, null],
                'total_target' => 20509,
                'total_realisasi' => 16645,
                'persentase' => 81.15,
            ],
            'perawatan_tanaman' => [
                'bulan_labels' => [
                    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
                ],
                'years' => [
                    ['tahun' => 2022, 'values' => [null, 0.078, null, 0.84, null, null, null, null, null, null, null, null], 'total' => 0.918],
                    ['tahun' => 2023, 'values' => [3.551, 1.098, null, null, null, null, 4.48, 1.21, null, null, null, null], 'total' => 10.339],
                    ['tahun' => 2024, 'values' => [2.512, null, null, null, null, null, 2.7, 2.17, null, null, null, null], 'total' => 7.382],
                    ['tahun' => 2025, 'values' => [null, null, 0.52, 0.95, 0.56, 4.6, 2.7, 0.19, null, null, null, null], 'total' => 9.52],
                ],
                'total_sd_bulan' => 28.16,
                'total_all_years' => 42.31,
                'persentase' => 66.55,
            ],
            'water_quality' => [
                [
                    'lokasi' => 'Settling Pond Rey Nabila',
                    'days' => $days,
                    'tss' => $sampleTss,
                    'ph' => $samplePh,
                    'bm_tss' => 75.0,
                    'bm_ph_atas' => 9.0,
                    'bm_ph_bawah' => 6.0,
                    'photos' => [],
                ],
                [
                    'lokasi' => 'Settling Pond Jetty Lama',
                    'days' => $days,
                    'tss' => $sampleTss,
                    'ph' => $samplePh,
                    'bm_tss' => 75.0,
                    'bm_ph_atas' => 9.0,
                    'bm_ph_bawah' => 6.0,
                    'photos' => [],
                ],
            ],
        ];

        $controller = new HseCommitteeExportController();
        $ppt = $controller->buildPresentation($sampleData);

        $tmpFile = tempnam(sys_get_temp_dir(), 'hse_test_') . '.pptx';
        $writer = IOFactory::createWriter($ppt, 'PowerPoint2007');
        $writer->save($tmpFile);

        $this->assertFileExists($tmpFile);
        $this->assertGreaterThan(10000, filesize($tmpFile));

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmpFile) === true);

        $slides = [];
        for ($s = 1; $s <= 5; $s++) {
            $xml = $zip->getFromName("ppt/slides/slide{$s}.xml");
            $this->assertNotFalse($xml, "slide{$s}.xml missing");
            $this->assertNotFalse(simplexml_load_string($xml), "slide{$s}.xml invalid XML");
            $slides[$s] = $xml;
        }

        $chartXmls = [];
        $xlsxEntries = [];
        $mediaCount = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^ppt/charts/chart\d+\.xml$#', $name)) {
                $chartXmls[] = $zip->getFromIndex($i);
            }
            if (preg_match('#^ppt/embeddings/.*\.xlsx$#', $name)) {
                $xlsxEntries[] = $name;
            }
            if (str_starts_with($name, 'ppt/media/')) {
                $mediaCount++;
            }
        }

        $zip->close();
        @unlink($tmpFile);

        $this->assertCount(7, $chartXmls);
        $this->assertCount(7, $xlsxEntries);
        $this->assertGreaterThanOrEqual(2, $mediaCount);

        foreach ($chartXmls as $chartXml) {
            $this->assertNotFalse(simplexml_load_string($chartXml));
            $this->assertStringContainsString('<c:dispBlanksAs val="gap"/>', $chartXml);
        }

        // Slide 1 Cover
        $this->assertStringContainsString('Kinerja Environment', $slides[1]);
        $this->assertStringContainsString('16325C', $slides[1]);
        $this->assertStringContainsString('alpha val="80000"', $slides[1]);

        // Slide 2 Reklamasi & Penanaman
        $this->assertStringContainsString('Kegiatan Reklamasi Bulan September 2026', $slides[2]);
        $this->assertStringContainsString('72.97%', $slides[2]);
        $this->assertStringContainsString('81.15%', $slides[2]);
        $this->assertStringContainsString('A8CCCA', $slides[2]);
        $this->assertStringContainsString('CEE0ED', $slides[2]);

        // Slide 3 Perawatan Tanaman
        $this->assertStringContainsString('Kegiatan Perawatan Tanaman Bulan September 2026', $slides[3]);
        $this->assertStringContainsString('PERAWATAN TANAMAN (HA)', $slides[3]);
        $this->assertStringContainsString('28.16 ha', $slides[3]);
        $this->assertStringContainsString('66.55%', $slides[3]);
        $this->assertStringContainsString('CEE0ED', $slides[3]);

        // Slide 4 Water Management - Settling Pond Rey Nabila
        $this->assertStringContainsString('PEMANTAUAN KUALITAS LINGKUNGAN BULAN SEPTEMBER 2026', $slides[4]);
        $this->assertStringContainsString('SETTLING POND REY NABILA', $slides[4]);

        // Slide 5 Water Management - Settling Pond Jetty Lama
        $this->assertStringContainsString('PEMANTAUAN KUALITAS LINGKUNGAN BULAN SEPTEMBER 2026', $slides[5]);
        $this->assertStringContainsString('SETTLING POND JETTY LAMA', $slides[5]);
    }
}
