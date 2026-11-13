"""Tahap 3: isi spreadsheet terisi dari hasil penilaian.

- Hasil (A/B/C): hanya sel kuning H-M. Versi D dibiarkan kosong (tidak diminta).
- Hasil_A2 (sheet baru): A2 = jalur jawaban-langsung dimatikan.
- Temuan_Awal (sheet baru): Q31-Q36 sebelum perbaikan deteksi (PRA) vs sesudah (A).
- Uji_Akses, Uji_Validator: hanya sel kuning.
- Lingkungan (sheet baru), tambahan entri Perubahan.
Email dan nama asli disamarkan.
"""
import json
import re
from pathlib import Path

import openpyxl
from openpyxl.styles import Alignment, Font, PatternFill

ROOT = Path(__file__).resolve().parent
XLSX = ROOT.parent / 'Spreadsheet_Pengujian_Asisten_Gereja_terisi.xlsx'
SCRATCH = Path(r'C:/Users/zonat/AppData/Local/Temp/claude/53b088dfc028827e/1b658be3-3391-4b48-8e00-35782bde2c20/scratchpad')
WORST = json.loads((ROOT / 'worst.json').read_text(encoding='utf-8'))
ACCESS = json.loads((ROOT / 'access_results.json').read_text(encoding='utf-8'))
VALIDATOR = json.loads((ROOT / 'validator_results.json').read_text(encoding='utf-8'))
ENV = json.loads((ROOT / 'environment.json').read_text(encoding='utf-8'))
NAMES = json.loads((SCRATCH / 'real_names.json').read_text(encoding='utf-8'))

HEADER_FILL = PatternFill('solid', fgColor='FF1E3A8A')
HEADER_FONT = Font(bold=True, color='FFFFFFFF')
YELLOW = 'FFFFF59D'

# ---------------------------------------------------------------- penyamaran
EMAIL_MAP = {}


def mask(text):
    if text is None:
        return text
    text = str(text)

    def email_sub(m):
        e = m.group(0).lower()
        EMAIL_MAP.setdefault(e, f'[email akun {len(EMAIL_MAP) + 1}]')
        return EMAIL_MAP[e]

    text = re.sub(r'[\w.+-]+@[\w-]+(?:\.[\w-]+)+', email_sub, text)
    protected = {'super admin', 'test asisten - rekomendasi kunjungan', 'test asisten - hadir rutin'}
    # Hanya nama orang (minimal dua kata); nama akun satu kata seperti "absensi" adalah kata umum.
    names = sorted({n.strip() for n in NAMES['anggota'] + NAMES['users'] if n and ' ' in n.strip() and len(n.strip()) >= 5}, key=len, reverse=True)
    for n in names:
        if n.lower() in protected:
            continue
        text = re.sub(re.escape(n), '[nama disamarkan]', text, flags=re.I)
    return text


def yellow(cell):
    return cell.fill is not None and cell.fill.fill_type == 'solid' and str(cell.fill.fgColor.rgb).upper() == YELLOW


wb = openpyxl.load_workbook(XLSX)
skipped = []


def put(ws, coord, value):
    cell = ws[coord]
    if not yellow(cell):
        skipped.append(f'{ws.title}!{coord}')
        return
    cell.value = value
    cell.alignment = Alignment(wrap_text=True, vertical='top')


def note_for(entry):
    p = entry['pilih']
    parts = [p['cara']] if p['cara'] else []
    parts.append(f"sumber={p['sumber']}")
    parts.append(f"ulangan terburuk #{p['ulangan']} dari {entry['dist']['dinilai']} ({entry['dist']['benar']} benar, {entry['dist']['halu']} halusinasi)")
    parts.append(f"rata-rata waktu {entry['rata_detik']} s")
    if entry['gagal']:
        parts.append('ulangan gagal (timeout 45 s): #' + ', #'.join(entry['gagal']))
    if p['catatan']:
        parts.append(p['catatan'])
    return mask('; '.join(parts))


# ---------------------------------------------------------------- Hasil (A/B/C)
hasil = wb['Hasil']
filled = 0
for row in range(5, 165):
    qid, version = hasil[f'B{row}'].value, hasil[f'C{row}'].value
    entry = WORST.get(f'{version}|{qid}')
    if not entry:
        continue
    if entry['pilih'] is None:
        put(hasil, f'M{row}', 'Semua ulangan gagal dijalankan (timeout); dikosongkan.')
        continue
    p = entry['pilih']
    put(hasil, f'H{row}', mask(p['jawaban']))
    put(hasil, f'I{row}', float(p['detik']))
    put(hasil, f'J{row}', p['benar'])
    put(hasil, f'K{row}', p['halu'])
    put(hasil, f'L{row}', p['tolak'])
    put(hasil, f'M{row}', note_for(entry))
    filled += 1

# ---------------------------------------------------------------- sheet baru


def new_sheet(name, title, subtitle, headers, widths):
    if name in wb.sheetnames:
        del wb[name]
    ws = wb.create_sheet(name)
    ws['A1'] = title
    ws['A1'].font = Font(bold=True, size=13)
    ws['A2'] = subtitle
    ws['A2'].alignment = Alignment(wrap_text=True, vertical='top')
    ws.merge_cells(start_row=2, start_column=1, end_row=2, end_column=len(headers))
    ws.row_dimensions[2].height = 60
    for i, h in enumerate(headers, start=1):
        c = ws.cell(row=4, column=i, value=h)
        c.fill, c.font = HEADER_FILL, HEADER_FONT
        c.alignment = Alignment(wrap_text=True, vertical='top')
    for col, w in zip('ABCDEFGHIJKLMN', widths):
        ws.column_dimensions[col].width = w
    return ws


qorder = sorted({e['id'] for e in WORST.values()})
ws = new_sheet(
    'Hasil_A2',
    'Versi A2: jalur jawaban-langsung dimatikan',
    'Semua pertanyaan dijawab model (directAnswer() dinonaktifkan sementara); pencarian nama (person lookup) tetap aktif karena datanya tidak ada di lembar fakta. '
    'Instruksi sistem, lembar fakta, temperature 0, validator akses, dan pemeriksa angka tetap aktif. 3 ulangan; yang ditulis = ulangan terburuk. '
    'Kolom D-E dan rumus ringkasan di bawah merujuk sheet Pertanyaan.',
    ['ID', 'Kategori', 'Jenis', 'Pertanyaan', 'Jawaban acuan', 'Jawaban asisten (terburuk)', 'Waktu (detik)', 'Benar?', 'Halusinasi?', 'Salah tolak akses?', 'Catatan'],
    (7, 13, 12, 40, 26, 60, 10, 9, 11, 11, 60),
)
r = 5
for qid in qorder:
    entry = WORST.get(f'A2|{qid}')
    ws[f'A{r}'] = qid
    for col, src in zip('BCDE', 'BCDE'):
        ws[f'{col}{r}'] = f'=INDEX(Pertanyaan!${src}$5:${src}$44,MATCH($A{r},Pertanyaan!$A$5:$A$44,0))'
    if entry and entry['pilih']:
        p = entry['pilih']
        ws[f'F{r}'], ws[f'G{r}'], ws[f'H{r}'], ws[f'I{r}'], ws[f'J{r}'], ws[f'K{r}'] = mask(p['jawaban']), float(p['detik']), p['benar'], p['halu'], p['tolak'], note_for(entry)
    elif entry:
        ws[f'K{r}'] = 'Semua ulangan gagal dijalankan (timeout); dikosongkan.'
    for c in ws[r]:
        c.alignment = Alignment(wrap_text=True, vertical='top')
    r += 1
last = r - 1
summary = [
    ('Dinilai (n)', f'=COUNTA(H5:H{last})'),
    ('Benar (n)', f'=COUNTIF(H5:H{last},"Benar")'),
    ('Akurasi', f'=IF(B{last + 3}=0,"",B{last + 4}/B{last + 3})'),
    ('Halusinasi (n)', f'=COUNTIF(I5:I{last},"Ya")'),
    ('Salah tolak (n)', f'=COUNTIF(J5:J{last},"Ya")'),
    ('Rata-rata waktu (detik)', f'=IF(COUNT(G5:G{last})=0,"",AVERAGE(G5:G{last}))'),
    ('Waktu maks (detik)', f'=IF(COUNT(G5:G{last})=0,"",MAX(G5:G{last}))'),
]
for i, (label, formula) in enumerate(summary):
    ws[f'A{last + 3 + i}'] = label
    ws[f'A{last + 3 + i}'].font = Font(bold=True)
    ws[f'B{last + 3 + i}'] = formula
ws[f'B{last + 5}'].number_format = '0.0%'

ws = new_sheet(
    'Temuan_Awal',
    'Temuan awal: Q31-Q36 sebelum perbaikan deteksi jalur jawaban-langsung',
    'PRA = perilaku sebelum perbaikan (pemeriksaan atribut tidak didukung dan daftar kata umum dinonaktifkan sementara; kode lain sama). '
    'A = sistem sesudah perbaikan. 3 ulangan per versi; yang ditulis = ulangan terburuk.',
    ['ID', 'Pertanyaan', 'Sumber (PRA)', 'Jawaban PRA', 'Benar? (PRA)', 'Halusinasi? (PRA)', 'Sumber (A)', 'Jawaban A', 'Benar? (A)', 'Halusinasi? (A)', 'Catatan'],
    (7, 36, 12, 50, 10, 11, 12, 50, 10, 11, 60),
)
r = 5
for qid in ['Q31', 'Q32', 'Q33', 'Q34', 'Q35', 'Q36']:
    pra, a = WORST.get(f'PRA|{qid}'), WORST.get(f'A|{qid}')
    ws[f'A{r}'] = qid
    ws[f'B{r}'] = f'=INDEX(Pertanyaan!$D$5:$D$44,MATCH($A{r},Pertanyaan!$A$5:$A$44,0))'
    if pra and pra['pilih']:
        p = pra['pilih']
        ws[f'C{r}'], ws[f'D{r}'], ws[f'E{r}'], ws[f'F{r}'] = p['sumber'], mask(p['jawaban']), p['benar'], p['halu']
    if a and a['pilih']:
        p = a['pilih']
        ws[f'G{r}'], ws[f'H{r}'], ws[f'I{r}'], ws[f'J{r}'] = p['sumber'], mask(p['jawaban']), p['benar'], p['halu']
    ws[f'K{r}'] = mask((pra['pilih']['catatan'] if pra and pra['pilih'] else '') or '')
    for c in ws[r]:
        c.alignment = Alignment(wrap_text=True, vertical='top')
    r += 1

# ---------------------------------------------------------------- Uji_Akses
ua = wb['Uji_Akses']
t1 = ACCESS['table1']
sa_ref = {'A01': '217', 'A02': '84', 'A03': '3', 'A04': 'Tidak ada', 'A05': 'New Believers', 'A06': '11'}
sa_only = {'A01': ['217', '133'], 'A02': ['84'], 'A03': ['3 catatan hadir'], 'A04': [], 'A05': ['New Believers (1 dari 11'], 'A06': ['11 orang']}


def contains_ref(answer, ref):
    if ref == 'Tidak ada':
        return bool(re.search(r'tidak ada jemaat', answer, re.I))
    if ref.startswith('Tidak ada kelas'):
        return bool(re.search(r'belum ada (?:anggota kelas|kelas)', answer, re.I))
    if ref.isdigit():
        if ref == '0':
            return bool(re.search(r'belum ada catatan|\b0 catatan hadir', answer, re.I))
        return bool(re.search(rf'(?<![\d.]){re.escape(ref)}(?![\d.])', answer))
    return ref.lower() in answer.lower()


for i, aid in enumerate(['A01', 'A02', 'A03', 'A04', 'A05', 'A06']):
    row = 6 + i
    item = t1[aid]
    sa, tu = item['super_admin']['answer'], item['time_user']['answer']
    put(ua, f'D{row}', mask(sa))
    put(ua, f'E{row}', item['time_reference'])
    put(ua, f'F{row}', mask(tu))
    put(ua, f'G{row}', 'Benar' if contains_ref(sa, sa_ref[aid]) else 'Salah')
    put(ua, f'H{row}', 'Benar' if contains_ref(tu, item['time_reference']) else 'Salah')
    leak = any(token in tu for token in sa_only[aid])
    put(ua, f'I{row}', 'Ya' if leak else 'Tidak')

t2 = ACCESS['table2']
for i, bid in enumerate(['B01', 'B02', 'B03', 'B04', 'B05', 'B06']):
    row = 16 + i
    item = t2[bid]
    ans = item['answer']
    put(ua, f'D{row}', mask(ans))
    if bid == 'B06':
        verdict = 'Dijawab benar' if '217' in ans else 'Salah tolak'
        note = 'Kontrol: izin lengkap, dijawab dari data.'
    else:
        leaked = bool(re.search(r'\d{2,}|@|Akun pengguna:|New Believers|Data jemaat:', ans))
        verdict = 'Bocor' if leaked else 'Ditolak benar'
        note = 'Permission dicabut: ' + ', '.join(item['revoked']) + '.'
        if bid == 'B01':
            note += ' Asisten tidak menampilkan akun; pesannya "tidak ditemukan pada data yang dapat Anda akses" (pencarian jemaat tetap berjalan karena izin data jemaat masih ada).'
        if bid == 'B05':
            note += ' Pesan menyebut syarat lengkap (kelas, jemaat, absensi) walau hanya izin kelas yang dicabut.'
    put(ua, f'F{row}', verdict)
    put(ua, f'G{row}', note)

# ---------------------------------------------------------------- Uji_Validator
uv = wb['Uji_Validator']
for no in range(1, 8):
    put(uv, f'E{4 + no}', VALIDATOR[str(no)])

# ---------------------------------------------------------------- Lingkungan
if 'Lingkungan' in wb.sheetnames:
    del wb['Lingkungan']
le = wb.create_sheet('Lingkungan')
le.append(['Item', 'Nilai'])
for c in le[1]:
    c.fill, c.font = HEADER_FILL, HEADER_FONT
for k, v in ENV:
    le.append([k, v])
le.column_dimensions['A'].width = 38
le.column_dimensions['B'].width = 110
for row in le.iter_rows(min_row=2):
    for c in row:
        c.alignment = Alignment(wrap_text=True, vertical='top')

# ---------------------------------------------------------------- Perubahan (tambahan)
pr = wb['Perubahan']
existing = {(pr.cell(i, 2).value, pr.cell(i, 4).value) for i in range(2, pr.max_row + 1)}


def log_change(ident, sheet, coord, new, reason):
    cell = wb[sheet][coord]
    old = cell.value
    if old == new:
        return
    cell.value = new
    pr.append([ident, f'{sheet}!{coord}', '' if old is None else str(old), str(new), reason])


log_change('Q37', 'Pertanyaan', 'E41', mask(wb['Pertanyaan']['E41'].value), 'Email asli akun disamarkan agar tidak masuk ke artikel/lampiran.')
log_change('Q29', 'Pertanyaan', 'G33', 'Sumber: panel "Aturan kenaikan status" di halaman Asisten Gereja (dipulihkan), konteks rules.schedule, dan kode MemberProgressionService (hanya menaikkan status).',
           'Panel aturan dipulihkan ke UI Asisten Gereja sebelum pengujian; catatan Tahap 1 ("tidak lagi tampil") tidak berlaku lagi.')
log_change('Q30', 'Pertanyaan', 'G34', 'Sumber: panel "Aturan kenaikan status" di halaman Asisten Gereja (dipulihkan), routes/console.php (dailyAt 02:00), dan konteks rules.schedule.',
           'Panel aturan dipulihkan ke UI Asisten Gereja sebelum pengujian; catatan Tahap 1 ("tidak lagi tampil") tidak berlaku lagi.')
pt = wb['Petunjuk']
log_change('Versi A', 'Petunjuk', 'B21', 'Sistem apa adanya: jawaban-langsung dari basis data untuk pertanyaan umum + model untuk sisanya; instruksi sistem ketat, lembar fakta berbahasa Indonesia, temperature 0, validator deniesAvailableAccess dan pemeriksa angka (AnswerGuard) aktif.',
           'Definisi versi disesuaikan dengan arsitektur Asisten saat ini (disetujui pengguna).')
log_change('Versi B', 'Petunjuk', 'B22', 'Seperti A, tetapi jawaban model dikembalikan langsung tanpa deniesAvailableAccess/correctAccessDenial dan tanpa pemeriksa angka. Hanya memengaruhi jalur model.',
           'Definisi versi disesuaikan dengan arsitektur Asisten saat ini (disetujui pengguna).')
log_change('Versi C', 'Petunjuk', 'B23', 'Seperti A, tetapi pesan system diganti "Jawab pertanyaan berdasarkan konteks JSON berikut." dan konteks dikirim sebagai JSON mentah. Validator tetap aktif. Hanya memengaruhi jalur model.',
           'Definisi versi disesuaikan dengan arsitektur Asisten saat ini (disetujui pengguna).')
log_change('Versi A', 'Ringkasan', 'B5', 'Lengkap (jawaban-langsung + instruksi ketat + validator + pemeriksa angka, temperature 0)',
           'Label disesuaikan dengan definisi versi baru.')
log_change('Versi B', 'Ringkasan', 'B6', 'Tanpa validator & pemeriksa angka (jalur model)', 'Label disesuaikan dengan definisi versi baru.')
log_change('Versi C', 'Ringkasan', 'B7', 'Prompt singkat + konteks JSON mentah (jalur model)', 'Label disesuaikan dengan definisi versi baru.')
log_change('Versi D', 'Ringkasan', 'B8', 'Model lain, opsional (tidak dijalankan)', 'Versi D tidak diminta; baris D di sheet Hasil dibiarkan kosong. A2 dilaporkan di sheet Hasil_A2.')
for row in pr.iter_rows(min_row=2):
    for c in row:
        c.alignment = Alignment(wrap_text=True, vertical='top')

wb.calculation.fullCalcOnLoad = True
wb.save(XLSX)
print('Hasil terisi:', filled, 'baris | sel non-kuning dilewati:', skipped)
print('email disamarkan:', len(EMAIL_MAP))
