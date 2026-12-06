<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Models\MsClient;

/**
 * Klien dari portofolio Sanitra dengan alamat dan kontak umum yang dipublikasikan (dicari 6 Desember 2026: laporan
 * tahunan, situs resmi, dan direktori). Email atau telepon yang tidak ditemukan dikosongkan dan dicatat di deskripsi;
 * lengkapi lewat menu Klien. Email notifikasi aplikasi hanya dikirim ke karyawan, tidak ke klien.
 */
class ClientSeeder extends SanitraSeeder
{
    private const CLIENTS = [
        ['PT MRT Jakarta', 'customer.care@jakartamrt.co.id', '0213906454',
            'Wisma Nusantara Lt. 21, Jl. M.H. Thamrin No. 59, Menteng, Jakarta Pusat 10350', null],
        ['PT Pertamina Lubricants', '', '02131907190',
            'Grha Pertamina, Pertamax Tower Lt. 15-17, Jl. Medan Merdeka Timur No. 11-13, Gambir, Jakarta Pusat 10110', 'email resmi'],
        ['PT Bintang Toedjoe', '', '0214757777',
            'Jl. Jend. A. Yani No. 2, Pulomas, Pulo Gadung, Jakarta Timur 13210', 'email resmi'],
        ['PT Toyota-Astra Motor', 'customer-care@toyota.astra.co.id', '0216515551',
            'Jl. Yos Sudarso, Sunter II, Jakarta Utara 14330', null],
        ['RSUD Tugu Koja', 'pengaduanrsudtugukoja@gmail.com', '',
            'Jl. Walang Permai No. 39, Tugu Utara, Koja, Jakarta Utara', 'telepon resmi'],
        ['RSUD Cilincing', '', '0214412889',
            'Jl. Madya Kebantenan No. 4, Semper Timur, Cilincing, Jakarta Utara 14130', 'email resmi'],
        ['PT Panca Permata Pejaten', '', '',
            'Jl. Warung Jati Barat No. 39, Jakarta Selatan 12540', 'email dan telepon resmi'],
    ];

    public function run(): void
    {
        foreach (self::CLIENTS as [$name, $email, $phone, $address, $missing]) {
            $this->coded(MsClient::class, AutoCodePrefix::MsClient, ['name' => $name], [
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'description' => 'Klien dari portofolio Sanitra. Kontak umum dari sumber publik'
                    .($missing !== null ? "; {$missing} belum ditemukan, lengkapi sebelum transaksi." : '.'),
                'active' => true,
            ]);
        }
    }
}
