<x-emails.layout :company="$company" :logoData="$logoData ?? null" docLabel="Pengingat Jatuh Tempo Invoice" docDescription="Ringkasan harian invoice yang belum lunas.">

  <p style="color:#374151;margin:0 0 4px;font-size:14px;line-height:1.6;">
    Invoice berikut belum lunas dan sudah lewat atau akan jatuh tempo dalam {{ \App\Services\Invoice\SendInvoiceDueRemindersService::DAYS_BEFORE_DUE }} hari. Harap tindak lanjuti penagihan ke klien.
  </p>

  <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:20px 0;font-size:13px;">
    <tr>
      @foreach (['Nomor Invoice', 'Klien', 'Sisa Tagihan', 'Jatuh Tempo'] as $heading)
        <td style="padding:9px 12px;background:#f0f4ff;border:1px solid #bfdbfe;color:#6b7280;font-weight:600;">{{ $heading }}</td>
      @endforeach
    </tr>
    @foreach ($rows as $row)
      <tr>
        <td style="padding:9px 12px;border:1px solid #bfdbfe;font-weight:700;"><a href="{{ $row['url'] }}" style="color:#1d4ed8;">{{ $row['code'] }}</a></td>
        <td style="padding:9px 12px;border:1px solid #bfdbfe;color:#111827;">{{ $row['client'] ?? '—' }}</td>
        <td style="padding:9px 12px;border:1px solid #bfdbfe;color:#111827;white-space:nowrap;">{{ $row['remaining'] }}</td>
        <td style="padding:9px 12px;border:1px solid #bfdbfe;white-space:nowrap;color:{{ $row['overdue'] ? '#b91c1c' : '#111827' }};">
          {{ $row['dueDate'] }}<br><span style="font-size:12px;font-weight:600;">{{ $row['dueLabel'] }}</span>
        </td>
      </tr>
    @endforeach
  </table>

  <x-emails.partials.cta-button :url="$actionUrl" label="Buka Daftar Invoice"/>

</x-emails.layout>
