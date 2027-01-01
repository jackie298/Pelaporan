<?php

namespace Tests\Unit;

use App\Http\Controllers\JadwalKegiatanController;
use App\Services\JadwalKegiatanPptService;
use Illuminate\Foundation\Testing\TestCase;
use PhpOffice\PhpPresentation\IOFactory;
use Tests\CreatesApplication;
use ZipArchive;

class ExportJadwalPptTest extends TestCase
{
    use CreatesApplication;

    public function test_builds_valid_weekly_meeting_pptx_with_realisasi_rencana_and_custom_categories(): void
    {
        $service = new JadwalKegiatanPptService();
        $data = $service->getWeeklyData('2026-10-19');

        // Tambahkan kategori & kegiatan kustom untuk memastikan tiap minggu bisa berubah-ubah
        $data['sections']['erosi_realisasi'][] = [
            'kategori' => 'Program Khusus Mingguan',
            'judul_kegiatan' => 'Pemasangan Pintu V-Notch Darurat',
            'plan_harian' => [1 => 0, 2 => 0, 3 => 1, 4 => 1, 5 => 0, 6 => 0, 7 => 0],
            'actual_harian' => [1 => 0, 2 => 0, 3 => 1, 4 => 1, 5 => 0, 6 => 0, 7 => 0],
            'plan_total' => 2,
            'actual_total' => 2,
            'progres_pekerjaan' => 'Close',
            'keterangan' => 'SP Jetty Lama',
            'unit_atau_pic' => 'Waste Management',
        ];

        $controller = new JadwalKegiatanController();
        $ppt = $controller->buildPresentation($data);

        $tmpFile = tempnam(sys_get_temp_dir(), 'jadwal_test_') . '.pptx';
        $writer = IOFactory::createWriter($ppt, 'PowerPoint2007');
        $writer->save($tmpFile);

        $this->assertFileExists($tmpFile);
        $this->assertGreaterThan(5000, filesize($tmpFile));

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmpFile) === true);

        // Slide 1: Cover
        // Slide 2: Divider Erosi/Water/Waste
        // Slide 3: Realisasi Erosi/Water/Waste
        // Slide 4: Rencana Erosi/Water/Waste
        // Slide 5: Divider Reklamasi & Revegetasi
        // Slide 6: Realisasi Revegetasi
        // Slide 7: Rencana Revegetasi
        // Slide 8: Dokumentasi Kegiatan
        $slides = [];
        for ($s = 1; $s <= 8; $s++) {
            $xml = $zip->getFromName("ppt/slides/slide{$s}.xml");
            $this->assertNotFalse($xml, "slide{$s}.xml missing");
            $this->assertNotFalse(simplexml_load_string($xml), "slide{$s}.xml invalid XML");
            $slides[$s] = $xml;
        }

        $zip->close();
        @unlink($tmpFile);

        $this->assertStringContainsString('ENVIRONMENT', $slides[1]);
        $this->assertStringContainsString('WEEKLY', $slides[1]);
        $this->assertStringContainsString('4th Week Of Oktober 2026', $slides[1]);

        $this->assertStringContainsString('EROSI SEDIMENTASI', $slides[2]);

        $this->assertStringContainsString('REALISASI KEGIATAN', $slides[3]);
        $this->assertStringContainsString('EROSI, SEDIMENTASI', $slides[3]);
        $this->assertStringContainsString('Program Khusus Mingguan', $slides[3]);
        $this->assertStringContainsString('Pemasangan Pintu V-Notch Darurat', $slides[3]);

        $this->assertStringContainsString('RENCANA KEGIATAN', $slides[4]);
        $this->assertStringContainsString('EROSI, SEDIMENTASI', $slides[4]);

        $this->assertStringContainsString('REKLAMASI &', $slides[5]);
        $this->assertStringContainsString('REALISASI KEGIATAN', $slides[6]);
        $this->assertStringContainsString('REVEGETASI', $slides[6]);
        $this->assertStringContainsString('PIC', $slides[6]);

        $this->assertStringContainsString('RENCANA KEGIATAN', $slides[7]);
        $this->assertStringContainsString('REVEGETASI', $slides[7]);

        $this->assertStringContainsString('DOKUMENTASI KEGIATAN', $slides[8]);
    }
}
