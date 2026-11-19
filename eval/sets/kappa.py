"""Kappa Cohen untuk dua penilai manusia.

Pemakaian: python -I eval/sets/kappa.py penilai1.csv penilai2.csv
Setiap CSV minimal berkolom: id, hasil (mis. Benar/Salah, atau kategori lain). Baris dengan hasil kosong diabaikan.
Hanya id yang dinilai kedua penilai yang dihitung.
"""
import csv
import sys
from collections import Counter


def read(path):
    with open(path, encoding='utf-8-sig', newline='') as fh:
        return {r['id'].strip(): r['hasil'].strip() for r in csv.DictReader(fh) if r.get('hasil', '').strip()}


def main():
    a, b = read(sys.argv[1]), read(sys.argv[2])
    ids = sorted(set(a) & set(b))
    if not ids:
        sys.exit('Tidak ada id yang dinilai kedua penilai.')
    labels = sorted({a[i] for i in ids} | {b[i] for i in ids})
    n = len(ids)
    po = sum(a[i] == b[i] for i in ids) / n
    ca, cb = Counter(a[i] for i in ids), Counter(b[i] for i in ids)
    pe = sum(ca[l] * cb[l] for l in labels) / (n * n)
    kappa = 1.0 if pe == 1 else (po - pe) / (1 - pe)
    print(f'id dinilai keduanya: {n} (penilai 1: {len(a)}, penilai 2: {len(b)})')
    print(f'kesepakatan teramati: {po:.4f}; kesepakatan harapan: {pe:.4f}; kappa Cohen: {kappa:.4f}')
    print('matriks (baris = penilai 1, kolom = penilai 2):')
    print('\t' + '\t'.join(labels))
    for la in labels:
        print(la + '\t' + '\t'.join(str(sum(1 for i in ids if a[i] == la and b[i] == lb)) for lb in labels))
    print('tidak sepakat:', ', '.join(i for i in ids if a[i] != b[i]) or '-')


if __name__ == '__main__':
    main()
