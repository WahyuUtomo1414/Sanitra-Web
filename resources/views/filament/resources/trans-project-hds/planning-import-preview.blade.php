{{-- Pratinjau import Excel planning (06 §6.3). Baris error ditandai; Simpan hanya muncul bila tidak ada error. --}}
@php
    $rows = $import['rows'] ?? [];
    $errors = $import['errors'] ?? [];
    $date = fn (?string $value): string => $value === null ? '—' : \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y');
@endphp
<div class="space-y-3 text-sm">
    @if ($errors !== [])
        <div class="rounded-lg border border-danger-300 bg-danger-50 p-3 text-danger-700 dark:bg-danger-950 dark:text-danger-300">
            <p class="font-semibold">{{ count($errors) }} masalah. Perbaiki file lalu import ulang; belum ada yang disimpan.</p>
            <ul class="mt-1 list-disc ps-5">
                @foreach (array_slice($errors, 0, 12) as $error)
                    <li>{{ $error }}</li>
                @endforeach
                @if (count($errors) > 12)
                    <li>… dan {{ count($errors) - 12 }} lainnya.</li>
                @endif
            </ul>
        </div>
    @else
        <p class="text-success-700 dark:text-success-400">File valid: {{ collect($rows)->where('isSub', false)->count() }} tahap, {{ collect($rows)->where('isSub', true)->count() }} sub-pekerjaan, total bobot {{ $import['totalWeight'] ?? 0 }}%. Simpan untuk mengganti seluruh isi planning Draft.</p>
    @endif

    @if ($rows !== [])
        <div class="max-h-96 overflow-auto rounded-lg border border-gray-200 dark:border-white/10">
            <table class="w-full text-xs">
                <thead class="sticky top-0 bg-gray-50 dark:bg-gray-900">
                    <tr class="text-start">
                        <th class="p-2 text-start">Baris</th><th class="p-2 text-start">No</th><th class="p-2 text-start">Nama</th>
                        <th class="p-2 text-end">Bobot</th><th class="p-2 text-start">Mulai</th><th class="p-2 text-start">Selesai</th><th class="p-2 text-start">Poin Pekerjaan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr @class(['border-t border-gray-100 dark:border-white/5', 'bg-danger-50 dark:bg-danger-950' => $row['errors'] !== []])>
                            <td class="p-2 text-gray-500">{{ $row['line'] }}</td>
                            <td class="p-2">{{ $row['number'] }}</td>
                            <td @class(['p-2', 'ps-6' => $row['isSub'], 'font-semibold' => ! $row['isSub']])>
                                {{ $row['name'] }}
                                @if ($row['errors'] !== [])
                                    <div class="text-danger-600">{{ implode(' ', $row['errors']) }}</div>
                                @endif
                            </td>
                            <td class="p-2 text-end">{{ $row['isSub'] ? 'otomatis' : ($row['weight'] !== null ? $row['weight'].'%' : '—') }}</td>
                            <td class="p-2">{{ $date($row['start']) }}</td>
                            <td class="p-2">{{ $date($row['end']) }}</td>
                            <td class="p-2">{{ count($row['points']) ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
