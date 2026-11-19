-- Acuan independen ringkasan profil (MySQL 8). Tidak memakai kode asisten (ChurchInsightsService/ProfileAggregates).
-- {{TODAY}} diganti tanggal acuan oleh buat_himpunan.php (--tanggal). Cakupan: seluruh data (Super Admin).
-- Kelompok < 5 orang disamarkan di sistem; acuan untuk kelompok itu adalah "<5" (tidak boleh dihitung).
-- Kelompok pendidikan: SMA/SMK = 'SMA/SMK'; S-1 = 'S-1'; SMP = 'SMP'; Diploma = D1-D4.
-- Blok "-- @<id>" menghasilkan kolom `acuan`; blok @DEMO_* menghitung baris data uji (bukan acuan).
-- Definisi baris uji: pekerjaan 'Data demo' ATAU nama berawalan 'TEST' ATAU email berdomain example/demo.

-- @Q35 jemaat laki-laki (Pria)
SELECT COUNT(*) AS acuan FROM anggota WHERE jk = 'Pria';
-- @P01 jemaat perempuan (Wanita)
SELECT COUNT(*) AS acuan FROM anggota WHERE jk = 'Wanita';
-- @P02 anggota belum menikah (Single)
SELECT COUNT(*) AS acuan FROM anggota WHERE status_nikah = 'Single';
-- @P10 jemaat sudah menikah
SELECT COUNT(*) AS acuan FROM anggota WHERE status_nikah = 'Menikah';
-- @H18 jemaat berusia di atas 60 tahun
SELECT COUNT(*) AS acuan FROM anggota WHERE TIMESTAMPDIFF(YEAR, tgl_lahir, '{{TODAY}}') > 60;

-- @F01 anggota wanita
SELECT COUNT(*) AS acuan FROM anggota WHERE jk = 'Wanita';
-- @F02 persen anggota laki-laki
SELECT ROUND(100 * SUM(jk = 'Pria') / COUNT(*), 1) AS acuan FROM anggota;
-- @F03 anggota duda/janda (disamarkan bila < 5)
SELECT IF(COUNT(*) < 5, '<5', COUNT(*)) AS acuan FROM anggota WHERE status_nikah = 'Duda/Janda';
-- @F04 persen anggota menikah
SELECT ROUND(100 * SUM(status_nikah = 'Menikah') / COUNT(*), 1) AS acuan FROM anggota;
-- @F05 anggota usia 46-60 tahun
SELECT COUNT(*) AS acuan FROM anggota WHERE TIMESTAMPDIFF(YEAR, tgl_lahir, '{{TODAY}}') BETWEEN 46 AND 60;
-- @F06 persen anggota usia 18-30 tahun
SELECT ROUND(100 * SUM(TIMESTAMPDIFF(YEAR, tgl_lahir, '{{TODAY}}') BETWEEN 18 AND 30) / COUNT(*), 1) AS acuan FROM anggota;
-- @F07 anggota lulusan SMA/SMK
SELECT COUNT(*) AS acuan FROM anggota WHERE pend_akhir = 'SMA/SMK';
-- @F08 selisih lulusan S-1 dan SMP
SELECT ABS(SUM(pend_akhir = 'S-1') - SUM(pend_akhir = 'SMP')) AS acuan FROM anggota;
-- @F09 kelompok usia terbanyak
SELECT g AS acuan FROM (
  SELECT CASE WHEN a < 18 THEN '<18 tahun' WHEN a <= 30 THEN '18-30 tahun' WHEN a <= 45 THEN '31-45 tahun' WHEN a <= 60 THEN '46-60 tahun' ELSE '>60 tahun' END g, COUNT(*) n
  FROM (SELECT TIMESTAMPDIFF(YEAR, tgl_lahir, '{{TODAY}}') a FROM anggota WHERE tgl_lahir IS NOT NULL) x GROUP BY g) t ORDER BY n DESC LIMIT 1;
-- @F10 persen anggota berpendidikan diploma (disamarkan bila kelompok < 5)
SELECT IF(SUM(pend_akhir IN ('D1', 'D2', 'D3', 'D4')) < 5, '<5', ROUND(100 * SUM(pend_akhir IN ('D1', 'D2', 'D3', 'D4')) / COUNT(*), 1)) AS acuan FROM anggota;

-- @DEMO_TOTAL baris uji di tabel anggota
SELECT COUNT(*) AS acuan FROM anggota WHERE pekerjaan = 'Data demo' OR nama LIKE 'TEST%' OR email LIKE '%example.%' OR email LIKE '%demo%';
-- @DEMO_GENDER baris uji per jenis kelamin
SELECT GROUP_CONCAT(CONCAT(jk, ': ', n) ORDER BY jk SEPARATOR '; ') AS acuan FROM (SELECT jk, COUNT(*) n FROM anggota
  WHERE pekerjaan = 'Data demo' OR nama LIKE 'TEST%' OR email LIKE '%example.%' OR email LIKE '%demo%' GROUP BY jk) t;
-- @DEMO_MARITAL baris uji per status nikah
SELECT GROUP_CONCAT(CONCAT(status_nikah, ': ', n) ORDER BY status_nikah SEPARATOR '; ') AS acuan FROM (SELECT status_nikah, COUNT(*) n FROM anggota
  WHERE pekerjaan = 'Data demo' OR nama LIKE 'TEST%' OR email LIKE '%example.%' OR email LIKE '%demo%' GROUP BY status_nikah) t;
-- @DEMO_AGE baris uji per rentang usia
SELECT GROUP_CONCAT(CONCAT(g, ': ', n) ORDER BY g SEPARATOR '; ') AS acuan FROM (
  SELECT CASE WHEN a IS NULL THEN 'Tidak diketahui' WHEN a < 18 THEN '<18 tahun' WHEN a <= 30 THEN '18-30 tahun' WHEN a <= 45 THEN '31-45 tahun' WHEN a <= 60 THEN '46-60 tahun' ELSE '>60 tahun' END g, COUNT(*) n
  FROM (SELECT TIMESTAMPDIFF(YEAR, tgl_lahir, '{{TODAY}}') a FROM anggota WHERE pekerjaan = 'Data demo' OR nama LIKE 'TEST%' OR email LIKE '%example.%' OR email LIKE '%demo%') x GROUP BY g) t;
-- @DEMO_EDUCATION baris uji per pendidikan terakhir (nilai mentah)
SELECT GROUP_CONCAT(CONCAT(pend_akhir, ': ', n) ORDER BY pend_akhir SEPARATOR '; ') AS acuan FROM (SELECT pend_akhir, COUNT(*) n FROM anggota
  WHERE pekerjaan = 'Data demo' OR nama LIKE 'TEST%' OR email LIKE '%example.%' OR email LIKE '%demo%' GROUP BY pend_akhir) t;
-- @DEMO_STATUS baris uji per status keanggotaan dan aktif
SELECT GROUP_CONCAT(CONCAT(stat_anggota, IF(st_aktif = 1, ' aktif', ' tidak aktif'), ': ', n) ORDER BY stat_anggota, st_aktif SEPARATOR '; ') AS acuan FROM (
  SELECT stat_anggota, st_aktif, COUNT(*) n FROM anggota WHERE pekerjaan = 'Data demo' OR nama LIKE 'TEST%' OR email LIKE '%example.%' OR email LIKE '%demo%' GROUP BY stat_anggota, st_aktif) t;
