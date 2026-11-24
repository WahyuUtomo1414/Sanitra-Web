<x-emails.layout :company="$company" :logoData="$logoData ?? null" docLabel="Pengingat Perpanjangan Kontrak" docDescription="Kontrak Support Service akan berakhir.">

  <p style="color:#374151;margin:0 0 4px;font-size:14px;line-height:1.6;">
    Kontrak layanan berikut akan berakhir dalam tiga bulan. Harap hubungi pelanggan untuk perpanjangan melalui quotation dan sales order baru.
  </p>

  <x-emails.partials.transaction-table :rows="[
    ['Nomor Kontrak',   $contract->code],
    ['Klien',           $contract->project?->client?->name],
    ['Lokasi',          $contract->location],
    ['Jenis Layanan',   $contract->service_type?->label()],
    ['Masa Pelaksanaan', $contract->start_date?->translatedFormat('d M Y') . ' – ' . $contract->end_date?->translatedFormat('d M Y')],
  ]"/>

  <x-emails.partials.cta-button :url="$actionUrl" label="Lihat Kontrak"/>

</x-emails.layout>
