/**
 * Nama master data bawaan seeder yang dipakai spec. Sama dengan database/seeders/ProjectSeeder.php dan
 * EmployeeSeeder.php; ubah bersama bila seeder berubah.
 */
export const PROJECT_TYPES = {
  /** Label pilihan = nama tipe + "(alur kerja)". */
  konsultan: 'Konsultan Perizinan Lingkungan (Konsultan)',
  konstruksi: 'Konstruksi IPAL (Konstruksi)',
  supportService: 'Pemeliharaan IPAL (Support Service)',
} as const;

export const EMPLOYEES = {
  /** Teknis PT Sanitra Sapta Utama (Konsultan), akun teknis@. */
  teknisKonsultan: 'Arif Rahman Hakim',
  /** Teknis PT Almahyra Lingkungan Lestari (Konstruksi), akun teknis.konstruksi@. */
  teknisKonstruksi: 'Eko Saputra',
  /** Teknis PT Sanitra Tirta Layanan (Support Service), akun teknis.ss@. */
  teknisSupportService: 'Fajar Nugroho',
  supervisor: 'Hadi Susanto',
  /** Operator utama, akun operator@. */
  operator: 'Andi Setiawan',
} as const;
