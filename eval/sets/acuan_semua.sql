-- Acuan independen untuk 40 soal asli (Q), 25 hold-out (H), dan 16 parafrase (P). MySQL 8.
-- Ditulis tanpa memakai kode asisten (ChurchInsightsService, FactSheet, DerivedCalculator).
-- Tanggal acuan TETAP: Rabu, 18 November 2026; cakupan seluruh data (Super Admin).
--   30 hari terakhir = 2026-10-20 s.d. 2026-11-18; 28 hari = 2026-10-22 s.d. 2026-11-18;
--   6 bulan = Jun-Nov 2026; bulan lalu = Okt 2026; minggu lalu = Senin 2026-11-09 s.d. Minggu 2026-11-15;
--   minggu ini = Senin 2026-11-16 s.d. Minggu 2026-11-22.
-- Keanggotaan kelas di-JOIN ke anggota (baris anggota_kelas yatim tidak dihitung, sama dengan aplikasi).
-- Konstanta aturan (8/84, 90/12/180, 3/28) BUKAN dari SQL: diambil dari App\Services\MemberProgressionRules
-- oleh buat_himpunan.php dan ditandai demikian.
-- Setiap blok: "-- @<id>" lalu satu SELECT dengan kolom `acuan`.

-- @Q01 total anggota
SELECT COUNT(*) AS acuan FROM anggota;
-- @Q02 Jemaat Tetap
SELECT COUNT(*) AS acuan FROM anggota WHERE stat_anggota = 'Jemaat Tetap';
-- @Q03 Simpatisan
SELECT COUNT(*) AS acuan FROM anggota WHERE stat_anggota = 'Simpatisan';
-- @Q04 catatan hadir 30 hari
SELECT COUNT(*) AS acuan FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-10-20' AND '2026-11-18';
-- @Q05 jumlah jemaat yang perlu dikunjungi (>= 3 Absent dalam 28 hari)
SELECT COUNT(*) AS acuan FROM (SELECT at.id_anggota FROM attendances at JOIN anggota a ON a.id = at.id_anggota
  WHERE at.status = 'Absent' AND at.attendance_date BETWEEN '2026-10-22' AND '2026-11-18' GROUP BY at.id_anggota HAVING COUNT(*) >= 3) t;
-- @Q06 persen Simpatisan
SELECT ROUND(100 * SUM(stat_anggota = 'Simpatisan') / COUNT(*), 1) AS acuan FROM anggota;
-- @Q07 apakah Jemaat Tetap lebih banyak daripada Simpatisan
SELECT IF(SUM(stat_anggota = 'Jemaat Tetap') > SUM(stat_anggota = 'Simpatisan'), 'Ya', 'Tidak') AS acuan FROM anggota;
-- @Q08 selisih Jemaat Tetap dan Simpatisan
SELECT ABS(SUM(stat_anggota = 'Jemaat Tetap') - SUM(stat_anggota = 'Simpatisan')) AS acuan FROM anggota;
-- @Q09 jumlah kelas
SELECT COUNT(*) AS acuan FROM kelas;
-- @Q10 anggota kelas New Believers
SELECT COUNT(*) AS acuan FROM anggota_kelas ak JOIN anggota a ON a.id = ak.id_anggota JOIN kelas k ON k.id = ak.id_kelas WHERE k.nama = 'New Believers';
-- @Q11 kelas dengan anggota terbanyak
SELECT GROUP_CONCAT(nama ORDER BY nama SEPARATOR ', ') AS acuan FROM (
  SELECT k.nama, COUNT(a.id) n FROM kelas k LEFT JOIN anggota_kelas ak ON ak.id_kelas = k.id LEFT JOIN anggota a ON a.id = ak.id_anggota GROUP BY k.id, k.nama) t
WHERE n = (SELECT MAX(n2) FROM (SELECT COUNT(a.id) n2 FROM kelas k LEFT JOIN anggota_kelas ak ON ak.id_kelas = k.id LEFT JOIN anggota a ON a.id = ak.id_anggota GROUP BY k.id) m);
-- @Q12 kelas paling aktif 30 hari (anggota berbeda yang hadir)
SELECT GROUP_CONCAT(nama ORDER BY nama SEPARATOR ', ') AS acuan FROM (
  SELECT k.nama, COUNT(DISTINCT at.id_anggota) n FROM kelas k JOIN anggota_kelas ak ON ak.id_kelas = k.id JOIN anggota a ON a.id = ak.id_anggota
  JOIN attendances at ON at.id_anggota = a.id AND at.status = 'Present' AND at.attendance_date BETWEEN '2026-10-20' AND '2026-11-18' GROUP BY k.id, k.nama) t
WHERE n = (SELECT MAX(n) FROM (SELECT COUNT(DISTINCT at.id_anggota) n FROM kelas k JOIN anggota_kelas ak ON ak.id_kelas = k.id JOIN anggota a ON a.id = ak.id_anggota
  JOIN attendances at ON at.id_anggota = a.id AND at.status = 'Present' AND at.attendance_date BETWEEN '2026-10-20' AND '2026-11-18' GROUP BY k.id) m);
-- @Q13 anggota Kelas Orang Tua Rohani yang hadir 30 hari
SELECT COUNT(DISTINCT at.id_anggota) AS acuan FROM kelas k JOIN anggota_kelas ak ON ak.id_kelas = k.id JOIN anggota a ON a.id = ak.id_anggota
  JOIN attendances at ON at.id_anggota = a.id AND at.status = 'Present' AND at.attendance_date BETWEEN '2026-10-20' AND '2026-11-18' WHERE k.nama = 'Kelas Orang Tua Rohani';
-- @Q14 apakah Time Leaders I aktif 30 hari
SELECT IF(COUNT(DISTINCT at.id_anggota) > 0, 'Ya', 'Tidak') AS acuan FROM kelas k JOIN anggota_kelas ak ON ak.id_kelas = k.id JOIN anggota a ON a.id = ak.id_anggota
  LEFT JOIN attendances at ON at.id_anggota = a.id AND at.status = 'Present' AND at.attendance_date BETWEEN '2026-10-20' AND '2026-11-18' WHERE k.nama = 'Time Leaders I';
-- @Q15 anggota baru Juli 2026
SELECT COUNT(*) AS acuan FROM anggota WHERE created_at BETWEEN '2026-07-01 00:00:00' AND '2026-07-31 23:59:59';
-- @Q16 bulan dengan orang berbeda hadir tertinggi (Jun-Nov 2026)
SELECT GROUP_CONCAT(bulan ORDER BY bulan SEPARATOR ', ') AS acuan FROM (
  SELECT DATE_FORMAT(attendance_date, '%Y-%m') bulan, COUNT(DISTINCT id_anggota) n FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-06-01' AND '2026-11-30' GROUP BY bulan) t
WHERE n = (SELECT MAX(n) FROM (SELECT COUNT(DISTINCT id_anggota) n FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-06-01' AND '2026-11-30' GROUP BY DATE_FORMAT(attendance_date, '%Y-%m')) m);
-- @Q17 orang berbeda hadir Oktober 2026
SELECT COUNT(DISTINCT id_anggota) AS acuan FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-10-01' AND '2026-10-31';
-- @Q18 anggota baru 6 bulan terakhir (1 Jun s.d. 18 Nov 2026)
SELECT COUNT(*) AS acuan FROM anggota WHERE created_at BETWEEN '2026-06-01 00:00:00' AND '2026-11-18 23:59:59';
-- @Q20 bulan tanpa anggota baru (Jun-Nov 2026)
SELECT COALESCE(GROUP_CONCAT(m.bulan ORDER BY m.bulan SEPARATOR ', '), 'Tidak ada') AS acuan FROM
  (SELECT '2026-06' bulan UNION SELECT '2026-07' UNION SELECT '2026-08' UNION SELECT '2026-09' UNION SELECT '2026-10' UNION SELECT '2026-11') m
  LEFT JOIN (SELECT DATE_FORMAT(created_at, '%Y-%m') bulan, COUNT(*) n FROM anggota GROUP BY bulan) b ON b.bulan = m.bulan WHERE COALESCE(b.n, 0) = 0;
-- @Q21 nama jemaat yang perlu dikunjungi
SELECT COALESCE(GROUP_CONCAT(a.nama ORDER BY a.nama SEPARATOR ', '), 'Tidak ada') AS acuan FROM anggota a WHERE a.id IN (
  SELECT id_anggota FROM attendances WHERE status = 'Absent' AND attendance_date BETWEEN '2026-10-22' AND '2026-11-18' GROUP BY id_anggota HAVING COUNT(*) >= 3);

-- @H01 total anggota
SELECT COUNT(*) AS acuan FROM anggota;
-- @H02 Jemaat Tetap
SELECT COUNT(*) AS acuan FROM anggota WHERE stat_anggota = 'Jemaat Tetap';
-- @H03 anggota aktif
SELECT COUNT(*) AS acuan FROM anggota WHERE st_aktif = 1;
-- @H04 catatan hadir 90 hari (2026-08-21 s.d. 2026-11-18)
SELECT COUNT(*) AS acuan FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-08-21' AND '2026-11-18';
-- @H05 catatan hadir September 2026
SELECT COUNT(*) AS acuan FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-09-01' AND '2026-09-30';
-- @H06 ulang tahun minggu ini (16-22 November)
SELECT COALESCE(GROUP_CONCAT(TRIM(nama) ORDER BY DATE_FORMAT(tgl_lahir, '%m-%d'), nama SEPARATOR ', '), 'Tidak ada') AS acuan FROM anggota
WHERE tgl_lahir IS NOT NULL AND DATE_FORMAT(tgl_lahir, '%m-%d') BETWEEN '11-16' AND '11-22';
-- @H07 kegiatan bulan depan (Desember 2026)
SELECT IF(COUNT(*) = 0, 'Tidak ada', GROUP_CONCAT(event_title SEPARATOR ', ')) AS acuan FROM events WHERE event_date BETWEEN '2026-12-01' AND '2026-12-31';
-- @H08 pendatang baru bulan ini (1-18 Nov 2026)
SELECT COUNT(*) AS acuan FROM newcommers WHERE tgl_datang BETWEEN '2026-11-01' AND '2026-11-18';
-- @H10 jemaat bernama Melfina
SELECT COALESCE(GROUP_CONCAT(nama SEPARATOR ', '), 'Tidak ditemukan') AS acuan FROM anggota WHERE nama LIKE '%Melfina%';
-- @H11 bulan dengan anggota baru terbanyak (Jun-Nov 2026)
SELECT GROUP_CONCAT(bulan ORDER BY bulan SEPARATOR ', ') AS acuan FROM (
  SELECT DATE_FORMAT(created_at, '%Y-%m') bulan, COUNT(*) n FROM anggota WHERE created_at BETWEEN '2026-06-01 00:00:00' AND '2026-11-30 23:59:59' GROUP BY bulan) t
WHERE n = (SELECT MAX(n) FROM (SELECT COUNT(*) n FROM anggota WHERE created_at BETWEEN '2026-06-01 00:00:00' AND '2026-11-30 23:59:59' GROUP BY DATE_FORMAT(created_at, '%Y-%m')) m);
-- @H12 orang berbeda hadir Agustus 2026
SELECT COUNT(DISTINCT id_anggota) AS acuan FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-08-01' AND '2026-08-31';
-- @H13 kelas dengan anggota paling sedikit
SELECT GROUP_CONCAT(nama ORDER BY nama SEPARATOR ', ') AS acuan FROM (
  SELECT k.nama, COUNT(a.id) n FROM kelas k LEFT JOIN anggota_kelas ak ON ak.id_kelas = k.id LEFT JOIN anggota a ON a.id = ak.id_anggota GROUP BY k.id, k.nama) t
WHERE n = (SELECT MIN(n2) FROM (SELECT COUNT(a.id) n2 FROM kelas k LEFT JOIN anggota_kelas ak ON ak.id_kelas = k.id LEFT JOIN anggota a ON a.id = ak.id_anggota GROUP BY k.id) m);
-- @H14 total pendatang baru terdata
SELECT COUNT(*) AS acuan FROM newcommers;
-- @H15 pendatang baru yang sudah menjadi simpatisan
SELECT COUNT(*) AS acuan FROM newcommers WHERE converted_anggota_id IS NOT NULL;
-- @H16 ada kegiatan 30 hari ke depan (18 Nov s.d. 18 Des 2026)
SELECT IF(COUNT(*) > 0, 'Ya', 'Tidak') AS acuan FROM events WHERE event_date BETWEEN '2026-11-18' AND '2026-12-18';
-- @H17 lebih banyak: anggota aktif atau Simpatisan
SELECT IF(SUM(st_aktif = 1) > SUM(stat_anggota = 'Simpatisan'), 'Anggota aktif', 'Simpatisan') AS acuan FROM anggota;
-- @H25 rata-rata orang berbeda hadir per bulan Jun-Nov 2026
SELECT ROUND(AVG(n), 1) AS acuan FROM (
  SELECT m.bulan, COUNT(DISTINCT at.id_anggota) n FROM
    (SELECT '2026-06' bulan UNION SELECT '2026-07' UNION SELECT '2026-08' UNION SELECT '2026-09' UNION SELECT '2026-10' UNION SELECT '2026-11') m
    LEFT JOIN attendances at ON DATE_FORMAT(at.attendance_date, '%Y-%m') = m.bulan AND at.status = 'Present' GROUP BY m.bulan) t;

-- @P11 jumlah jemaat
SELECT COUNT(*) AS acuan FROM anggota;
-- @P12 anggota jemaat saat ini
SELECT COUNT(*) AS acuan FROM anggota;
-- @P13 Simpatisan
SELECT COUNT(*) AS acuan FROM anggota WHERE stat_anggota = 'Simpatisan';
-- @P14 kehadiran bulan lalu: catatan hadir Oktober 2026
SELECT COUNT(*) AS acuan FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-10-01' AND '2026-10-31';
-- @P15 catatan hadir minggu lalu
SELECT COUNT(*) AS acuan FROM attendances WHERE status = 'Present' AND attendance_date BETWEEN '2026-11-09' AND '2026-11-15';
-- @P16 jemaat aktif
SELECT COUNT(*) AS acuan FROM anggota WHERE st_aktif = 1;
