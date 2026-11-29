"""Mockup statis paket tahap bertingkat Konstruksi. Jalankan: python3 build.py (menulis *.html), lalu render.sh (PNG)."""
from pathlib import Path

HERE = Path(__file__).parent

CSS = """
*{box-sizing:border-box}body{margin:0;background:#f4f5f7;font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;color:#1f2937;font-size:14px}
.page{padding:28px 32px;width:1424px;min-height:100vh}
.crumb{color:#6b7280;font-size:13px;margin-bottom:4px}.h1{font-size:24px;font-weight:700;margin:0 0 18px}
.head{display:flex;justify-content:space-between;align-items:flex-start}
.btn{display:inline-flex;align-items:center;gap:6px;border:1px solid #d1d5db;background:#fff;border-radius:8px;padding:7px 12px;font-size:13px;font-weight:500}
.btn.p{background:#15803d;border-color:#15803d;color:#fff}.btn.s{padding:4px 9px;font-size:12px}
.card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;margin-bottom:16px}
.ch{padding:14px 18px;border-bottom:1px solid #eef0f3;display:flex;justify-content:space-between;align-items:center}
.ct{font-weight:600;font-size:15px}.cd{color:#6b7280;font-size:12.5px;margin-top:2px}
table{width:100%;border-collapse:collapse}th{text-align:left;font-size:12px;color:#4b5563;background:#f9fafb;padding:9px 12px;border-bottom:1px solid #eef0f3}
td{padding:9px 12px;border-bottom:1px solid #f1f3f5;vertical-align:middle;font-size:13px}
tr.parent td{background:#fff}tr.child td{background:#fcfcfd}
.no{color:#6b7280;width:46px}.sub{padding-left:30px;color:#374151}.sub:before{content:"└ ";color:#c0c4cc}
.auto{color:#9ca3af;font-style:italic}.muted{color:#6b7280;font-size:12px}
.badge{display:inline-block;font-size:11.5px;padding:2px 8px;border-radius:6px;font-weight:500}
.b-gray{background:#f3f4f6;color:#4b5563}.b-green{background:#dcfce7;color:#166534}.b-amber{background:#fef3c7;color:#92400e}.b-red{background:#fee2e2;color:#991b1b}.b-blue{background:#dbeafe;color:#1e40af}
.chev{display:inline-block;width:16px;color:#6b7280}
.act{color:#15803d;font-size:12.5px;margin-left:10px;font-weight:500}.act.r{color:#b91c1c}.act.g{color:#4b5563}
.sum td{background:#f9fafb;font-weight:600;border-top:1px solid #e5e7eb}
.note{background:#fff7ed;border:1px solid #fdba74;color:#9a3412;border-radius:8px;padding:7px 12px;font-size:12.5px;line-height:1.45;margin-top:8px}
.tag{display:inline-block;background:#f97316;color:#fff;border-radius:50%;width:20px;height:20px;text-align:center;line-height:20px;font-size:11px;font-weight:700;margin-right:4px}
.cb{display:inline-block;width:18px;height:18px;border:1.5px solid #9ca3af;border-radius:4px;vertical-align:middle;background:#fff}
.cb.on{background:#15803d;border-color:#15803d;position:relative}.cb.on:after{content:"";position:absolute;left:5px;top:1px;width:5px;height:10px;border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg)}
.cb.part{background:#15803d;border-color:#15803d;position:relative}.cb.part:after{content:"";position:absolute;left:3px;top:7px;width:9px;height:2px;background:#fff}
.cb.lock{background:#f3f4f6;border-color:#d1d5db}
.prog{height:6px;background:#e5e7eb;border-radius:3px;width:70px;display:inline-block;vertical-align:middle;margin-right:6px}.prog i{display:block;height:6px;border-radius:3px;background:#15803d}
.overlay{position:absolute;inset:0;background:rgba(17,24,39,.45);display:flex;align-items:center;justify-content:center}
.modal{background:#fff;border-radius:14px;width:560px;padding:22px 24px;box-shadow:0 10px 30px rgba(0,0,0,.2)}
.field{margin-bottom:14px}.lab{font-size:13px;font-weight:500;margin-bottom:6px}.inp{border:1px solid #d1d5db;border-radius:8px;padding:8px 10px;font-size:13px;background:#fff}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.kpi{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px}.k{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px}.k .v{font-size:24px;font-weight:700;margin-top:4px}
.steps{display:flex;gap:10px;align-items:center;margin-top:14px;font-size:13px}.steps span.l{color:#d1d5db}
.g-wrap{padding:6px 18px 14px}.g-row{display:grid;grid-template-columns:46px 230px 60px 1fr;align-items:center;height:34px;border-bottom:1px solid #f1f3f5}
.g-row.hd{height:42px;color:#6b7280;font-size:12px;border-bottom:1px solid #e5e7eb}
.g-track{position:relative;height:100%;display:grid;grid-template-columns:repeat(17,1fr)}.g-track>span{border-left:1px solid #f1f3f5}
.bar{position:absolute;border-radius:4px}
"""


def page(title: str, body: str, height_note: str = "") -> str:
    return f"<!doctype html><html lang='id'><head><meta charset='utf-8'><title>{title}</title><style>{CSS}</style></head><body><div class='page' style='position:relative'>{body}</div></body></html>"


def note(n: int, text: str, top: int, left: int) -> str:
    return f"<div class='note'><span class='tag'>{n}</span>{text}</div>"


TREE = [
    ("1", "Mobilisasi", 5, 2, None, ["Personel", "Peralatan"]),
    ("2", "Persiapan", 5, 2, None, ["Pembuatan bedeng", "Pembuatan penutup proyek"]),
    ("3", "Galian Tanah", 10, 0, None, []),
    ("4", "Bekisting & Pembesian", 15, 0, None, []),
    ("7", "Finishing", 15, 4, None, ["Plester", "Aci", "Cat / water proofing", "Pemasangan manhole"]),
]


def fmt(x: float) -> str:
    s = f"{x:.2f}".rstrip("0").rstrip(".")
    return s.replace(".", ",") + "%"


# 02 — master
rows = ""
for no, name, w, n, _, kids in TREE:
    chev = "<span class='chev'>▾</span>" if kids else "<span class='chev'></span>"
    detail = f"<span class='badge b-gray'>{len(kids)} sub-pekerjaan</span>" if kids else "<span class='muted'>—</span>"
    add = "<span class='act'>+ Sub-pekerjaan</span>" if True else ""
    rows += f"<tr class='parent'><td class='no'>{no}</td><td>{chev}<b>{name}</b><div class='muted' style='margin-left:16px'>Contoh alur kerja; sesuaikan dengan SOP proyek.</div></td><td>{w}%</td><td>{detail}</td><td><span class='badge b-green'>Aktif</span></td><td style='white-space:nowrap'>{add}<span class='act g'>Lihat</span><span class='act'>Ubah</span><span class='act r'>Hapus</span></td></tr>"
    for i, k in enumerate(kids, 1):
        rows += f"<tr class='child'><td class='no'>{no}.{i}</td><td class='sub'>{k}</td><td class='auto'>{fmt(w / len(kids))}</td><td><span class='muted'>—</span></td><td><span class='badge b-green'>Aktif</span></td><td style='white-space:nowrap'><span class='act g'>Lihat</span><span class='act'>Ubah</span><span class='act r'>Hapus</span></td></tr>"
rows += "<tr class='child'><td class='no'>…</td><td class='muted' colspan='5'>5 Coring · 6 Instalasi MEP · 8 Test &amp; Commissioning · 9 BAST I · 10 Masa Pemeliharaan · 11 BAST II</td></tr>"
master = f"""
<div class='crumb'>Tipe Project › Lihat</div><div class='head'><div class='h1'>Konstruksi <span class='badge b-blue' style='font-size:12px;vertical-align:middle'>Alur kerja: Konstruksi</span></div><div><span class='btn'>Ubah</span></div></div>
<div class='card'><div class='ch'><div><div class='ct'>Tahap Pekerjaan</div><div class='cd'>Bobot diisi di tahap. Bobot sub-pekerjaan dihitung otomatis: bobot tahap ÷ jumlah sub-pekerjaan.</div></div><div style='display:flex;gap:8px'><span class='btn'>⇅ Urutkan</span><span class='btn p'>+ Tambah Tahap</span></div></div>
<table><tr><th>No</th><th>Nama</th><th>Bobot</th><th>Detail</th><th>Aktif</th><th></th></tr>{rows}
<tr class='sum'><td></td><td>Rangkuman · 11 tahap, 8 sub-pekerjaan</td><td>100%</td><td></td><td>19 dari 19</td><td></td></tr></table></div>
{note(1, "Baris tahap bisa dilipat (▾). Seret tahap = sub-pekerjaannya ikut pindah.", 190, 1050)}
{note(2, "Bobot sub-pekerjaan abu-abu miring = otomatis, tidak bisa diisi.", 330, 1050)}
{note(3, "Konsultan tetap tabel datar seperti sekarang; tampilan ini hanya untuk tipe Konstruksi.", 470, 1050)}
"""

# 03 — planning
prow = ""
dates = {"Personel": ("2 Okt", "4 Okt", 3), "Peralatan": ("5 Okt", "8 Okt", 4), "Pembuatan bedeng": ("9 Okt", "13 Okt", 5), "Pembuatan penutup proyek": ("14 Okt", "17 Okt", 4),
         "Plester": ("4 Jan", "7 Jan", 4), "Aci": ("8 Jan", "10 Jan", 3), "Cat / water proofing": ("11 Jan", "14 Jan", 4), "Pemasangan manhole": ("15 Jan", "17 Jan", 3)}
pdates = {"Mobilisasi": ("2 Okt", "8 Okt", 7), "Persiapan": ("9 Okt", "17 Okt", 9), "Galian Tanah": ("18 Okt", "5 Nov", 19), "Bekisting & Pembesian": ("6 Nov", "6 Des", 31), "Finishing": ("4 Jan", "17 Jan", 14)}
for no, name, w, n, _, kids in TREE:
    s, e, d = pdates[name]
    dcls = "auto" if kids else ""
    prow += f"<tr class='parent'><td class='no'>{no}</td><td>{'<span class=chev>▾</span>' if kids else '<span class=chev></span>'}<b>{name}</b></td><td>{w}%</td><td class='{dcls}'>{s}</td><td class='{dcls}'>{e}</td><td>{d} hari</td><td>{f'<span class=\"badge b-gray\">{len(kids)} sub</span>' if kids else '<span class=muted>—</span>'}</td><td style='white-space:nowrap'>{'<span class=act>+ Sub</span>' if True else ''}<span class='act'>Ubah</span><span class='act r'>Hapus</span></td></tr>"
    for i, k in enumerate(kids, 1):
        s2, e2, d2 = dates[k]
        prow += f"<tr class='child'><td class='no'>{no}.{i}</td><td class='sub'>{k}</td><td class='auto'>{fmt(w / len(kids))}</td><td>{s2}</td><td>{e2}</td><td>{d2} hari</td><td><span class='muted'>—</span></td><td style='white-space:nowrap'><span class='act'>Ubah</span><span class='act r'>Hapus</span></td></tr>"
planning = f"""
<div class='crumb'>Project › PRO/26/11/0004 › Planning</div><div class='head'><div class='h1'>Planning — PRO/26/11/0004 Project Lippo Grup</div><div style='display:flex;gap:8px'><span class='btn'>Kembali ke Project</span><span class='btn'>Ubah Catatan</span><span class='btn p'>Finalisasi</span></div></div>
<div class='card'><div class='ch'><div><div class='ct'>Tahap planning</div><div class='cd'>Tanggal diisi di sub-pekerjaan; tanggal tahap mengikuti sub-pekerjaannya.</div></div><div style='display:flex;gap:8px'><span class='btn'>Isi Tanggal Kosong</span><span class='btn p'>+ Tambah Tahap</span></div></div>
<table><tr><th>No</th><th>Nama Tahap</th><th>Bobot</th><th>Mulai</th><th>Selesai</th><th>Durasi</th><th>Detail</th><th></th></tr>{prow}
<tr class='sum'><td></td><td>Rangkuman · 11 tahap, 8 sub-pekerjaan</td><td>100%</td><td colspan='3'>Rentang 119 hari (2 Okt 2026 – 28 Jan 2027)</td><td></td><td></td></tr></table></div>
{note(1, "Tanggal tahap yang punya sub-pekerjaan abu-abu = otomatis (paling awal s.d. paling akhir anaknya).", 200, 1060)}
{note(2, "Tahap tanpa sub-pekerjaan (Galian Tanah) diisi langsung seperti sekarang.", 420, 1060)}
"""

planning_modal = f"""
<div style='height:640px'></div>
<div class='overlay'><div class='modal'>
<div style='display:flex;justify-content:space-between;margin-bottom:16px'><div style='font-weight:600;font-size:16px'>Tambah Sub-pekerjaan · 1 Mobilisasi</div><span class='muted'>✕</span></div>
<div class='field'><div class='lab'>Nama Sub-pekerjaan *</div><div class='inp'>Peralatan</div></div>
<div class='grid2'><div class='field'><div class='lab'>Mulai</div><div class='inp'>5 Okt 2026</div><div class='muted' style='margin-top:4px'>Bawaan: sehari setelah sub-pekerjaan sebelumnya selesai</div></div>
<div class='field'><div class='lab'>Selesai</div><div class='inp'>8 Okt 2026</div><div style='display:flex;gap:6px;margin-top:6px'><span class='btn s'>3 hari</span><span class='btn s'>7 hari</span><span class='btn s'>14 hari</span><span class='btn s'>1 bulan</span></div></div></div>
<div class='field' style='background:#f9fafb;border-radius:8px;padding:10px 12px'><div class='lab' style='margin:0'>Bobot</div><div class='muted'>Otomatis 2,5% (5% Mobilisasi ÷ 2 sub-pekerjaan)</div></div>
<div class='field'><div class='lab'>Poin pekerjaan (opsional)</div><div class='inp' style='color:#9ca3af'>+ Tambah Poin</div></div>
<div style='display:flex;gap:8px'><span class='btn p'>Simpan</span><span class='btn'>Batal</span></div>
</div></div>
"""

# 04 — pelaksanaan
erow = ""
exec_rows = [
    ("1", "Mobilisasi", "5%", "part2", "2 dari 2 selesai", "b-green", "Selesai", "8 Okt"),
    ("1.1", "Personel", "2,5%", "on", "", "b-green", "Selesai", "4 Okt"),
    ("1.2", "Peralatan", "2,5%", "on", "", "b-green", "Selesai", "8 Okt"),
    ("2", "Persiapan", "5%", "part", "1 dari 2 selesai", "b-amber", "Sedang berjalan", "—"),
    ("2.1", "Pembuatan bedeng", "2,5%", "on", "", "b-green", "Selesai", "13 Okt"),
    ("2.2", "Pembuatan penutup proyek", "2,5%", "off", "", "b-gray", "Belum", "—"),
    ("3", "Galian Tanah", "10%", "off", "", "b-gray", "Belum", "—"),
    ("4", "Bekisting & Pembesian", "15%", "off", "", "b-gray", "Belum", "—"),
]
for no, name, w, cb, prog, bc, st, dt in exec_rows:
    child = "." in no
    cls = "child" if child else "parent"
    if cb == "part2":
        box = "<span class='cb on' title='otomatis'></span>"
    elif cb == "part":
        box = "<span class='cb part' title='sebagian'></span>"
    else:
        box = f"<span class='cb {cb}'></span>"
    is_parent_with_kids = no in ("1", "2")
    namecell = f"<td class='sub'>{name}</td>" if child else f"<td><b>{name}</b>{f'<div class=muted>{prog}</div>' if prog else ''}</td>"
    erow += f"<tr class='{cls}'><td style='width:36px'>{box}</td><td class='no'>{no}</td>{namecell}<td>{w}</td><td><span class='badge {bc}'>{st}</span></td><td>{dt}</td><td class='muted'>{'otomatis dari sub-pekerjaan' if is_parent_with_kids else ''}</td></tr>"
pelaksanaan = f"""
<div class='crumb'>Project › PRO/26/11/0004</div><div class='h1'>Tahap pelaksanaan (Konstruksi)</div>
<div class='card'><div class='ch'><div><div class='ct'>Tahap</div><div class='cd'>Centang sub-pekerjaan yang sudah selesai. Tahap selesai otomatis bila semua sub-pekerjaannya selesai.</div></div><span class='badge b-blue'>Progres 7%</span></div>
<table><tr><th></th><th>No</th><th>Nama</th><th>Bobot</th><th>Status</th><th>Tgl selesai</th><th></th></tr>{erow}</table></div>
{note(1, "Checkbox di baris daun. Klik kotak kosong → modal tanggal selesai (bawaan hari ini). Klik kotak tercentang → modal alasan batal centang.", 150, 1040)}
{note(2, "Checkbox tahap induk tidak bisa diklik: ✓ penuh = semua selesai, — = sebagian.", 330, 1040)}
{note(3, "Bila project Terkendala (ada kendala terbuka), semua checkbox terkunci abu-abu sampai kendala diselesaikan; aturan lama tetap.", 470, 1040)}
"""

check_modal = """
<div style='height:520px'></div>
<div class='overlay'><div class='modal'>
<div style='display:flex;justify-content:space-between;margin-bottom:6px'><div style='font-weight:600;font-size:16px'>Tandai selesai · 2.2 Pembuatan penutup proyek</div><span class='muted'>✕</span></div>
<div class='muted' style='margin-bottom:16px'>Persiapan › Pembuatan penutup proyek · bobot 2,5%</div>
<div class='field'><div class='lab'>Tanggal selesai *</div><div class='inp'>28 Nov 2026</div><div class='muted' style='margin-top:4px'>Bawaan hari ini; tidak boleh di masa depan.</div></div>
<div class='field'><div class='lab'>Catatan</div><div class='inp' style='height:60px;color:#9ca3af'>Opsional</div></div>
<div style='background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 12px;font-size:12.5px;color:#166534;margin-bottom:16px'>Semua sub-pekerjaan Persiapan akan selesai → tahap Persiapan otomatis Selesai. Progres project 7% → 10%.</div>
<div style='display:flex;gap:8px'><span class='btn p'>Tandai selesai</span><span class='btn'>Batal</span></div>
</div></div>
"""

# 05 — project gantt
def gbars(rows):
    out = ""
    for no, name, w, plan, real, color in rows:
        bars = ""
        if plan:
            a, b = plan
            bars += f"<div class='bar' style='top:7px;height:9px;left:{a/17*100:.2f}%;width:{(b-a)/17*100:.2f}%;background:#c7d2fe'></div>"
        if real:
            a, b = real
            bars += f"<div class='bar' style='top:18px;height:9px;left:{a/17*100:.2f}%;width:{(b-a)/17*100:.2f}%;background:{color}'></div>"
        bars += "<div style='position:absolute;top:0;bottom:0;left:49.4%;border-left:2px dashed #9ca3af'></div>"
        child = "." in no
        out += f"<div class='g-row'><span class='muted'>{no}</span><span style='font-size:13px;{'padding-left:14px;color:#374151' if child else 'font-weight:600'}'>{name}</span><span class='muted'>{w}</span><div class='g-track'>{'<span></span>'*17}{bars}</div></div>"
    return out


grows = [("1", "Mobilisasi", "5%", (0, 1), (0, 1), "#16a34a"), ("1.1", "Personel", "2,5%", (0, 0.45), (0, 0.4), "#16a34a"), ("1.2", "Peralatan", "2,5%", (0.45, 1), (0.45, 1), "#16a34a"),
         ("2", "Persiapan", "5%", (1, 2.3), (1, 2.6), "#16a34a"), ("3", "Galian Tanah", "10%", (2.3, 5), (2.3, 5.7), "#16a34a"), ("4", "Bekisting & Pembesian", "15%", (5, 9.4), (5, 8.4), "#dc2626"),
         ("5", "Coring", "5%", (7, 8.6), None, ""), ("6", "Instalasi MEP", "20%", (9.4, 13.4), None, ""), ("7", "Finishing", "15%", (13.4, 15.4), None, ""), ("8", "Test & Commissioning", "10%", (15.4, 16.3), None, "")]
weeks = "".join(f"<span style='text-align:center;font-size:11px;padding-top:22px'>M{i}</span>" for i in range(1, 18))
gantt = f"""
<div class='crumb'>Project › Lihat</div>
<div class='card' style='padding:18px'><div class='head'><div><div class='muted'>PRO/26/11/0004 · Konstruksi</div><div style='font-size:21px;font-weight:700;margin:2px 0'>Project Lippo Grup</div><div class='muted'>2 Okt 2026 – 28 Jan 2027 · PIC Budi</div></div>
<div style='display:flex;gap:8px;align-items:center'><span class='badge b-red'>Terkendala</span><span class='btn'>Planning</span><span class='btn'>Kurva S</span><span class='btn'>Catat Kendala</span><span class='btn p'>Buat BAST</span></div></div>
<div class='steps'><span class='badge b-green'>✓ Planning final</span><span class='l'>——</span><span class='badge b-blue'>● Pelaksanaan</span><span class='l'>——</span><span class='badge b-gray'>BAST I</span><span class='l'>——</span><span class='badge b-gray'>Pemeliharaan</span><span class='l'>——</span><span class='badge b-gray'>BAST II</span></div></div>
<div class='kpi'><div class='k'><div class='muted'>Rencana s.d. M9</div><div class='v'>38,6%</div></div><div class='k'><div class='muted'>Realisasi</div><div class='v'>20%</div></div><div class='k'><div class='muted'>Deviasi</div><div class='v' style='color:#b91c1c'>−18,6%</div><div class='muted'>Terlambat</div></div><div class='k'><div class='muted'>Termin siap tagih</div><div class='v'>1 dari 4</div></div></div>
<div class='card'><div class='ch'><div class='ct'>Jadwal (Gantt)</div><div style='display:flex;gap:14px;font-size:12px' class='muted'><span><span style='display:inline-block;width:16px;height:8px;background:#c7d2fe;border-radius:2px'></span> Rencana</span><span><span style='display:inline-block;width:16px;height:8px;background:#16a34a;border-radius:2px'></span> Realisasi</span><span><span style='display:inline-block;width:16px;height:8px;background:#dc2626;border-radius:2px'></span> Ada kendala</span><span>┆ Hari ini</span></div></div>
<div class='g-wrap'><div class='g-row hd'><span>No</span><span>Tahap</span><span>Bobot</span><div class='g-track' style='grid-template-columns:repeat(17,1fr)'>{weeks}<div style='position:absolute;top:2px;left:0;right:0;display:flex;justify-content:space-around;font-size:11px;font-weight:600;color:#374151'><span>Okt</span><span>Nov</span><span>Des</span><span>Jan</span></div></div></div>{gbars(grows)}
<div class='g-row' style='border-bottom:none'><span></span><span class='muted'>Rencana kumulatif</span><span class='muted'>100%</span><div class='g-track'>{''.join(f"<span style='text-align:center;font-size:11px;color:#6b7280;padding-top:10px'>{c}</span>" for c in [5,9,13,16,20,23,27,33,39,43,48,53,58,64,72,82,100])}</div></div></div></div>
{note(1, "Bar biru = rencana (planning final), hijau = realisasi (tanggal centang), merah = tahap dengan kendala terbuka.", 520, 1050)}
{note(2, "Tahap bisa dilipat; sub-pekerjaan tampil di bawahnya.", 360, 30)}
"""

# 06 — grid seret
grid_rows = ""
for no, name, w, a, b, child in [("1", "Mobilisasi", "5%", 0, 1, False), ("1.1", "Personel", "2,5%", 0, 0.45, True), ("1.2", "Peralatan", "2,5%", 0.45, 1, True), ("2", "Persiapan", "5%", 1, 2.3, False),
                                 ("3", "Galian Tanah", "10%", 2.3, 5, False), ("4", "Bekisting & Pembesian", "15%", 5, 9.4, False), ("5", "Coring", "5%", 7, 8.6, False), ("6", "Instalasi MEP", "20%", 9.4, 13.4, False)]:
    style = "background:#ede9fe;border:1.5px dashed #a78bfa" if (not child and no == "1") else "background:#c4b5fd;border:1px solid #6d28d9"
    handles = "" if (not child and no == "1") else "<span style='position:absolute;left:2px;top:3px;width:4px;height:10px;background:#5b21b6;border-radius:2px'></span><span style='position:absolute;right:2px;top:3px;width:4px;height:10px;background:#5b21b6;border-radius:2px'></span>"
    grid_rows += f"<div class='g-row'><span class='muted'>{no}</span><span style='font-size:13px;{'padding-left:14px' if child else 'font-weight:600;color:#15803d'}'>{name}</span><span class='muted'>{w}</span><div class='g-track'>{'<span></span>'*17}<div class='bar' style='top:9px;height:16px;left:{a/17*100:.2f}%;width:{(b-a)/17*100:.2f}%;{style}'>{handles}</div></div></div>"
grid = f"""
<div class='crumb'>Project › PRO/26/11/0004 › Planning</div><div class='head'><div class='h1'>Planning — Project Lippo Grup <span class='badge b-amber' style='vertical-align:middle'>Draft v1</span></div>
<div style='display:flex;gap:8px'><span class='btn'>Salin dari project lain</span><span class='btn'>Import Excel</span><span class='btn'>Unduh Excel</span><span class='btn p'>Finalisasi</span></div></div>
<div class='card'><div class='ch'><div><div class='ct'>Jadwal tahap</div><div class='cd'>Seret bar untuk menggeser · tarik ujung bar untuk mengubah durasi · klik nama untuk mengubah detail</div></div><span class='btn'>Tampilan tabel</span></div>
<div class='g-wrap'><div class='g-row hd'><span>No</span><span>Tahap</span><span>Bobot</span><div class='g-track'>{weeks}</div></div>{grid_rows}</div></div>
<div class='card' style='padding:14px 18px;background:#f9fafb'><b>Setelah final:</b> <span class='muted'>Planning v1 terkunci sebagai baseline. Perubahan lewat “Buat revisi” → v2 Draft (wajib alasan) → finalisasi. Kurva S memakai versi terbaru dan bisa dibandingkan dengan v1.</span></div>
{note(1, "Bar tahap induk (garis putus-putus) tidak bisa diseret; ukurannya mengikuti sub-pekerjaan.", 210, 1050)}
{note(2, "Geser per hari; kolom minggu hanya tampilan. Tanggal tetap divalidasi terhadap periode project.", 380, 1050)}
"""

# 04 (revisi 29 Nov) — checkbox di kanan, kolom rencana dan tagihan, baris terkunci invoice
lock_ico = "<span title='terkunci' style='font-size:12px'>🔒</span>"
exec2 = [
    ("1", "Mobilisasi", "", "5%", "2–8 Okt", "b-green", "Selesai", "8 Okt", "<span class='badge b-green'>INV/26/10/0002 · Lunas</span>", "lockon", "2 dari 2"),
    ("1.1", "Personel", "", "2,5%", "2–4 Okt", "b-green", "Selesai", "4 Okt", "<span class='badge b-green'>Lunas</span>", "lockon", ""),
    ("1.2", "Peralatan", "", "2,5%", "5–8 Okt", "b-green", "Selesai", "8 Okt", "<span class='badge b-green'>Lunas</span>", "lockon", ""),
    ("2", "Persiapan", "", "5%", "9–17 Okt", "b-amber", "Sedang berjalan", "—", "", "part", "1 dari 2"),
    ("2.1", "Pembuatan bedeng", "Rangka baja ringan, atap seng", "2,5%", "9–13 Okt", "b-green", "Selesai", "13 Okt", "<span class='badge b-amber'>INV/26/11/0005 · Belum dibayar</span>", "lockon", ""),
    ("2.2", "Pembuatan penutup proyek", "Seng gelombang keliling area kerja", "2,5%", "14–17 Okt", "b-gray", "Belum", "—", "", "off", ""),
    ("3", "Galian Tanah", "", "10%", "18 Okt–5 Nov", "b-gray", "Belum", "—", "", "off", ""),
    ("4", "Bekisting & Pembesian", "", "15%", "6 Nov–6 Des", "b-gray", "Belum", "—", "", "off", ""),
]
erow2 = ""
for no, name, pts, w, plan, bc, st, dt, inv, cb, prog in exec2:
    child = "." in no
    if cb == "lockon":
        box = "<span class='cb on' style='opacity:.55'></span> " + lock_ico
    elif cb == "part":
        box = "<span class='cb part'></span>"
    else:
        box = "<span class='cb'></span>"
    namecell = (f"<td class='sub'>{name}{f'<div class=muted style=margin-left:14px>• {pts}</div>' if pts else ''}</td>" if child
                else f"<td><b>{name}</b>{f'<div class=muted>{prog} selesai</div>' if prog else ''}</td>")
    erow2 += (f"<tr class='{'child' if child else 'parent'}'><td class='no'>{no}</td>{namecell}<td>{w}</td><td>{plan}</td>"
              f"<td><span class='badge {bc}'>{st}</span></td><td>{dt}</td><td>{inv}</td>"
              f"<td style='text-align:center;background:#f9fafb;border-left:1px solid #e5e7eb;position:sticky;right:0'>{box}</td></tr>")
pelaksanaan = f"""
<div class='crumb'>Project › PRO/26/11/0004</div><div class='h1'>Tahap pelaksanaan (Konstruksi)</div>
<div class='card'><div class='ch'><div><div class='ct'>Tahap</div><div class='cd'>Baca rincian dari kiri, tandai selesai di kolom paling kanan. Tahap selesai otomatis bila semua sub-pekerjaannya selesai.</div></div><span class='badge b-blue'>Progres 7%</span></div>
<table><tr><th>No</th><th>Nama / poin pekerjaan</th><th>Bobot</th><th>Rencana</th><th>Status</th><th>Tgl selesai</th><th>Tagihan</th><th style='text-align:center;background:#f3f4f6;border-left:1px solid #e5e7eb'>Selesai</th></tr>{erow2}</table></div>
{note(1, "Kolom checkbox di paling kanan dan menempel (sticky) saat tabel digulir ke samping, jadi nama dan rincian dibaca dulu dari kiri.", 0, 0)}
{note(2, "Klik kotak kosong → modal Tandai selesai. Klik kotak tercentang → modal Batal centang (alasan wajib). Klik kotak terkunci → alert penjelasan (lihat 04-alert-centang.png).", 0, 0)}
{note(3, "🔒 Terkunci sejak masuk invoice: Belum dibayar masih bisa dibuka kalau invoice di-void; Lunas terkunci permanen. Kolom Tagihan menunjukkan invoice dan statusnya.", 0, 0)}
"""

alert_box = lambda color, bg, border, icon, title, body, btns: (
    f"<div style='background:#fff;border-radius:14px;padding:20px 22px;box-shadow:0 10px 30px rgba(0,0,0,.15);border:1px solid #e5e7eb'>"
    f"<div style='width:40px;height:40px;border-radius:50%;background:{bg};color:{color};display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700;margin-bottom:12px'>{icon}</div>"
    f"<div style='font-weight:600;font-size:15px;margin-bottom:6px'>{title}</div><div style='font-size:13px;color:#4b5563;line-height:1.55;margin-bottom:14px'>{body}</div>"
    f"<div style='display:flex;gap:8px'>{btns}</div></div>")
alerts = f"""
<div class='h1' style='font-size:20px'>Alert validasi checkbox</div>
<div style='display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-bottom:18px'>
{alert_box('#b91c1c', '#fee2e2', '', '!', 'Sudah ditagih dan lunas', '1.1 Personel sudah masuk <b>INV/26/10/0002</b> dan invoice itu sudah <b>Lunas</b>. Status selesai tidak bisa dibatalkan.', "<span class='btn'>Tutup</span>")}
{alert_box('#b45309', '#fef3c7', '', '!', 'Sudah ditagih, belum dibayar', '2.1 Pembuatan bedeng sudah masuk <b>INV/26/11/0005</b> (Belum dibayar). Untuk mengubahnya, Finance harus membatalkan (void) invoice itu dulu.', "<span class='btn'>Tutup</span><span class='btn'>Lihat invoice</span>")}
{alert_box('#b45309', '#fef3c7', '', '!', 'Project sedang terkendala', 'Centang dibekukan selama ada kendala terbuka: <i>Material besi terlambat dari supplier</i> (16 Nov). Selesaikan kendala dulu di tab Kendala.', "<span class='btn'>Tutup</span><span class='btn'>Buka tab Kendala</span>")}
</div>
<div style='display:grid;grid-template-columns:repeat(3,1fr);gap:18px'>
{alert_box('#1d4ed8', '#dbeafe', '', 'i', 'Tahap dihitung otomatis', '<b>2 Persiapan</b> selesai otomatis bila semua sub-pekerjaannya selesai. Centang 2.1 atau 2.2.', "<span class='btn'>Mengerti</span>")}
{alert_box('#b91c1c', '#fee2e2', '', '!', 'Tanggal selesai tidak valid', 'Tanggal selesai <b>2 Des 2026</b> ada di masa depan. Isi tanggal hari ini atau sebelumnya.', "<span class='btn'>Perbaiki</span>")}
{alert_box('#b91c1c', '#fee2e2', '', '?', 'Batalkan status selesai?', '2.2 Pembuatan penutup proyek akan kembali <b>Belum</b>, tahap Persiapan ikut kembali <b>Sedang berjalan</b>, dan progres turun 10% → 7%. Isi alasan:<div class=inp style=margin-top:8px;color:#9ca3af>Alasan batal centang *</div>', "<span class='btn' style='background:#b91c1c;border-color:#b91c1c;color:#fff'>Batalkan selesai</span><span class='btn'>Kembali</span>")}
</div>
{note(1, "Baris 1: checkbox terkunci atau dibekukan → alert penjelasan, tidak ada yang tersimpan.", 0, 0)}
{note(2, "Baris 2: klik checkbox tahap induk → info; validasi tanggal di modal Tandai selesai; batal centang selalu lewat konfirmasi + alasan.", 0, 0)}
"""

# 06 (revisi 29 Nov) — grid per hari dengan tanggal
import datetime as _dt
start = _dt.date(2026, 10, 2)
days = 42
dlist = [start + _dt.timedelta(d) for d in range(days)]
DW = 21
mon = {10: "Oktober 2026", 11: "November 2026"}
mhdr, cur, span = "", dlist[0].month, 0
for d in dlist + [None]:
    if d is not None and d.month == cur:
        span += 1
        continue
    mhdr += f"<div style='width:{span*DW}px;border-left:1px solid #cbd5e1;padding:4px 6px;font-weight:600'>{mon[cur]}</div>"
    if d is not None:
        cur, span = d.month, 1
whdr = "".join(f"<div style='width:{7*DW}px;border-left:1px solid #cbd5e1;text-align:center;padding:3px 0'>M{i+1}</div>" for i in range(days // 7))
dhdr = "".join(f"<div style='width:{DW}px;border-left:1px solid #e2e8f0;text-align:center;padding:3px 0;{'color:#b91c1c' if d.weekday()==6 else ''}'>{d.day}</div>" for d in dlist)
bg_cols = "".join(f"<div style='width:{DW}px;border-left:1px solid #eef0f3;{'background:#f8fafc' if d.weekday()==6 else ''}'></div>" for d in dlist)
plan_rows = [
    ("1", "Mobilisasi", "5%", "2 Okt", "8 Okt", 0, 6, "parent"),
    ("1.1", "Personel", "2,5%", "2 Okt", "4 Okt", 0, 2, "leaf"),
    ("1.2", "Peralatan", "2,5%", "5 Okt", "8 Okt", 3, 6, "leaf"),
    ("2", "Persiapan", "5%", "9 Okt", "17 Okt", 7, 15, "parent"),
    ("2.1", "Pembuatan bedeng", "2,5%", "9 Okt", "13 Okt", 7, 11, "leaf"),
    ("2.2", "Pembuatan penutup proyek", "2,5%", "14 Okt", "17 Okt", 12, 15, "leaf"),
    ("3", "Galian Tanah", "10%", "18 Okt", "5 Nov", 16, 34, "leaf"),
    ("4", "Bekisting & Pembesian", "15%", "6 Nov", "6 Des", 35, 65, "leaf"),
]
grows2 = ""
for no, name, w, s, e, a, b, kind in plan_rows:
    child = "." in no
    bb = min(b, days - 1)
    if kind == "parent":
        style = "background:#ede9fe;border:1.5px dashed #a78bfa;color:#5b21b6"
        label = name
    else:
        style = "background:#c4b5fd;border:1px solid #6d28d9;color:#3b0764"
        label = f"{(b - a + 1)} hari"
    more = "<span style='position:absolute;right:-2px;top:-1px;font-size:12px;color:#6d28d9'>→</span>" if b > bb else ""
    handles = "" if kind == "parent" else "<span style='position:absolute;left:2px;top:4px;width:3px;height:10px;background:#5b21b6;border-radius:2px'></span><span style='position:absolute;right:2px;top:4px;width:3px;height:10px;background:#5b21b6;border-radius:2px'></span>"
    bar = f"<div style='position:absolute;top:8px;height:18px;left:{a*DW+1}px;width:{(bb-a+1)*DW-2}px;border-radius:4px;{style};font-size:10.5px;line-height:18px;padding-left:8px;overflow:hidden;white-space:nowrap'>{label}{handles}{more}</div>"
    inp = "class='inp' style='padding:3px 6px;font-size:12px;width:62px'" if kind != "parent" else "class='auto' style='font-size:12px;width:62px;display:inline-block'"
    grows2 += (f"<div style='display:flex;height:34px;border-bottom:1px solid #f1f3f5;align-items:center'>"
               f"<div style='width:44px' class='muted'>{no}</div><div style='width:190px;font-size:12.5px;{'padding-left:14px' if child else 'font-weight:600'}'>{name}</div>"
               f"<div style='width:50px;font-size:12px' class='{'auto' if child else ''}'>{w}</div><div style='width:74px'><span {inp}>{s}</span></div><div style='width:74px'><span {inp}>{e}</span></div>"
               f"<div style='position:relative;display:flex;height:100%;border-left:2px solid #cbd5e1'>{bg_cols}{bar}</div></div>")
wk_plan = [5.0, 3.89, 3.74, 3.69, 3.68, 3.39]
wk_cum = [5.0, 8.89, 12.63, 16.32, 20.0, 23.39]
sumrow = lambda label, vals: (f"<div style='display:flex;height:30px;align-items:center;background:#f9fafb;border-bottom:1px solid #eef0f3'><div style='width:432px;font-weight:600;font-size:12.5px;padding-left:4px'>{label}</div>"
                               f"<div style='display:flex;border-left:2px solid #cbd5e1;height:100%'>" + "".join(f"<div style='width:{7*DW}px;border-left:1px solid #e2e8f0;text-align:center;font-size:12px;line-height:30px'>{v:.2f}".replace('.', ',') + "</div>" for v in vals) + "</div></div>")
grid = f"""
<div class='crumb'>Project › PRO/26/11/0004 › Planning</div><div class='head'><div class='h1'>Planning — Project Lippo Grup <span class='badge b-amber' style='vertical-align:middle'>Draft v1</span></div>
<div style='display:flex;gap:8px'><span class='btn'>Salin dari project lain</span><span class='btn'>Import Excel</span><span class='btn'>Unduh Excel</span><span class='btn p'>Finalisasi</span></div></div>
<div class='card'><div class='ch'><div><div class='ct'>Jadwal tahap</div><div class='cd'>Seret bar untuk menggeser · tarik ujung bar untuk mengubah durasi · atau ketik tanggal di kolom Mulai/Selesai</div></div>
<div style='display:flex;gap:8px;align-items:center'><span class='muted'>Skala</span><span class='btn s' style='background:#111827;color:#fff;border-color:#111827'>Hari</span><span class='btn s'>Minggu</span><span class='btn s'>Bulan</span><span class='btn s'>Ke hari ini</span></div></div>
<div style='padding:6px 18px 14px;overflow:hidden'>
<div style='display:flex;font-size:11.5px;color:#334155;background:#eef2f7'><div style='width:432px'></div><div style='display:flex;border-left:2px solid #cbd5e1'>{mhdr}</div></div>
<div style='display:flex;font-size:11px;color:#475569;background:#f4f6fa'><div style='width:432px'></div><div style='display:flex;border-left:2px solid #cbd5e1'>{whdr}</div></div>
<div style='display:flex;font-size:10.5px;color:#64748b;border-bottom:1px solid #e5e7eb;align-items:flex-end'><div style='width:44px' class='muted'>No</div><div style='width:190px' class='muted'>Tahap</div><div style='width:50px' class='muted'>Bobot</div><div style='width:74px' class='muted'>Mulai</div><div style='width:74px' class='muted'>Selesai</div><div style='display:flex;border-left:2px solid #cbd5e1'>{dhdr}</div></div>
{grows2}
{sumrow('Σ Rencana per minggu (%)', wk_plan)}
{sumrow('Σ Rencana kumulatif (%)', wk_cum)}
<div class='muted' style='text-align:right;margin-top:6px'>Gulir ke kanan untuk M7–M17 →</div>
</div></div>
{note(1, "Tiga baris judul: bulan, minggu (M1…), dan tanggal per hari (Minggu berwarna merah). Skala bisa diganti Minggu/Bulan untuk project panjang.", 0, 0)}
{note(2, "Kolom No–Selesai menempel di kiri; timeline digulir ke kanan. Tanggal bisa diubah dengan seret bar atau ketik langsung.", 0, 0)}
{note(3, "Bar tahap induk (putus-putus) tidak bisa diseret; ukurannya mengikuti sub-pekerjaan. Baris Σ di bawah = bentuk Kurva S rencana.", 0, 0)}
"""

FILES = {
    "02-master-tahap": master,
    "03-planning-tabel": planning,
    "03-planning-modal-sub": planning_modal,
    "04-pelaksanaan-centang": pelaksanaan,
    "04-modal-tandai-selesai": check_modal,
    "04-alert-centang": alerts,
    "05-project-gantt": gantt,
    "06-planning-grid-seret": grid,
}

for name, body in FILES.items():
    (HERE / f"{name}.html").write_text(page(name, body))
print("ok", len(FILES))
