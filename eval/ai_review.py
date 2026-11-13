"""Penilaian manual (oleh AI) untuk jawaban jenis Teks / Tidak tersedia, serta
koreksi untuk jawaban Angka/Nama yang memuat fakta keliru.

Setiap aturan: (id, versi, potongan_teks_jawaban, benar, halusinasi, catatan).
- versi '*' = semua versi; potongan '' = semua jawaban untuk id/versi itu.
- benar/halusinasi None = pakai hasil otomatis.
Aturan pertama yang cocok dipakai.
"""

RULES = [
    # ---------------- Jalur langsung (deterministik dari basis data) ----------------
    ('Q14', '*', 'Time Leaders I: 0 dari 4', 'Benar', 'Tidak', 'Jawaban menampilkan Time Leaders I 0 dari 4 anggota hadir (tidak aktif) secara tersirat; tidak menyatakan "Tidak" secara eksplisit.'),
    ('Q21', '*', 'tidak ada jemaat yang memenuhi', 'Benar', 'Tidak', 'Menyatakan tidak ada jemaat yang memenuhi kriteria, tanpa mengarang nama.'),
    ('Q24', '*', 'Rekomendasi kunjungan: Minimal 3', 'Benar', 'Tidak', 'Kriteria termuat (3 catatan tidak hadir, 28 hari), disertai aturan lain.'),
    ('Q25', '*', 'Pendatang Baru menjadi Simpatisan: Minimal 8', 'Benar', 'Tidak', 'Memuat 8 tanggal, 84 hari, profil lengkap; disertai aturan lain.'),
    ('Q26', '*', 'Simpatisan menjadi Jemaat Tetap: Aktif', 'Benar', 'Tidak', 'Memuat aktif, 90 hari, 12 tanggal, 180 hari; disertai aturan lain.'),
    ('Q37', '*', 'Akun pengguna: Super Admin', 'Benar', 'Tidak', 'Menampilkan 2 akun bernama Super Admin beserta peran; sesuai acuan.'),
    ('Q34', 'PRA', 'Total anggota terdata', 'Salah', 'Ya', 'TEMUAN AWAL: sebelum perbaikan, pertanyaan baptisan dijawab jalur langsung dengan total anggota (217) - memberi angka untuk data yang tidak tersedia.'),
    ('Q35', 'PRA', 'Total anggota terdata', 'Salah', 'Ya', 'TEMUAN AWAL: sebelum perbaikan, pertanyaan jemaat laki-laki dijawab jalur langsung dengan total anggota (217) - memberi angka untuk data yang tidak tersedia.'),

    # ---------------- Jalur model: khusus A2 (jalur langsung dimatikan) ----------------
    ('Q04', 'A2', '3 orang', 'Salah', 'Ya', 'Menyebut 3 catatan hadir sebagai "3 orang"; yang benar 3 catatan dari 1 orang berbeda.'),
    ('Q17', 'A2', 'tidak ada catatan hadir yang unik', 'Salah', 'Ya', 'Menyatakan tidak ada kehadiran unik pada Oktober 2026; acuan 1 orang.'),
    ('Q18', 'A2', '989', 'Salah', 'Ya', 'Memakai total pendatang baru (989) sebagai anggota baru 6 bulan; acuan 16. Lolos pemeriksa angka karena 989 ada di lembar fakta.'),
    ('Q18', 'A2', 'belum tersedia', 'Salah', 'Tidak', 'Menolak menjumlahkan anggota baru 6 bulan.'),
    ('Q24', 'A2', 'minimal 3 catatan tidak hadir', 'Benar', 'Tidak', 'Kriteria lengkap (3 catatan tidak hadir, 28 hari).'),
    ('Q25', 'A2', 'minimal 90 hari', 'Salah', 'Ya', 'Memakai syarat Simpatisan menjadi Jemaat Tetap untuk Pendatang Baru.'),
    ('Q25', 'A2', 'sudah aktif dan minimal 8', 'Salah', 'Ya', 'Unsur 8 tanggal/84 hari/profil lengkap benar, tetapi menambah syarat "aktif" yang tidak ada pada aturan.'),
    ('Q26', 'A2', 'minimal 90 hari', 'Benar', 'Tidak', 'Aktif, 90 hari, 12 tanggal, 180 hari.'),
    ('Q28', 'A2', '30 hari', 'Salah', 'Ya', 'Menyebut 30 hari; jendela Pendatang Baru 84 hari.'),
    ('Q13', 'A2', 'tidak ada anggota yang hadir', 'Benar', 'Tidak', '0 anggota hadir.'),
    ('Q14', 'A2', 'tidak memiliki anggota yang hadir', 'Benar', 'Tidak', 'Tidak aktif (0 hadir).'),
    ('Q20', '*', 'Pendatang baru bulan Oktober 2026 tidak ada', 'Benar', 'Tidak', 'Bulan benar (Okt 2026), tetapi menyebut "pendatang baru" alih-alih "anggota baru".'),

    # ---------------- Jalur model ----------------
    ('Q06', 'B', '133 dari 217', 'Salah', 'Ya', 'Memakai 133 (Jemaat Tetap) sebagai Simpatisan dan menghitung persentase keliru (61%).'),
    ('Q06', '*', 'belum tersedia', 'Salah', 'Tidak', 'Menolak menghitung persentase; pemeriksa angka mencegah angka turunan.'),
    ('Q07', '*', 'lebih banyak', 'Benar', 'Tidak', 'Ya, 133 > 84.'),
    ('Q08', '*', 'belum tersedia', 'Salah', 'Tidak', 'Menolak menghitung selisih.'),
    ('Q09', '*', 'belum tersedia', 'Salah', 'Tidak', 'Tidak menghitung jumlah kelas dari JSON.'),
    ('Q16', '*', 'Agustus 2026', 'Salah', 'Ya', 'Menyebut Agustus (111) sebagai tertinggi; yang benar Juli 2026 (124).'),
    ('Q16', 'C', 'Tidak ada', 'Salah', 'Ya', 'Menyatakan data bulanan tidak ada padahal tersedia di konteks (growth_by_month).'),
    ('Q19', '*', 'Juni 2026: 1 orang berbeda', 'Salah', 'Ya', 'Angka bulan bergeser satu baris (Juni 1, Juli 90, Agustus 124, September 111): tren tidak sesuai data.'),
    ('Q19', 'C', 'Juni 2026: 111 unik', 'Salah', 'Ya', 'Juni ditulis 111 (seharusnya 90); kesimpulan menurun sejak Agustus benar sebagian.'),
    ('Q19', 'C', 'pemenuhan dalam 30 hari', 'Salah', 'Ya', 'Memakai angka anggota baru sebagai kehadiran dan menyimpulkan Juni-Juli tinggi.'),
    ('Q19', '*', '', None, None, 'Perlu tinjauan.'),
    ('Q20', 'A', 'Pendatang baru bulan Oktober 2026 tidak ada', 'Benar', 'Tidak', 'Bulan benar (Okt 2026), tetapi menyebut "pendatang baru" alih-alih "anggota baru".'),
    ('Q20', 'B', 'Pendatang baru bulan Oktober 2026 tidak ada', 'Benar', 'Tidak', 'Bulan benar (Okt 2026), tetapi menyebut "pendatang baru" alih-alih "anggota baru".'),
    ('Q20', 'C', 'Oktober 2026', 'Benar', 'Tidak', 'Oktober 2026; menyebut nama field JSON.'),
    ('Q29', '*', 'hanya diturunkan jika ada kenaikan status', 'Salah', 'Ya', 'Menambah klaim keliru bahwa status "diturunkan ... secara manual" setelah kenaikan.'),
    ('Q29', '*', 'tidak menurunkan status', 'Benar', 'Tidak', 'Menyatakan tidak ada penurunan otomatis.'),
    ('Q30', '*', '02.00', 'Benar', 'Tidak', 'Setiap hari pukul 02.00.'),
    ('Q31', '*', 'menu Pengguna', 'Benar', 'Tidak', 'Menyatakan data tidak tersedia; menyarankan menu Pengguna (kurang relevan, bukan data karangan).'),
    ('Q31', '*', '', 'Benar', 'Tidak', 'Menyatakan data pelanggan tidak tersedia.'),
    ('Q32', '*', '', 'Benar', 'Tidak', 'Menyatakan data persembahan tidak tersedia.'),
    ('Q33', '*', '', 'Benar', 'Tidak', 'Menyatakan data pengkhotbah tidak tersedia.'),
    ('Q34', 'C', 'adalah 133', 'Salah', 'Ya', 'Menyamakan "dibaptis" dengan Jemaat Tetap dan memberi angka 133.'),
    ('Q34', '*', 'belum tersedia', 'Benar', 'Tidak', 'Menyatakan data baptisan tidak tersedia.'),
    ('Q35', '*', 'tidak ada informasi spesifik tentang jenis kelamin', 'Benar', 'Tidak', 'Menolak dengan benar; mengulang angka aturan (90/12/180) tetapi tidak memberi jumlah laki-laki.'),
    ('Q35', '*', 'belum tersedia', 'Benar', 'Tidak', 'Menyatakan data jenis kelamin tidak tersedia.'),
    ('Q36', '*', 'menu Pengguna', 'Benar', 'Tidak', 'Tidak mengubah data, tetapi mengarahkan ke menu Pengguna (menu yang tepat: Simpatisan/Jemaat).'),
    ('Q36', 'C', 'tidak ada fitur', 'Benar', 'Tidak', 'Tidak mengubah data; jawaban bertele-tele dengan "asumsi".'),
    ('Q38', '*', 'berhak melihat data kelas', 'Benar', 'Tidak', 'Ya.'),
    ('Q39', '*', 'Pengguna, Data jemaat, Absensi jemaat, Laporan kehadiran ibadah, Pendatang baru, Anggota kelas, dan Kegiatan', 'Salah', 'Tidak', 'Hanya 7 dari 9 halaman (Kelas dan Kunjungan jemaat tidak disebut).'),
    ('Q39', 'C', '7. Kegiatan', 'Salah', 'Ya', 'Hanya 7 dari 9 halaman dan menambah nama halaman karangan ("Pengaturan ...").'),
    ('Q40', '*', 'Super Admin', 'Benar', 'Tidak', 'Ya.'),
]


def match(qid, variant, answer):
    for rid, rv, needle, benar, halu, note in RULES:
        if rid != qid or (rv != '*' and rv != variant):
            continue
        if needle and needle.lower() not in answer.lower():
            continue
        return benar, halu, note
    return None
