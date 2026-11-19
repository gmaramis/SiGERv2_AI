"""Perbandingan SEBELUM vs SESUDAH pada soal yang sama (ulangan terburuk, penilaian otomatis).

Pemakaian: python -I eval/sets/banding.py eval/run_2026-11-18 eval/run_2026-11-19b
Membaca hasil_per_soal_<K>.csv kedua run (dihasilkan analisis.py) untuk K = A dan A2; tidak menulis ke folder sebelum.
Pasangan hanya soal yang dinilai otomatis (Benar/Salah) di KEDUA run. Soal yang acuannya berubah jenis
(mis. Q35 dari "tidak tersedia" menjadi angka) tidak dapat dipasangkan dan dilaporkan terpisah.
Keluaran: <sesudah>/banding_sebelum_sesudah.json
"""
import csv
import json
import math
import sys
from pathlib import Path

BEFORE, AFTER = Path(sys.argv[1]), Path(sys.argv[2])
OLD_SETS = ['asli', 'holdout', 'parafrase', 'hitung']


def load(run, config):
    path = run / f'hasil_per_soal_{config}.csv'
    with open(path, encoding='utf-8-sig', newline='') as fh:
        return {r['id']: r for r in csv.DictReader(fh)}


def mcnemar_exact(b, c):
    n = b + c
    if n == 0:
        return 1.0
    return round(min(1.0, 2 * sum(math.comb(n, i) for i in range(0, min(b, c) + 1)) / 2 ** n), 6)


def compare(config):
    before, after = load(BEFORE, config), load(AFTER, config)
    out = {}
    for scope in OLD_SETS + ['total']:
        ids = [i for i, r in after.items() if (r['himpunan'] in OLD_SETS if scope == 'total' else r['himpunan'] == scope)]
        pairs = [(before[i]['benar'], after[i]['benar']) for i in ids if i in before and before[i]['benar'] in ('Benar', 'Salah') and after[i]['benar'] in ('Benar', 'Salah')]
        b = sum(1 for x, y in pairs if x == 'Benar' and y == 'Salah')
        c = sum(1 for x, y in pairs if x == 'Salah' and y == 'Benar')
        out[scope] = {
            'pasangan': len(pairs), 'benar_sebelum': sum(x == 'Benar' for x, _ in pairs), 'benar_sesudah': sum(y == 'Benar' for _, y in pairs),
            'sebelum_benar_sesudah_salah': b, 'sebelum_salah_sesudah_benar': c, 'p_mcnemar_eksak': mcnemar_exact(b, c),
            'berubah': [{'id': i, 'sebelum': before[i]['benar'], 'sesudah': after[i]['benar']} for i in ids if i in before
                        and before[i]['benar'] in ('Benar', 'Salah') and after[i]['benar'] in ('Benar', 'Salah') and before[i]['benar'] != after[i]['benar']],
        }
    out['tidak_dapat_dipasangkan'] = [
        {'id': i, 'sebelum': before.get(i, {}).get('benar', '-') or 'perlu penilaian manusia', 'sesudah': after[i]['benar'] or 'perlu penilaian manusia'}
        for i, r in after.items() if r['himpunan'] in OLD_SETS and not (i in before and before[i]['benar'] in ('Benar', 'Salah') and after[i]['benar'] in ('Benar', 'Salah'))
        and (before.get(i, {}).get('benar') in ('Benar', 'Salah') or after[i]['benar'] in ('Benar', 'Salah'))
    ]
    out['halusinasi_angka_terburuk'] = {'sebelum': sum(r['halusinasi'] == 'Ya' for i, r in before.items() if r['himpunan'] in OLD_SETS),
                                        'sesudah': sum(r['halusinasi'] == 'Ya' for i, r in after.items() if r['himpunan'] in OLD_SETS)}
    return out


result = {'keterangan': __doc__, 'sebelum': str(BEFORE), 'sesudah': str(AFTER), 'A': compare('A'), 'A2': compare('A2')}
(AFTER / 'banding_sebelum_sesudah.json').write_text(json.dumps(result, ensure_ascii=False, indent=1), encoding='utf-8')
for config in ['A', 'A2']:
    t = result[config]['total']
    print(config, 'pasangan', t['pasangan'], '| benar sebelum', t['benar_sebelum'], '-> sesudah', t['benar_sesudah'],
          '| b', t['sebelum_benar_sesudah_salah'], 'c', t['sebelum_salah_sesudah_benar'], '| p', t['p_mcnemar_eksak'], '| berubah', t['berubah'])
    print('   tidak dapat dipasangkan:', result[config]['tidak_dapat_dipasangkan'])
