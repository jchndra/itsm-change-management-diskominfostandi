<?php

namespace Database\Seeders;

use App\Enums\OpdCategory;
use App\Models\Opd;
use Illuminate\Database\Seeder;

class OpdSeeder extends Seeder
{
    /**
     * Data OPD Kota Bekasi per kategori.
     *
     * @var array<string, array<int, array{0: string, 1: string}>>
     */
    private const OPDS = [
        'sekretariat' => [
            ['SETDA', 'Sekretariat Daerah'],
            ['SETWAN', 'Sekretariat Dewan Perwakilan Rakyat Daerah (DPRD)'],
            ['ITDA', 'Inspektorat Daerah'],
        ],
        'dinas' => [
            ['DISDIK', 'Dinas Pendidikan'],
            ['DINKES', 'Dinas Kesehatan'],
            ['DAMKAR', 'Dinas Pemadam Kebakaran dan Penyelamatan'],
            ['SATPOLPP', 'Satuan Polisi Pamong Praja (Satpol PP)'],
            ['DINSOS', 'Dinas Sosial'],
            ['DISNAKER', 'Dinas Tenaga Kerja'],
            ['DLH', 'Dinas Lingkungan Hidup'],
            ['DUKCAPIL', 'Dinas Kependudukan dan Pencatatan Sipil'],
            ['DISHUB', 'Dinas Perhubungan'],
            ['DISKOMINFOSTANDI', 'Dinas Komunikasi, Informatika, Statistik dan Persandian'],
            ['DISPARBUD', 'Dinas Pariwisata dan Kebudayaan'],
            ['DISDAGPERIN', 'Dinas Perdagangan dan Perindustrian'],
            ['DBMSDA', 'Dinas Bina Marga dan Sumber Daya Air'],
            ['DPMPTSP', 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu (DPMPTSP)'],
            ['DKPPP', 'Dinas Ketahanan Pangan, Pertanian dan Perikanan'],
            ['DISARPUS', 'Dinas Kearsipan dan Perpustakaan Daerah'],
            ['DISTARU', 'Dinas Tata Ruang'],
            ['DISPERKIMTAN', 'Dinas Perumahan, Kawasan Permukiman dan Pertanahan'],
            ['DISKOPUKM', 'Dinas Koperasi, Usaha Kecil dan Menengah'],
            ['DPPPA', 'Dinas Pemberdayaan Perempuan dan Perlindungan Anak'],
            ['DPPKB', 'Dinas Pengendalian Penduduk dan Keluarga Berencana'],
            ['DISPORA', 'Dinas Kepemudaan dan Olahraga'],
        ],
        'badan' => [
            ['BAPPERIDA', 'Badan Perencanaan Pembangunan, Riset dan Inovasi Daerah (Bapperida)'],
            ['BPKAD', 'Badan Pengelolaan Keuangan dan Aset Daerah (BPKAD)'],
            ['BAPENDA', 'Badan Pendapatan Daerah (Bapenda)'],
            ['KESBANGPOL', 'Badan Kesatuan Bangsa dan Politik (Kesbangpol)'],
            ['BKPSDM', 'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia (BKPSDM)'],
            ['BPBD', 'Badan Penanggulangan Bencana Daerah (BPBD)'],
        ],
        'rsud' => [
            ['RSUD', 'Rumah Sakit Umum Daerah (RSUD)'],
        ],
        'kecamatan' => [
            ['KECBKSTIMUR', 'Kecamatan Bekasi Timur'],
            ['KECBKSUTARA', 'Kecamatan Bekasi Utara'],
            ['KECBKSBARAT', 'Kecamatan Bekasi Barat'],
            ['KECBKSSELATAN', 'Kecamatan Bekasi Selatan'],
            ['KECMEDANSATRIA', 'Kecamatan Medansatria'],
            ['KECRAWALUMBU', 'Kecamatan Rawalumbu'],
            ['KECJATIASIH', 'Kecamatan Jatiasih'],
            ['KECPONDOKGEDE', 'Kecamatan Pondokgede'],
            ['KECPONDOKMELATI', 'Kecamatan Pondokmelati'],
            ['KECJATISAMPURNA', 'Kecamatan Jatisampurna'],
            ['KECBANTARGEBANG', 'Kecamatan Bantargebang'],
            ['KECMUSTIKAJAYA', 'Kecamatan Mustikajaya'],
        ],
    ];

    public function run(): void
    {
        foreach (self::OPDS as $categoryValue => $rows) {
            $category = OpdCategory::from($categoryValue);

            foreach ($rows as [$code, $name]) {
                $existingOpds = Opd::query()
                    ->where('code', $code)
                    ->orWhere('name', $name)
                    ->get();

                if ($existingOpds->isNotEmpty()) {
                    foreach ($existingOpds as $existingOpd) {
                        if ($existingOpd->getRawOriginal('category') === null) {
                            $existingOpd->forceFill(['category' => $category->value])->save();
                        }
                    }

                    continue;
                }

                Opd::query()->create([
                    'code' => $code,
                    'name' => $name,
                    'category' => $category,
                    'is_active' => true,
                ]);
            }
        }
    }
}
