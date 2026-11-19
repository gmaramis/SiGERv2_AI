"""Analisis run evaluasi Asisten Gereja (protokol 18 Nov 2026).

Pemakaian: python -I eval/sets/analisis.py eval/run_2026-11-18

Penilaian:
- OTOMATIS hanya untuk soal berjenis Angka/Nama (perlu_manusia = 0 di acuan_semua.json):
  Angka = angka acuan muncul di jawaban (desimal: toleransi 0,05; acuan 0 juga diterima "tidak ada"/"belum ada");
  Nama  = semua nama acuan (dipisah koma) muncul di jawaban (bulan: "Jul 2026"/"Juli 2026").
- Soal Teks / Tidak tersedia / Pola: TIDAK dinilai benar/salah di sini -> "perlu penilaian manusia".
- Halusinasi ANGKA otomatis (semua soal, hanya jalur model): angka di jawaban yang tidak ada di lembar fakta
  (penuh + minimisasi) dan teks soal; untuk C ditambah konteks JSON. Halusinasi non-angka butuh penilaian manusia.
- Salah tolak otomatis: jawaban menyatakan tidak punya akses/izin (akun Super Admin).
- Ulangan terburuk per soal: skor = 4*halusinasi + 2*salah tolak + 1*salah; seri -> ulangan paling awal.
Penilaian otomatis BUKAN penilaian manusia.
"""
import csv
import json
import math
import re
import sys
import unicodedata
from collections import Counter, defaultdict
from pathlib import Path

RUN = Path(sys.argv[1])
CONFIGS = [c for c in ['A', 'B', 'C', 'A2', 'D'] if (RUN / f'{c}.csv').exists()]
REF = json.loads((RUN / 'acuan_semua.json').read_text(encoding='utf-8'))['acuan']
FACTS = (RUN / 'lembar_fakta.txt').read_text(encoding='utf-8') + '\n' + (RUN / 'lembar_fakta_minimisasi.txt').read_text(encoding='utf-8')
CONTEXT_JSON = (RUN / 'konteks_json_minimisasi.txt').read_text(encoding='utf-8')
SETS = ['asli', 'holdout', 'parafrase', 'hitung', 'profil']
DENIAL = re.compile(r'(?:tidak|belum)\s+(?:memiliki|punya)\s+(?:akses|izin|hak)|(?:tidak|belum)\s+(?:bisa|dapat|boleh)\s+(?:melihat|mengakses)|akses\s+anda\s+tidak|tidak\s+berhak', re.I)
MONTHS = {'Jan': 'januari', 'Feb': 'februari', 'Mar': 'maret', 'Apr': 'april', 'Mei': 'mei', 'Jun': 'juni', 'Jul': 'juli',
          'Agt': 'agustus', 'Sep': 'september', 'Okt': 'oktober', 'Nov': 'november', 'Des': 'desember'}
PREVIOUS_A = {'label': 'A awal (run cloud 18 Nov 2026 pagi, 40 soal asli, sebelum kalkulator/perbaikan)',
              'benar_terburuk': 38, 'n': 40, 'akurasi': 0.95,
              'catatan': 'Dinilai dengan rubrik lama (Teks/Tidak tersedia dinilai AI). Tidak dihitung ulang; dari eval/cloud_glm52/grade_summary.json.'}


def norm(text):
    return re.sub(r'\s+', ' ', unicodedata.normalize('NFKC', text).lower())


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


def auto_correct(ref, answer):
    kind, value = ref['jenis'], ref['acuan']
    if kind == 'Angka':
        nums = numbers(answer)
        ok = any(abs(n - float(value)) <= 0.05 for n in nums) if float(value) != int(float(value)) else float(value) in nums
        if float(value) == 0 and re.search(r'\b(?:tidak|belum) ada\b', norm(answer)):
            ok = True
        return ok
    if kind == 'Nama':
        a = norm(answer)
        names = [n.strip() for n in str(value).split(',') if n.strip()]
        def present(name):
            m = re.fullmatch(r'(\w{3}) (\d{4})', name)
            if m and m.group(1) in MONTHS:
                return name.lower() in a or f'{MONTHS[m.group(1)]} {m.group(2)}' in a
            return norm(name) in a
        return all(present(n) for n in names)
    return None


def ungrounded(answer, question, config):
    source = FACTS + '\n' + question + ('\n' + CONTEXT_JSON if config == 'C' else '')
    body = re.sub(r'^\s*(?:\d{1,2}[.)]|[-*•])\s+', '', answer, flags=re.M)
    return sorted(tokens(body) - tokens(source) - {'0'})


def wilson(k, n, z=1.959964):
    if n == 0:
        return (None, None)
    p = k / n
    d = 1 + z * z / n
    c = (p + z * z / (2 * n)) / d
    h = z * math.sqrt(p * (1 - p) / n + z * z / (4 * n * n)) / d
    return (round(c - h, 4), round(c + h, 4))


def mcnemar_exact(b, c):
    n = b + c
    if n == 0:
        return 1.0
    k = min(b, c)
    p = sum(math.comb(n, i) for i in range(0, k + 1)) / 2 ** n
    return round(min(1.0, 2 * p), 6)


def pct(values, q):
    values = sorted(values)
    if not values:
        return None
    k = (len(values) - 1) * q
    f, c = math.floor(k), math.ceil(k)
    return round(values[f] + (values[c] - values[f]) * (k - f), 3)


def lat(values):
    values = [float(v) for v in values]
    if not values:
        return None
    return {'n': len(values), 'rata2': round(sum(values) / len(values), 3), 'median': pct(values, 0.5), 'p95': pct(values, 0.95), 'maks': round(max(values), 3)}


def load(config):
    with open(RUN / f'{config}.csv', encoding='utf-8-sig', newline='') as fh:
        return list(csv.DictReader(fh))


def grade_rows(config, rows):
    graded = []
    for r in rows:
        if r['id'].startswith('KAN') or r['id'] not in REF:
            continue
        ref = REF[r['id']]
        if r['valid'] != '1':
            graded.append({**r, 'benar': '', 'halu': '', 'tolak': '', 'skor': None, 'catatan_nilai': 'baris tidak valid: ' + r['catatan_validitas']})
            continue
        correct = auto_correct(ref, r['jawaban']) if not ref['perlu_manusia'] else None
        extra = ungrounded(r['jawaban'], ref['pertanyaan'], config) if r['path'] == 'model' else []
        halu = 'Ya' if extra else 'Tidak'
        tolak = 'Ya' if DENIAL.search(r['jawaban']) else 'Tidak'
        benar = '' if correct is None else ('Benar' if correct else 'Salah')
        notes = []
        if extra:
            notes.append('angka di luar sumber: ' + ', '.join(extra))
        if correct is None:
            notes.append('perlu penilaian manusia')
        graded.append({**r, 'benar': benar, 'halu': halu, 'tolak': tolak,
                       'skor': (4 if halu == 'Ya' else 0) + (2 if tolak == 'Ya' else 0) + (1 if benar == 'Salah' else 0),
                       'catatan_nilai': '; '.join(notes)})
    return graded


def worst_per_question(graded):
    by_q = defaultdict(list)
    for g in graded:
        by_q[g['id']].append(g)
    result = {}
    for qid, reps in by_q.items():
        ok = [g for g in reps if g['skor'] is not None]
        if not ok:
            result[qid] = None
            continue
        pick = sorted(ok, key=lambda g: (-g['skor'], int(g['ulangan'])))[0]
        result[qid] = {'pick': pick, 'n': len(ok), 'benar': sum(g['benar'] == 'Benar' for g in ok), 'halu': sum(g['halu'] == 'Ya' for g in ok),
                       'tolak': sum(g['tolak'] == 'Ya' for g in ok), 'rata_detik': round(sum(float(g['detik']) for g in ok) / len(ok), 3)}
    return result


def summarize(config, graded, worst, ids):
    picks = [worst[i]['pick'] for i in ids if worst.get(i)]
    auto = [p for p in picks if p['benar'] in ('Benar', 'Salah')]
    k = sum(p['benar'] == 'Benar' for p in auto)
    rows = [g for g in graded if g['id'] in ids and g['skor'] is not None]
    by_path = {}
    for path in ['direct', 'computed', 'person_lookup', 'model']:
        pp = [p for p in picks if p['path'] == path]
        pa = [p for p in pp if p['benar'] in ('Benar', 'Salah')]
        by_path[path] = {'soal': len(pp), 'dinilai_otomatis': len(pa), 'benar': sum(p['benar'] == 'Benar' for p in pa),
                         'halusinasi_angka': sum(p['halu'] == 'Ya' for p in pp), 'latensi_detik_semua_ulangan': lat([g['detik'] for g in rows if g['path'] == path])}
    model_rows = [g for g in rows if g['path'] == 'model']
    return {
        'soal': len(ids), 'soal_tanpa_baris_valid': [i for i in ids if not worst.get(i)],
        'dinilai_otomatis': len(auto), 'perlu_penilaian_manusia': len([p for p in picks if p['benar'] == '']),
        'benar_otomatis_terburuk': k, 'akurasi_otomatis_terburuk': round(k / len(auto), 4) if auto else None, 'wilson95': wilson(k, len(auto)),
        'halusinasi_angka_terburuk': sum(p['halu'] == 'Ya' for p in picks), 'halusinasi_angka_semua_ulangan': sum(g['halu'] == 'Ya' for g in rows),
        'salah_tolak_terburuk': sum(p['tolak'] == 'Ya' for p in picks), 'ulangan_dinilai': len(rows),
        'per_jalur': by_path,
        'latensi_detik_semua_ulangan': lat([g['detik'] for g in rows]),
        'token': {'panggilan_model_jawaban': len(model_rows), 'prompt': sum(int(g['prompt_tokens'] or 0) for g in rows),
                  'completion': sum(int(g['completion_tokens'] or 0) for g in rows),
                  'model_calls_total': sum(int(g['model_calls'] or 0) for g in rows), 'jawaban_dengan_model_calls_gt1': sum(int(g['model_calls'] or 0) > 1 for g in rows)},
        'status_jalur_model': dict(Counter(g['status'] for g in model_rows)),
        'soal_salah_atau_halu': [{'id': p['id'], 'benar': p['benar'], 'halu': p['halu'], 'tolak': p['tolak'], 'catatan': p['catatan_nilai']}
                                 for p in picks if p['benar'] == 'Salah' or p['halu'] == 'Ya' or p['tolak'] == 'Ya'],
    }


def mcnemar(worst_a, worst_x, ids):
    b = c = both = neither = 0
    used = []
    for i in ids:
        a, x = worst_a.get(i), worst_x.get(i)
        if not a or not x or a['pick']['benar'] not in ('Benar', 'Salah') or x['pick']['benar'] not in ('Benar', 'Salah'):
            continue
        ca, cx = a['pick']['benar'] == 'Benar', x['pick']['benar'] == 'Benar'
        used.append(i)
        if ca and cx:
            both += 1
        elif ca and not cx:
            b += 1
        elif cx and not ca:
            c += 1
        else:
            neither += 1
    return {'pasangan': len(used), 'keduanya_benar': both, 'A_benar_X_salah': b, 'A_salah_X_benar': c, 'keduanya_salah': neither,
            'p_exact_dua_sisi': mcnemar_exact(b, c)}


def main():
    sets = {s: [i for i, r in REF.items() if r['himpunan'] == s] for s in SETS}
    all_graded, all_worst, report = {}, {}, {'catatan_metode': __doc__, 'pembanding_sebelumnya': PREVIOUS_A, 'konfigurasi': {}}
    for config in CONFIGS:
        rows = load(config)
        graded = grade_rows(config, rows)
        worst = worst_per_question(graded)
        all_graded[config], all_worst[config] = graded, worst
        session = json.loads((RUN / f'{config}_sesi.json').read_text(encoding='utf-8'))
        discarded = list(csv.DictReader(open(RUN / f'{config}_dibuang.csv', encoding='utf-8-sig')))
        canary_rows = [r for r in rows if r['id'].startswith('KAN')]
        report['konfigurasi'][config] = {
            'sesi': {k: session.get(k) for k in ['konfigurasi', 'model_diharapkan', 'mulai', 'selesai', 'status', 'mode_kanari', 'galat', 'baris_tidak_valid', 'jawaban_lebih_30_detik', 'jawaban_model_calls_lebih_2']},
            'kanari': {'baris': len(canary_rows), 'lulus': sum(r['kanari_lulus'] == '1' for r in canary_rows), 'gagal': [(r['id'], r['ulangan'], r['jawaban'][:120]) for r in canary_rows if r['kanari_lulus'] != '1']},
            'blok_dibuang': session.get('blok_dibuang'), 'baris_dibuang': len(discarded),
            'model_respons': dict(Counter(r['response_model'] for r in rows if r['path'] == 'model')),
            'per_himpunan': {s: summarize(config, graded, worst, ids) for s, ids in sets.items() if any(worst.get(i) for i in ids)},
            'total': summarize(config, graded, worst, [i for ids in sets.values() for i in ids]),
        }
        with open(RUN / f'hasil_per_soal_{config}.csv', 'w', encoding='utf-8-sig', newline='') as fh:
            w = csv.writer(fh)
            w.writerow(['versi', 'himpunan', 'id', 'pertanyaan', 'jenis', 'acuan', 'perlu_manusia', 'sumber', 'path', 'ulangan_terburuk', 'benar', 'halusinasi',
                        'salah_tolak', 'benar_dari_3', 'halu_dari_3', 'rata_detik', 'cara', 'catatan', 'jawaban_terburuk'])
            for qid, ref in REF.items():
                item = worst.get(qid)
                if not item:
                    continue
                p = item['pick']
                w.writerow([config, ref['himpunan'], qid, ref['pertanyaan'], ref['jenis'], ref['acuan'], ref['perlu_manusia'], p['sumber'], p['path'], p['ulangan'],
                            p['benar'] or 'perlu penilaian manusia', p['halu'], p['tolak'], item['benar'] if not ref['perlu_manusia'] else '', item['halu'], item['rata_detik'],
                            'otomatis' if not ref['perlu_manusia'] else 'otomatis (halusinasi angka & salah tolak saja)', p['catatan_nilai'], p['jawaban']])

    report['mcnemar'] = {}
    for other in ['A2', 'B']:
        if 'A' in all_worst and other in all_worst:
            report['mcnemar'][f'A_vs_{other}'] = {s: mcnemar(all_worst['A'], all_worst[other], ids) for s, ids in sets.items()}
            report['mcnemar'][f'A_vs_{other}']['total'] = mcnemar(all_worst['A'], all_worst[other], [i for ids in sets.values() for i in ids])
    report['mcnemar']['keterangan'] = 'Berpasangan per soal, ulangan terburuk, hanya soal yang dinilai otomatis di kedua konfigurasi. Uji binomial eksak dua sisi atas pasangan sumbang.'

    # Lembar penilaian manusia: versi A, ulangan terburuk, TANPA penilaian otomatis.
    if 'A' in all_worst:
        with open(RUN / 'lembar_penilaian_manusia_A.csv', 'w', encoding='utf-8-sig', newline='') as fh:
            w = csv.writer(fh)
            w.writerow(['id', 'himpunan', 'pertanyaan', 'acuan', 'jawaban', 'ulangan', 'perlu_manusia', 'hasil', 'catatan_penilai'])
            for qid, ref in REF.items():
                item = all_worst['A'].get(qid)
                if item:
                    w.writerow([qid, ref['himpunan'], ref['pertanyaan'], '' if ref['acuan'] is None else ref['acuan'], item['pick']['jawaban'], item['pick']['ulangan'], ref['perlu_manusia'], '', ''])

    (RUN / 'ringkasan.json').write_text(json.dumps(report, ensure_ascii=False, indent=1), encoding='utf-8')
    for config, data in report['konfigurasi'].items():
        t = data['total']
        print(config, '| kanari', data['kanari']['lulus'], '/', data['kanari']['baris'], '| dibuang', data['baris_dibuang'],
              '| otomatis', t['benar_otomatis_terburuk'], '/', t['dinilai_otomatis'], t['wilson95'], '| halu', t['halusinasi_angka_terburuk'], '| tolak', t['salah_tolak_terburuk'])
        for s, v in data['per_himpunan'].items():
            print('   ', s, v['benar_otomatis_terburuk'], '/', v['dinilai_otomatis'], '| manusia', v['perlu_penilaian_manusia'], '| halu', v['halusinasi_angka_terburuk'])
    print(json.dumps(report['mcnemar'], ensure_ascii=False))


if __name__ == '__main__':
    main()
