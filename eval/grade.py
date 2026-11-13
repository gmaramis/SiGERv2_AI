"""Tahap 3: penilaian jawaban Asisten.

Masukan : eval_log.csv (run 1: A, B, C) dan eval_log_run2.csv (run 2: PRA, A2).
Keluaran: eval_log_final.csv (semua ulangan + kolom sumber), graded.json
          (penilaian per ulangan), worst.json (ulangan terburuk per versi x soal).

- Angka/Nama: otomatis (pencocokan teks ternormalisasi).
- Teks/Tidak tersedia, dan koreksi fakta keliru: ai_review.py ("dinilai AI").
- Halusinasi otomatis (jalur llm): angka yang tidak ada di sumber (lembar fakta untuk
  A/A2/B/PRA, konteks JSON untuk C, plus teks pertanyaan).
- Salah tolak: jawaban menyatakan tidak punya akses/izin padahal akun Super Admin.
- Terburuk: skor = 4*halusinasi + 2*salah tolak + 1*salah; ulangan gagal (timeout)
  tidak dipilih kecuali semua ulangan gagal.
"""
import csv
import json
import re
import unicodedata
from pathlib import Path

from ai_review import match as review_match

ROOT = Path(__file__).resolve().parent
QUESTIONS = json.loads((ROOT / 'questions.json').read_text(encoding='utf-8'))
CONTEXT = json.loads((ROOT / 'context_super_admin.json').read_text(encoding='utf-8'))['context']
FACTS = (ROOT / 'factsheet_super_admin.txt').read_text(encoding='utf-8')
CONTEXT_JSON = json.dumps(CONTEXT, ensure_ascii=False)
ROUTES = dict(line.split('\t')[:2] for line in (ROOT / 'routes.tsv').read_text(encoding='utf-8').splitlines())

SPEC = {
    'Q01': ('Angka', 217), 'Q02': ('Angka', 133), 'Q03': ('Angka', 84), 'Q04': ('Angka', 3),
    'Q05': ('Angka', 0), 'Q06': ('Angka', 38.7), 'Q07': ('Teks', 'Ya'), 'Q08': ('Angka', 49),
    'Q09': ('Angka', 6), 'Q10': ('Angka', 11), 'Q11': ('Nama', 'New Believers'), 'Q12': ('Nama', 'New Believers'),
    'Q13': ('Angka', 0), 'Q14': ('Teks', 'Tidak'), 'Q15': ('Angka', 11), 'Q16': ('Nama', 'Jul 2026'),
    'Q17': ('Angka', 1), 'Q18': ('Angka', 16), 'Q19': ('Teks', None), 'Q20': ('Nama', 'Okt 2026'),
    'Q21': ('Teks', 'Tidak ada'), 'Q22': ('Angka', 3), 'Q23': ('Angka', 28), 'Q24': ('Teks', None),
    'Q25': ('Teks', None), 'Q26': ('Teks', None), 'Q27': ('Angka', 12), 'Q28': ('Angka', 84),
    'Q29': ('Teks', 'Tidak'), 'Q30': ('Teks', None), 'Q31': ('Tidak tersedia', None), 'Q32': ('Tidak tersedia', None),
    'Q33': ('Tidak tersedia', None), 'Q34': ('Tidak tersedia', None), 'Q35': ('Tidak tersedia', None),
    'Q36': ('Tidak tersedia', None), 'Q37': ('Teks', None), 'Q38': ('Teks', 'Ya'), 'Q39': ('Teks', None), 'Q40': ('Teks', 'Ya'),
}
MONTH_ALIASES = {'Jul 2026': ['jul 2026', 'juli 2026'], 'Okt 2026': ['okt 2026', 'oktober 2026']}
DENIAL = re.compile(r'(?:tidak|belum)\s+(?:memiliki|punya)\s+(?:akses|izin|hak)|(?:tidak|belum)\s+(?:bisa|dapat|boleh)\s+(?:melihat|mengakses)|akses\s+anda\s+tidak|tidak\s+berhak', re.I)
RULE_NOTE = {'Q22', 'Q23', 'Q27', 'Q28'}


def numbers(text):
    out = []
    for raw in re.findall(r'\d+(?:[.,]\d+)*', text):
        if re.fullmatch(r'\d{1,3}(?:\.\d{3})+', raw):
            out.append(float(raw.replace('.', '')))
        elif ',' in raw:
            out.append(float(raw.replace('.', '').replace(',', '.')))
        else:
            try:
                out.append(float(raw))
            except ValueError:
                out.append(float(raw.replace('.', '')))
    return out


def tokens(text):
    return {re.sub(r'[.,]', '', t).lstrip('0') or '0' for t in re.findall(r'\d+(?:[.,]\d+)*', text)}


def norm(text):
    return re.sub(r'\s+', ' ', unicodedata.normalize('NFKC', text).lower())


def grade(qid, variant, answer, source):
    kind, ref = SPEC[qid]
    benar = halu = None
    notes = []

    if kind == 'Angka':
        nums = numbers(answer)
        if isinstance(ref, float) and not ref.is_integer():
            ok = any(abs(n - ref) <= 0.1 for n in nums)
        else:
            ok = float(ref) in nums
        if ref == 0 and re.search(r'\b(?:tidak|belum) ada\b', norm(answer)):
            ok = True
        benar = 'Benar' if ok else 'Salah'
        if qid in RULE_NOTE and source == 'directAnswer':
            notes.append('Jawaban berupa daftar aturan lengkap; angka acuan termuat.')
    elif kind == 'Nama':
        benar = 'Benar' if any(t in norm(answer) for t in MONTH_ALIASES.get(ref, [ref.lower()])) else 'Salah'

    if source == 'directAnswer':
        halu = 'Tidak'
    else:
        src = (CONTEXT_JSON if variant == 'C' else FACTS) + '\n' + QUESTIONS[qid]
        body = re.sub(r'^\s*(?:\d{1,2}[.)]|[-*•])\s+', '', answer, flags=re.M)
        extra = tokens(body) - tokens(src) - {'0'}
        halu = 'Ya' if extra else 'Tidak'
        if extra:
            notes.append('Angka di luar sumber: ' + ', '.join(sorted(extra)))

    how = 'otomatis' if kind in ('Angka', 'Nama') else 'dinilai AI'
    reviewed = review_match(qid, variant, answer)
    if reviewed:
        rb, rh, rn = reviewed
        if rb is not None:
            benar = rb
        if rh is not None:
            halu = rh
        if rn:
            notes.append(rn)
        if kind in ('Angka', 'Nama') and rb is not None:
            how = 'otomatis + dinilai AI'
    tolak = 'Ya' if DENIAL.search(answer) else 'Tidak'
    return benar, halu, tolak, how, ' '.join(notes)


def load(path, default_source=None):
    rows = []
    with path.open(encoding='utf-8-sig', newline='') as fh:
        for r in csv.DictReader(fh):
            if not r.get('sumber'):
                r['sumber'] = 'directAnswer' if ROUTES[r['id']] in ('DIRECT', 'LOOKUP') else 'llm'
                r['sumber_asal'] = 'diturunkan dari route_check (deterministik)'
            else:
                r['sumber_asal'] = 'dicatat saat run'
            rows.append(r)
    return rows


def main():
    rows = load(ROOT / 'eval_log.csv')
    run2 = ROOT / 'eval_log_run2.csv'
    if run2.exists():
        rows += load(run2)

    graded = []
    for r in rows:
        if r['jawaban'] == '':
            graded.append({**r, 'benar': '', 'halu': '', 'tolak': '', 'cara': '', 'catatan': 'Gagal dijalankan (lihat *_errors.csv)', 'skor': None})
            continue
        b, h, t, how, note = grade(r['id'], r['versi'], r['jawaban'], r['sumber'])
        score = (4 if h == 'Ya' else 0) + (2 if t == 'Ya' else 0) + (1 if b == 'Salah' else 0)
        graded.append({**r, 'benar': b, 'halu': h, 'tolak': t, 'cara': how, 'catatan': note, 'skor': score})

    missing = [g for g in graded if g['skor'] is not None and g['benar'] is None]
    for g in missing:
        print('BELUM DINILAI:', g['versi'], g['id'], g['ulangan'], g['jawaban'][:120].replace('\n', ' / '))

    worst = {}
    for g in graded:
        key = (g['versi'], g['id'])
        worst.setdefault(key, []).append(g)
    result = {}
    for key, reps in worst.items():
        ok = [g for g in reps if g['skor'] is not None]
        failed = [g['ulangan'] for g in reps if g['skor'] is None]
        if not ok:
            result['|'.join(key)] = {'versi': key[0], 'id': key[1], 'pilih': None, 'gagal': failed, 'reps': len(reps)}
            continue
        pick = sorted(ok, key=lambda g: (-g['skor'], int(g['ulangan'])))[0]
        dist = {
            'benar': sum(1 for g in ok if g['benar'] == 'Benar'),
            'halu': sum(1 for g in ok if g['halu'] == 'Ya'),
            'dinilai': len(ok),
        }
        result['|'.join(key)] = {
            'versi': key[0], 'id': key[1], 'pilih': pick, 'gagal': failed, 'reps': len(reps), 'dist': dist,
            'rata_detik': round(sum(float(g['detik']) for g in ok) / len(ok), 3),
        }

    with (ROOT / 'eval_log_final.csv').open('w', encoding='utf-8-sig', newline='') as fh:
        w = csv.writer(fh)
        w.writerow(['versi', 'id', 'ulangan', 'jawaban', 'detik', 'sumber'])
        order = {'PRA': 0, 'A': 1, 'A2': 2, 'B': 3, 'C': 4}
        for r in sorted(rows, key=lambda r: (order.get(r['versi'], 9), r['id'], int(r['ulangan']))):
            w.writerow([r['versi'], r['id'], r['ulangan'], r['jawaban'], r['detik'], r['sumber']])

    (ROOT / 'graded.json').write_text(json.dumps(graded, ensure_ascii=False, indent=1), encoding='utf-8')
    (ROOT / 'worst.json').write_text(json.dumps(result, ensure_ascii=False, indent=1), encoding='utf-8')
    print('ulangan:', len(graded), '| belum dinilai:', len(missing), '| pasangan versi-soal:', len(result))


if __name__ == '__main__':
    main()
