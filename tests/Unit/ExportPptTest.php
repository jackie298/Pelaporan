<?php

namespace Tests\Unit;

use App\Http\Controllers\DashboardExportController;
use Illuminate\Foundation\Testing\TestCase;
use PhpOffice\PhpPresentation\IOFactory;
use Tests\CreatesApplication;
use ZipArchive;

class ExportPptTest extends TestCase
{
    use CreatesApplication;

    public function test_builds_valid_monev_pptx_with_reklamasi_perawatan_and_settling_pond_slides(): void
    {
        $days = array_map('strval', range(1, 30));
        $sampleReyNabilaTss = [24, 9, 21, 16, 28, 19, 21, 15, 21, 16, 14, 18, 16, 13, 15, 9, 11, 14, 15, 17, 13, 8, 11, 8, 12, 9, 15, 6, 11, 16];
        $sampleReyNabilaPh = [8.1, 8.2, 7.9, 8.1, 8.0, 8.2, 8.0, 7.9, 7.8, 8.0, 8.1, 8.2, 8.3, 8.2, 8.0, 7.7, 7.8, 8.0, 8.1, 8.2, 7.5, 7.9, 7.9, 7.8, 7.7, 7.3, 8.0, 7.5, 8.0, 7.5];
        $sampleJettyLamaTss = [18, 12, 19, 15, 22, 16, 14, 12, 17, 15, 13, 14, 11, 16, 12, 10, 13, 15, 14, 18, 12, 9, 10, 11, 13, 10, 14, 8, 12, 15];
        $sampleJettyLamaPh = [7.8, 7.9, 7.7, 7.8, 8.0, 7.9, 7.6, 7.8, 7.9, 8.0, 7.8, 7.9, 8.1, 7.9, 7.7, 7.5, 7.6, 7.8, 7.9, 8.0, 7.6, 7.7, 7.8, 7.6, 7.5, 7.4, 7.8, 7.6, 7.9, 7.7];

        $sampleData = [
            'tahun' => 2026,
            'bulan' => 9,
            'nama_bulan' => 'September',
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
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
                'bulan_labels' => ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                'years' => [
                    ['tahun' => 2022, 'values' => [null, 0.078, null, 0.84, null, null, null, null, null, null, null, null], 'total' => 0.918],
                    ['tahun' => 2023, 'values' => [3.551, 1.098, null, null, null, null, 4.48, 1.21, 2.35, null, null, null], 'total' => 12.689],
                    ['tahun' => 2024, 'values' => [2.512, null, null, null, null, null, 2.7, 2.17, 1.8, null, null, null], 'total' => 9.182],
                    ['tahun' => 2025, 'values' => [null, null, 0.52, 0.95, 0.56, 4.6, 2.7, 0.19, 3.13, null, null, null], 'total' => 12.65],
                ],
                'total_sd_bulan' => 34.52,
                'total_all_years' => 46.77,
                'persentase' => 73.8,
            ],
            'water_quality' => [
                [
                    'lokasi' => 'Settling Pond Rey Nabila',
                    'days' => $days,
                    'tss' => $sampleReyNabilaTss,
                    'ph' => $sampleReyNabilaPh,
                    'bm_tss' => 75.0,
                    'bm_ph_atas' => 9.0,
                    'bm_ph_bawah' => 6.0,
                    'photos' => [],
                ],
                [
                    'lokasi' => 'Settling Pond Jetty Lama',
                    'days' => $days,
                    'tss' => $sampleJettyLamaTss,
                    'ph' => $sampleJettyLamaPh,
                    'bm_tss' => 75.0,
                    'bm_ph_atas' => 9.0,
                    'bm_ph_bawah' => 6.0,
                    'photos' => [],
                ],
            ],
        ];

        $controller = new DashboardExportController();
        $ppt = $controller->buildPresentation($sampleData);

        $tmpFile = tempnam(sys_get_temp_dir(), 'monev_test_') . '.pptx';
        $writer = IOFactory::createWriter($ppt, 'PowerPoint2007');
        $writer->save($tmpFile);

        $this->assertFileExists($tmpFile);
        $this->assertGreaterThan(5000, filesize($tmpFile));

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmpFile) === true);

        $slide1Xml = $zip->getFromName('ppt/slides/slide1.xml');
        $slide2Xml = $zip->getFromName('ppt/slides/slide2.xml');
        $slide3Xml = $zip->getFromName('ppt/slides/slide3.xml');
        $slide4Xml = $zip->getFromName('ppt/slides/slide4.xml');
        $slide5Xml = $zip->getFromName('ppt/slides/slide5.xml');

        $chartXmls = [];
        $xlsxEntries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^ppt/charts/chart\d+\.xml$#', $name)) {
                $chartXmls[] = $zip->getFromIndex($i);
            }
            if (preg_match('#^ppt/embeddings/.*\.xlsx$#', $name)) {
                $xlsxEntries[] = $name;
            }
        }

        $zip->close();
        @unlink($tmpFile);

        $this->assertNotFalse($slide1Xml);
        $this->assertNotFalse($slide2Xml);
        $this->assertNotFalse($slide3Xml);
        $this->assertNotFalse($slide4Xml);
        $this->assertNotFalse($slide5Xml);
        $this->assertCount(7, $chartXmls);
        $this->assertCount(7, $xlsxEntries);

        foreach ([$slide1Xml, $slide2Xml, $slide3Xml, $slide4Xml, $slide5Xml] as $slideXml) {
            $this->assertNotFalse(simplexml_load_string($slideXml));
        }

        foreach ($chartXmls as $chartXml) {
            $this->assertNotFalse(simplexml_load_string($chartXml));
            $this->assertStringContainsString('<c:dispBlanksAs val="gap"/>', $chartXml);
        }

        $this->assertStringContainsString('Monitoring dan Evaluasi Divisi Lingkungan', $slide1Xml);
        $this->assertStringContainsString('Periode Bulan September 2026', $slide1Xml);

        $this->assertStringContainsString('Kegiatan Reklamasi Bulan September 2026', $slide2Xml);
        $this->assertStringContainsString('72.97%', $slide2Xml);
        $this->assertStringContainsString('81.15%', $slide2Xml);

        $this->assertStringContainsString('Kegiatan Perawatan Tanaman Bulan September 2026', $slide3Xml);
        $this->assertStringContainsString('PERAWATAN TANAMAN (HA)', $slide3Xml);
        $this->assertStringContainsString('34.52 ha', $slide3Xml);
        $this->assertStringContainsString('73.8%', $slide3Xml);

        $this->assertStringContainsString('PEMANTAUAN KUALITAS LINGKUNGAN BULAN SEPTEMBER 2026', $slide4Xml);
        $this->assertStringContainsString('SETTLING POND REY NABILA', $slide4Xml);

        $this->assertStringContainsString('PEMANTAUAN KUALITAS LINGKUNGAN BULAN SEPTEMBER 2026', $slide5Xml);
        $this->assertStringContainsString('SETTLING POND JETTY LAMA', $slide5Xml);
    }
}
