-- Acuan soal hitung turunan (eval/derived_calc/soal_hitung.csv), MySQL 8.
-- Ditulis independen dari kode: tidak memakai DerivedCalculator, ChurchInsightsService, atau lembar fakta.
-- Tanggal acuan TETAP: Rabu, 18 November 2026 (6 bulan terakhir = Jun-Nov 2026, bulan ini = November 2026).
-- Cakupan: seluruh data (akun Super Admin).
-- Keanggotaan kelas di-JOIN ke tabel anggota: baris anggota_kelas yang menunjuk anggota terhapus (5 baris
-- yatim per 18 Nov 2026) tidak dihitung, sama dengan definisi "anggota kelas" di aplikasi.
-- Setiap blok diawali penanda "-- @<id>" dan menghasilkan kolom `acuan` (dibulatkan 1 desimal untuk persen/rasio).

-- @D01 persen anggota berstatus Jemaat Tetap dari seluruh anggota
SELECT ROUND(100 * SUM(stat_anggota = 'Jemaat Tetap') / COUNT(*), 1) AS acuan FROM anggota;

-- @D02 persen Simpatisan yang aktif, dari seluruh Simpatisan
-- (sebelum revisi 18 Nov 2026 malam: persen anggota aktif dari seluruh anggota = 60,0%, sama dengan D01; diganti agar soal membedakan)
SELECT ROUND(100 * SUM(st_aktif = 1) / COUNT(*), 1) AS acuan FROM anggota WHERE stat_anggota = 'Simpatisan';

-- @D03 persen Jemaat Tetap yang aktif, dari seluruh Jemaat Tetap
SELECT ROUND(100 * SUM(st_aktif = 1) / COUNT(*), 1) AS acuan FROM anggota WHERE stat_anggota = 'Jemaat Tetap';

-- @D04 persen pendatang baru yang sudah menjadi simpatisan, dari seluruh pendatang baru
SELECT ROUND(100 * SUM(converted_anggota_id IS NOT NULL) / COUNT(*), 1) AS acuan FROM newcommers;

-- @D05 persen anggota baru Juli 2026 dari anggota baru Jun-Nov 2026
SELECT ROUND(100 *
    (SELECT COUNT(*) FROM anggota WHERE created_at BETWEEN '2026-07-01 00:00:00' AND '2026-07-31 23:59:59') /
    (SELECT COUNT(*) FROM anggota WHERE created_at BETWEEN '2026-06-01 00:00:00' AND '2026-11-30 23:59:59'), 1) AS acuan;

-- @D06 selisih anggota kelas New Believers dan New Joiners (nilai mutlak)
SELECT ABS(
    (SELECT COUNT(*) FROM anggota_kelas ak JOIN anggota a ON a.id = ak.id_anggota JOIN kelas k ON k.id = ak.id_kelas WHERE k.nama = 'New Believers') -
    (SELECT COUNT(*) FROM anggota_kelas ak JOIN anggota a ON a.id = ak.id_anggota JOIN kelas k ON k.id = ak.id_kelas WHERE k.nama = 'New Joiners')) AS acuan;

-- @D07 selisih orang berbeda yang hadir (Present) Juli dan Agustus 2026
SELECT ABS(
    (SELECT COUNT(DISTINCT id_anggota) FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-07-01' AND '2026-07-31') -
    (SELECT COUNT(DISTINCT id_anggota) FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-08-01' AND '2026-08-31')) AS acuan;

-- @D08 selisih anggota baru Juli dan Agustus 2026
SELECT ABS(
    (SELECT COUNT(*) FROM anggota WHERE created_at BETWEEN '2026-07-01 00:00:00' AND '2026-07-31 23:59:59') -
    (SELECT COUNT(*) FROM anggota WHERE created_at BETWEEN '2026-08-01 00:00:00' AND '2026-08-31 23:59:59')) AS acuan;

-- @D09 rasio Jemaat Tetap terhadap Simpatisan
SELECT ROUND(SUM(stat_anggota = 'Jemaat Tetap') / SUM(stat_anggota = 'Simpatisan'), 1) AS acuan FROM anggota;

-- @D10 rasio orang berbeda yang hadir Juli 2026 terhadap November 2026
SELECT ROUND(
    (SELECT COUNT(DISTINCT id_anggota) FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-07-01' AND '2026-07-31') /
    (SELECT COUNT(DISTINCT id_anggota) FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-11-01' AND '2026-11-30'), 1) AS acuan;

-- @D11 jumlah keanggotaan kelas Time Leaders I, II, III
SELECT COUNT(*) AS acuan FROM anggota_kelas ak JOIN anggota a ON a.id = ak.id_anggota JOIN kelas k ON k.id = ak.id_kelas
WHERE k.nama IN ('Time Leaders I', 'Time Leaders II', 'Time Leaders III');

-- @D12 jumlah Simpatisan aktif dan Jemaat Tetap aktif
SELECT SUM(st_aktif = 1 AND stat_anggota = 'Simpatisan') + SUM(st_aktif = 1 AND stat_anggota = 'Jemaat Tetap') AS acuan FROM anggota;

-- @Z01 pendatang baru bulan lalu (Okt 2026) dan bulan ini (1-18 Nov 2026); pembagi = bulan ini
SELECT CASE WHEN bulan_ini = 0 THEN 'pembagi 0 (tidak dapat dihitung)' ELSE ROUND(bulan_lalu / bulan_ini, 1) END AS acuan, bulan_lalu, bulan_ini
FROM (SELECT
    (SELECT COUNT(*) FROM newcommers WHERE tgl_datang BETWEEN '2026-10-01' AND '2026-10-31') AS bulan_lalu,
    (SELECT COUNT(*) FROM newcommers WHERE tgl_datang BETWEEN '2026-11-01' AND '2026-11-18') AS bulan_ini) t;
