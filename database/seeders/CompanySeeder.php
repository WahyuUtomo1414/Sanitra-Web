<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Models\MsCompany;

/**
 * Perusahaan grup Sanitra (keputusan pemilik project, 6 Desember 2026):
 * ID 1 Sanitra Group (perusahaan utama, induk semua), lalu satu perusahaan pelaksana per alur kerja.
 * Tipe project menunjuk perusahaan pelaksananya, sehingga quotation, SO, project, dan invoice terbit atas nama
 * perusahaan itu, dan Teknis hanya melihat project perusahaannya sendiri.
 */
class CompanySeeder extends SanitraSeeder
{
    public const GROUP = 'Sanitra Group';

    public const KONSULTAN = 'PT Sanitra Sapta Utama';

    public const KONSTRUKSI = 'PT Almahyra Lingkungan Lestari';

    /** Nama sementara; ganti lewat menu Perusahaan setelah nama resminya ada. */
    public const SUPPORT_SERVICE = 'PT Sanitra Tirta Layanan';

    private const SANITRA_ADDRESS = 'Ruko Multiguna Blok B3A No. 8H, Jl. Bintaro Utama 3A, Pondok Karya, Kec. Pondok Aren, Kota Tangerang Selatan';

    public function run(): void
    {
        $group = MsCompany::withTrashed()->find(1);
        if ($group === null) {
            $group = new MsCompany([
                'code' => $this->codeService->next(AutoCodePrefix::MsCompany),
                'name' => self::GROUP,
                'legal_name' => self::GROUP,
                'email' => 'info@sanitra.co.id',
                'phone' => '02139701224',
                'website' => 'https://sanitra.co.id',
                'address' => self::SANITRA_ADDRESS,
                'postal_code' => '15225',
                'description' => 'Perusahaan utama grup Sanitra. Marketing, PPIC, Finance, dan Admin berada di sini dan melihat data semua perusahaan.',
                'active' => true,
            ]);
            $group->id = 1;
            $group->save();
        } elseif ($group->legal_name !== self::GROUP) {
            throw new \RuntimeException('ID perusahaan 1 harus Sanitra Group. Jalankan seeder ini pada database baru (migrate:fresh).');
        }

        foreach ([
            [self::KONSULTAN, 'Sanitra Sapta Utama', 'info@sanitra.co.id', '02139701224', 'https://sanitra.co.id', self::SANITRA_ADDRESS, '15225',
                'Pelaksana project Konsultan: perizinan lingkungan, kajian, dan desain teknis IPAL.'],
            [self::KONSTRUKSI, 'Almahyra Lingkungan Lestari', 'info@mahyr.id', '08156209666', 'https://www.mahyr.id', null, null,
                'Pelaksana project Konstruksi IPAL/WWTP. Alamat belum diisi.'],
            [self::SUPPORT_SERVICE, 'Sanitra Tirta Layanan', 'info@sanitra.co.id', '02139701224', 'https://sanitra.co.id', self::SANITRA_ADDRESS, '15225',
                'Pelaksana Support Service (pemeliharaan IPAL, operator, dan LKH). Nama sementara.'],
        ] as [$legalName, $name, $email, $phone, $website, $address, $postalCode, $description]) {
            $this->coded(MsCompany::class, AutoCodePrefix::MsCompany, ['legal_name' => $legalName], [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'website' => $website,
                'address' => $address,
                'postal_code' => $postalCode,
                'description' => $description,
                'active' => true,
            ]);
        }
    }

    public static function companyId(string $legalName): int
    {
        return (int) MsCompany::query()->where('legal_name', $legalName)->valueOrFail('id');
    }
}
