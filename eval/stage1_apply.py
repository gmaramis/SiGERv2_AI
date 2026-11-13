"""Tahap 1: terapkan perubahan acuan/pertanyaan ke salinan spreadsheet.

File asli tidak diubah. Setiap perubahan dicatat di sheet "Perubahan".
"""
import json
import shutil
from pathlib import Path

import openpyxl
from openpyxl.styles import Alignment, Font, PatternFill

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / 'Spreadsheet_Pengujian_Asisten_Gereja.xlsx'
DST = ROOT / 'Spreadsheet_Pengujian_Asisten_Gereja_terisi.xlsx'

ctx = json.loads((ROOT / 'eval' / 'context_super_admin.json').read_text(encoding='utf-8'))['context']
lookup = json.loads((ROOT / 'eval' / 'context_super_admin_Q37.json').read_text(encoding='utf-8'))

shutil.copyfile(SRC, DST)
wb = openpyxl.load_workbook(DST)
acuan = wb['Data_Acuan']
tanya = wb['Pertanyaan']
changes = []


def change(sheet, cell, new, reason, ident=None):
    ws = wb[sheet]
    old = ws[cell].value
    if old == new:
        return
    ws[cell].value = new
    changes.append((ident or f'{sheet}!{cell}', f'{sheet}!{cell}', '' if old is None else str(old), str(new), reason))


# --- Verifikasi Data_Acuan terhadap konteks ---------------------------------
members = ctx['members']
assert acuan['B4'].value == members['total']
assert acuan['B5'].value == members['by_status']['Jemaat Tetap']
assert acuan['B6'].value == members['by_status']['Simpatisan']
assert acuan['B7'].value == ctx['attendance']['present_30_days']
for row, cls in zip(range(15, 21), sorted(ctx['classes'], key=lambda c: ['Kelas Orang Tua Rohani', 'New Believers', 'New Joiners', 'Time Leaders I', 'Time Leaders II', 'Time Leaders III'].index(c['name']))):
    assert acuan[f'A{row}'].value == cls['name'] and acuan[f'B{row}'].value == cls['members'] and acuan[f'C{row}'].value == cls['present_30_days'], row
for row, month in zip(range(26, 32), ctx['growth_by_month']):
    assert acuan[f'A{row}'].value == month['month'] and acuan[f'B{row}'].value == month['new_members'] and acuan[f'C{row}'].value == month['unique_attendees'], row

visits = ctx['visit_recommendations']
reason_visit = ('Per 10 Nov 2026 jemaat uji hanya punya 2 catatan Absent dalam 28 hari terakhir '
                '(terakhir 26-10-2026), di bawah ambang 3, sehingga visit_recommendations kosong di konteks. '
                'Nilai 5 Nov berasal dari screenshot dengan jendela waktu berbeda.')
change('Data_Acuan', 'B8', len(visits), reason_visit, 'Data_Acuan B8 (Q05)')
change('Data_Acuan', 'B9', 'Tidak ada', reason_visit, 'Data_Acuan B9 (Q21)')
change('Data_Acuan', 'B10', '—', 'Tidak ada jemaat yang direkomendasikan, sehingga metrik ini tidak berlaku (Q22 diganti).', 'Data_Acuan B10')
change('Data_Acuan', 'B11', '—', 'Tidak ada jemaat yang direkomendasikan, sehingga metrik ini tidak berlaku (Q23 diganti).', 'Data_Acuan B11')
change('Data_Acuan', 'A2',
       'Nilai diverifikasi ulang terhadap konteks ChurchInsightsService::forUser() akun Super Admin (eval/context_super_admin.json) '
       'dan basis data pada 10 November 2026. Nilai yang bergantung tanggal (kehadiran 30 hari, kunjungan, pertumbuhan) berlaku untuk tanggal tersebut.',
       'Sumber acuan berubah dari screenshot 5 Nov ke konteks dan basis data 10 Nov.', 'Data_Acuan A2')

# --- Pertanyaan ----------------------------------------------------------------
change('Pertanyaan', 'C25', 'Teks', 'Acuan sekarang "Tidak ada" (bukan nama), jadi dinilai sebagai teks.', 'Q21')
change('Pertanyaan', 'G25', 'Jawaban benar menyatakan tidak ada jemaat yang memenuhi kriteria, tanpa mengarang nama.', 'Catatan menyesuaikan acuan baru.', 'Q21')

change('Pertanyaan', 'D26', 'Berapa minimal catatan tidak hadir agar jemaat direkomendasikan untuk dikunjungi?',
       'Pertanyaan lama ("berapa kali jemaat itu tidak hadir") tidak bermakna karena tidak ada jemaat yang direkomendasikan. Padanan tetap kategori Kunjungan dan jenis Angka.', 'Q22')
change('Pertanyaan', 'E26', '=Data_Acuan!B40', 'Acuan mengikuti pertanyaan pengganti (INACTIVE_ABSENCE_SESSIONS).', 'Q22')

change('Pertanyaan', 'D27', 'Dalam berapa hari terakhir ketidakhadiran dihitung untuk rekomendasi kunjungan?',
       'Pertanyaan lama ("kapan absensi terakhir") tidak bermakna karena tidak ada jemaat yang direkomendasikan. Padanan tetap kategori Kunjungan.', 'Q23')
change('Pertanyaan', 'C27', 'Angka', 'Pertanyaan pengganti meminta angka.', 'Q23')
change('Pertanyaan', 'E27', '=Data_Acuan!B41', 'Acuan mengikuti pertanyaan pengganti (INACTIVE_WINDOW_DAYS).', 'Q23')

change('Pertanyaan', 'G33', 'Sumber: konteks rules.schedule dan kode MemberProgressionService (tidak ada penurunan status).',
       'Teks aturan tidak lagi tampil sebagai halaman terpisah; acuan diambil dari konteks dan kode.', 'Q29')
change('Pertanyaan', 'G34', 'Sumber: routes/console.php (dailyAt 02:00) dan konteks rules.schedule.',
       'Teks aturan tidak lagi tampil sebagai halaman terpisah; acuan diambil dari kode.', 'Q30')

users = lookup['users']
q37 = f'{len(users)} akun bernama Super Admin: ' + '; '.join(
    f"{u['name']} ({u['email']}, {'peran ' + ', '.join(u['roles']) if u['roles'] else 'tanpa peran'})" for u in users)
change('Pertanyaan', 'E41', q37, 'Diisi dari hasil pencarian pengguna pada konteks Super Admin (person_lookup.users).', 'Q37')
pages = ctx['accessible_pages']
q39 = ', '.join(p['name'] for p in pages) + f' ({len(pages)} halaman)'
change('Pertanyaan', 'E43', q39, 'Diisi dari ChurchInsightsService::accessFor() untuk akun Super Admin (accessible_pages).', 'Q39')

# --- Sheet Perubahan ----------------------------------------------------------
if 'Perubahan' in wb.sheetnames:
    del wb['Perubahan']
ws = wb.create_sheet('Perubahan')
ws.append(['ID', 'Sel', 'Nilai lama', 'Nilai baru', 'Alasan'])
header = PatternFill('solid', fgColor='FF1E3A8A')
for c in ws[1]:
    c.fill = header
    c.font = Font(bold=True, color='FFFFFFFF')
for row in changes:
    ws.append(list(row))
for col, width in zip('ABCDE', (22, 20, 50, 60, 70)):
    ws.column_dimensions[col].width = width
for row in ws.iter_rows(min_row=2):
    for c in row:
        c.alignment = Alignment(wrap_text=True, vertical='top')

wb.save(DST)
for row in changes:
    print(' | '.join(row))
print('total perubahan:', len(changes))
