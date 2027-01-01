<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RencanaReklamasi;

class RencanaReklamasiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'tahun' => 2024,
                'januari' => 10, 'februari' => 15,
                'maret' => 20, 'april' => 15,
                'mei' => 25, 'juni' => 20,
                'juli' => 30, 'agustus' => 25,
                'september' => 20, 'oktober' => 15,
                'november' => 10, 'desember' => 15,
                'lokasi' => 'Blok A - Area Utara',
            ],
            [
                'tahun' => 2025,
                'januari' => 15, 'februari' => 20,
                'maret' => 25, 'april' => 20,
                'mei' => 30, 'juni' => 25,
                'juli' => 35, 'agustus' => 30,
                'september' => 25, 'oktober' => 20,
                'november' => 15, 'desember' => 20,
                'lokasi' => 'Blok B - Area Selatan',
            ],
            [
                'tahun' => 2026,
                'januari' => 20, 'februari' => 25,
                'maret' => 30, 'april' => 25,
                'mei' => 35, 'juni' => 30,
                'juli' => 40, 'agustus' => 35,
                'september' => 30, 'oktober' => 25,
                'november' => 20, 'desember' => 25,
                'lokasi' => 'Blok C - Area Timur',
            ],
            [
                'tahun' => 2027,
                'januari' => 25, 'februari' => 30,
                'maret' => 35, 'april' => 30,
                'mei' => 40, 'juni' => 35,
                'juli' => 45, 'agustus' => 40,
                'september' => 35, 'oktober' => 30,
                'november' => 25, 'desember' => 30,
                'lokasi' => 'Blok D - Area Barat',
            ],
            [
                'tahun' => 2028,
                'januari' => 30, 'februari' => 35,
                'maret' => 40, 'april' => 35,
                'mei' => 45, 'juni' => 40,
                'juli' => 50, 'agustus' => 45,
                'september' => 40, 'oktober' => 35,
                'november' => 30, 'desember' => 35,
                'lokasi' => 'Blok E - Area Utara',
            ],
            [
                'tahun' => 2029,
                'januari' => 35, 'februari' => 40,
                'maret' => 45, 'april' => 40,
                'mei' => 50, 'juni' => 45,
                'juli' => 55, 'agustus' => 50,
                'september' => 45, 'oktober' => 40,
                'november' => 35, 'desember' => 40,
                'lokasi' => 'Blok F - Area Selatan',
            ],
        ];

        foreach ($data as $item) {
            RencanaReklamasi::updateOrCreate(
                ['tahun' => $item['tahun']],
                $item
            );
        }
    }
}