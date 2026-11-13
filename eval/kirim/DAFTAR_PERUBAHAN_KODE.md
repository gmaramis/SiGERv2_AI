# Daftar perubahan kode Asisten Gereja (SIGER KAIROS)

Berkas terlampir: `OllamaAssistantService.php` dan `ChurchInsightsService.php` versi terbaru
(sesudah pengujian; semua flag pengujian sementara sudah dihapus).
Branch kerja: `eval-asisten`. Struktur basis data tidak diubah.

## 1. Perbedaan dengan versi yang Anda pegang (versi lama)

| Bagian | Versi lama | Versi sekarang |
|---|---|---|
| Alur jawaban | Semua pertanyaan dikirim ke model | `directAnswer()`: pertanyaan umum dijawab langsung dari basis data; sisanya ke model |
| Konteks ke model | JSON mentah | Lembar fakta berbahasa Indonesia (`Assistant\FactSheet`) |
| Pencarian | `member_lookup` / `user_lookup` | `person_lookup` (jemaat + akun), dijawab langsung tanpa model |
| Parameter model | temperature 0,1 | temperature 0, seed 7, `num_ctx` 8192, `num_predict` 600, timeout 45 s |
| Validator | `deniesAvailableAccess` + `correctAccessDenial` | Tetap ada + **pemeriksa angka** (`Assistant\AnswerGuard`): angka di jawaban model harus ada di lembar fakta; jika tidak, model diminta memperbaiki sekali, lalu jawaban ditolak |
| Halaman akses (`accessFor`) | 7 halaman | 9 halaman (+ Laporan kehadiran ibadah, Kegiatan) |
| Data konteks | anggota, absensi 30/90/180 hari, kelas, pertumbuhan 6 bulan, kunjungan | + tanggal hari ini, anggota aktif, absensi 7 hari / minggu ini / minggu lalu, orang berbeda 30 hari, pendatang baru, kegiatan 30 hari ke depan, ulang tahun 7 hari, `rules.schedule` |
| Periode waktu | hanya "N hari terakhir" | `Assistant\PeriodParser`: hari ini, kemarin, minggu ini/lalu/depan, bulan ini/lalu/depan, tahun ini/lalu, N hari/minggu/bulan terakhir (angka atau kata), nama bulan |
| Riwayat percakapan | tidak ada | 4 pesan terakhir dikirim ke model; pertanyaan lanjutan pendek ("kalau bulan lalu?") memakai topik sebelumnya |

## 2. Perbaikan selama pengujian (10 Nov 2026)

1. **Deteksi jalur jawaban-langsung dibuat umum** (`OllamaAssistantService::directAnswer`):
   - Pertanyaan jumlah jemaat dan kehadiran hanya dijawab langsung bila kalimatnya **hanya** berisi kata topik,
     periode, dan kata tanya umum (`onlyContains()` + `GENERIC_WORDS`, `MEMBER_WORDS`, `ATTENDANCE_WORDS`).
     Kualifikasi lain (kota, pekerjaan, kelompok, jenis ibadah, dsb.) diserahkan ke model.
   - Atribut yang tidak ada di ringkasan (baptis, jenis kelamin, usia, pekerjaan, persen, selisih, rata-rata, ...)
     dan pertanyaan tren ("bagaimana", "tren", "naik/turun") tidak dijawab jalur langsung.
   - Pertanyaan parameter aturan ("minimal", "dihitung", "jendela" + simpatisan/jemaat tetap/kunjungan/pendatang baru)
     dijawab dengan daftar aturan.
   - "Kelas ... terbanyak/paling" tanpa kata aktif/hadir tidak lagi dijawab dengan kelas paling aktif.
   - Sebelum perbaikan: Q34 (dibaptis) dan Q35 (laki-laki) dijawab dengan total anggota 217 (lihat sheet `Temuan_Awal`).
   - Uji generalisasi dengan 16 kalimat di luar 40 soal: sebelum perbaikan umum 6 dari 10 kalimat berkualifikasi salah rute;
     sesudahnya 10/10 ke model dan 6/6 kalimat sederhana tetap dijawab langsung.
2. **Bug regex**: karakter *backspace* (0x08) di pola `\bnewcomers?\b|\bpb\b` diperbaiki.
3. **"N bulan terakhir"** = N bulan kalender termasuk bulan berjalan (sama dengan panel "Pertumbuhan 6 bulan").
4. **Angka dalam kata** ("enam bulan terakhir") dikenali.
5. **UI**: panel "Aturan kenaikan status" dipulihkan di halaman Asisten Gereja (isi diambil dari `rules` konteks).

## 3. Kode khusus pengujian

- `app/Console/Commands/EvalAssistant.php` (`php artisan eval:assistant`) — tetap ada di branch, tidak dipakai aplikasi.
- Flag sementara `assistant.eval_variant` (A2, B, C, PRA) di `OllamaAssistantService` dan `config/assistant.php`
  **sudah dihapus** setelah run; kode kembali ke versi A.

## 4. Tes

Tes unit/feature ditambah untuk: jawaban langsung per periode, pertanyaan lanjutan, penolakan izin, pemeriksa angka,
regresi salah rute (termasuk 5 kalimat di luar 40 soal), pertanyaan parameter aturan, `PeriodParser`, `AnswerGuard`.
