# Konteks Proyek SIGER KAIROS untuk AI

Dokumen ini merangkum informasi yang terlihat pada kode sumber proyek. Gunakan sebagai konteks awal saat meminta AI membantu membuat deskripsi, proposal, jurnal, artikel, dokumentasi, atau materi presentasi. Detail operasional dan hasil penelitian yang tidak disebutkan di sini perlu dikonfirmasi kepada pemilik proyek; jangan mengarangnya.

## Ringkasan proyek

SIGER KAIROS adalah aplikasi web untuk membantu administrasi dan pelayanan gereja. Aplikasi menyediakan panel administrasi untuk mengelola data jemaat dan pendatang baru, absensi, kelompok TIME dan kelas, kegiatan, kunjungan, jadwal pelayanan, laporan, serta dokumen gerejawi. Aplikasi juga memiliki antarmuka API untuk sejumlah fungsi data dan fitur Asisten Gereja yang menjawab pertanyaan berdasarkan ringkasan data yang boleh diakses pengguna.

Nama SIGER KAIROS digunakan oleh proyek, tetapi kepanjangan nama, identitas resmi gereja, lokasi organisasi, jumlah pengguna, dan konteks penerapan lapangan tidak dapat dipastikan dari kode saja.

## Tujuan dan manfaat yang tercermin dari fitur

- Memusatkan pencatatan administrasi gereja dalam aplikasi.
- Membantu pengelolaan profil anggota dan tahapan perkembangan jemaat.
- Mencatat kehadiran ibadah/kegiatan dan menyajikan laporan terkait.
- Membantu pengurus menindaklanjuti pendatang baru serta jemaat yang perlu dikunjungi.
- Mendukung pengelolaan kelompok, kelas, acara, jadwal, dan pelayanan.
- Mengurangi pekerjaan berulang dalam pembuatan dokumen dan pengelolaan data.
- Menyediakan ringkasan informasi yang dapat ditanyakan melalui Asisten Gereja, sesuai hak akses pengguna.

Tujuan di atas merupakan interpretasi atas fungsi yang tersedia, bukan pernyataan resmi visi, misi, atau hasil evaluasi organisasi.

## Pengguna dan hak akses

Sistem memiliki akun pengguna, peran, dan permission. Navigasi administrasi menyesuaikan permission; terdapat peran `super_admin`. Sebagian pengguna terhubung dengan satu atau lebih kelompok TIME. Pada ringkasan Asisten Gereja, cakupan data anggota dan absensi untuk pengguna terkait dibatasi ke TIME yang terhubung dengannya. Detail aktor organisasi, struktur jabatan, dan proses pemberian akun perlu dikonfirmasi.

## Modul dan ruang lingkup fungsi

Nama modul berikut mengikuti istilah yang ditemukan pada kode dan antarmuka:

1. **Data jemaat** — profil anggota, kategori status seperti Simpatisan dan Jemaat Tetap, pengelompokan anggota ke kelas/TIME, serta data keluarga/anak.
2. **Pendatang baru** — pencatatan profil dan kehadiran pendatang baru, termasuk mekanisme perubahan status menjadi Simpatisan.
3. **Absensi** — pencatatan kehadiran anggota dan pendatang baru, jenis absensi, kehadiran pengguna/pelayan, laporan dan statistik kehadiran.
4. **Kelompok dan pelayanan** — pengelolaan TIME, kelas, bidang, anggota kelas, jadwal, serta permintaan terkait TIME.
5. **Kunjungan dan tindak lanjut** — pencatatan kunjungan, termasuk kunjungan yang terkait dengan jemaat dan pendatang baru.
6. **Kegiatan/acara** — pengelolaan acara, jadwal acara, pendaftaran, kehadiran pada jadwal, sertifikat, kartu, dan QR code.
7. **Administrasi dan pelaporan** — akun, permission, rencana harian/tugas, kalender, laporan, dan laporan kehadiran ibadah.
8. **Dokumen gerejawi** — pencatatan baptisan, pernikahan, surat nikah, dan surat penyerahan anak, serta pembuatan dokumen dari template.
9. **Oikos** — pengelolaan Oikos dan jurnal Oikos. Arti operasional istilah Oikos perlu dikonfirmasi jika dibahas dalam tulisan.
10. **Pemutakhiran data jemaat** — alur pengajuan pembaruan data serta fungsi untuk meninjau dan menyinkronkan data pengajuan.
11. **Asisten Gereja** — tanya-jawab berbahasa Indonesia dengan konteks ringkasan yang disiapkan aplikasi.

Daftar tersebut menjelaskan modul yang tampak pada kode, bukan jaminan bahwa seluruh modul sedang aktif, dipakai, atau sudah diterapkan pada semua lingkungan.

## Alur perkembangan status jemaat

Kode saat ini menerapkan aturan otomatis berikut:

- **Pendatang Baru menjadi Simpatisan:** sekurang-kurangnya 8 tanggal kehadiran berbeda berstatus `Present` dalam 84 hari terakhir, serta profil harus mengisi jenis kelamin, tempat lahir, email, status pernikahan, dan pendidikan terakhir. Saat memenuhi aturan, sistem membuat data anggota berstatus Simpatisan dan menyimpan tautan dari data Pendatang Baru ke data anggota tersebut.
- **Simpatisan menjadi Jemaat Tetap:** anggota harus aktif, telah terdaftar sebagai Simpatisan sekurang-kurangnya 90 hari, serta memiliki kehadiran pada sekurang-kurangnya 12 tanggal berbeda dalam 180 hari terakhir.
- **Rekomendasi kunjungan:** ringkasan dapat merekomendasikan tindak lanjut untuk jemaat dengan sekurang-kurangnya 3 catatan `Absent` dalam 28 hari terakhir, sesuai permission dan cakupan data pengguna.
- Aturan perkembangan dijadwalkan berjalan setiap hari pukul 02.00 menurut zona waktu aplikasi. Kode yang ditinjau tidak menunjukkan penurunan status otomatis.

Aturan di atas merupakan deskripsi implementasi pada kode dan dapat berubah jika aturan bisnis atau konfigurasi aplikasi diubah.

## Asisten Gereja dan penggunaan AI

Asisten menggunakan layanan Ollama yang dikonfigurasi melalui `AI_OLLAMA_URL`, `AI_OLLAMA_MODEL`, dan `AI_OLLAMA_TIMEOUT`. Aplikasi menyusun konteks ringkas terlebih dahulu, lalu mengirim konteks dan pertanyaan ke model. Konteks hanya memuat kategori data yang diizinkan berdasarkan permission; ringkasan tertentu juga dibatasi berdasarkan TIME pengguna. Untuk pencarian nama akun, kode mensyaratkan permission pengguna dan hanya menambahkan hasil yang cocok ke konteks.

Menurut implementasi yang ditinjau, model menerima konteks terpilih dari aplikasi dan bukan akses SQL langsung. Asisten ditujukan untuk menjawab berdasarkan konteks tersebut; ia bukan fitur untuk mengubah data atau menjalankan aturan perkembangan jemaat.

## Teknologi yang tampak pada proyek

- **Backend:** PHP 8.2 atau lebih baru dan Laravel 11.
- **Antarmuka web:** Livewire 3, Blade, Tailwind CSS, dan Vite.
- **Autentikasi API:** Laravel Sanctum.
- **Peran dan permission:** Spatie Laravel Permission.
- **Data:** model Eloquent dan migrasi Laravel; jenis basis data yang digunakan bergantung pada konfigurasi lingkungan.
- **Integrasi Asisten Gereja:** Ollama melalui HTTP.
- **Dokumen dan keluaran:** pustaka untuk PDF/DOCX dan QR code tersedia di dependency proyek.
- **Pengujian:** PHPUnit dengan tes unit dan feature.

Jangan menyebut basis data, server, hosting, sistem operasi produksi, aplikasi seluler, atau metode pengembangan tertentu sebagai fakta tanpa konfirmasi tambahan.

## Saran framing untuk tulisan

Framing yang paling dekat dengan fitur saat ini adalah **sistem informasi administrasi dan pelayanan gereja berbasis web**, dengan pengelolaan data jemaat, absensi, kegiatan, tindak lanjut, dan otomasi terbatas berbasis aturan. Asisten berbasis model bahasa dapat dibahas sebagai fitur pendukung untuk menanyakan ringkasan data, bukan sebagai pengambil keputusan atau pengganti pengurus.

Contoh judul sementara (perlu disesuaikan dengan tujuan dan bukti penelitian):

> Perancangan Sistem Informasi Administrasi dan Pelayanan Jemaat Berbasis Web pada SIGER KAIROS

Jangan menyajikan judul tersebut sebagai judul resmi proyek atau penelitian.

## Informasi yang belum tersedia dan perlu ditanyakan

Sebelum menyusun jurnal atau artikel akademik, konfirmasikan:

- Nama resmi organisasi/gereja, lokasi, sejarah singkat, dan arti nama SIGER KAIROS.
- Masalah awal dan proses kerja yang hendak diperbaiki.
- Siapa pengguna sebenarnya, jumlah pengguna, dan lingkungan penerapan.
- Metode pengembangan/perancangan yang benar-benar digunakan.
- Basis data dan infrastruktur produksi.
- Apakah aplikasi telah digunakan secara operasional; sejak kapan dan pada skala apa.
- Data pengujian, hasil evaluasi, umpan balik pengguna, dan metrik sebelum/sesudah.
- Batasan penelitian, persetujuan penggunaan data, serta kebijakan privasi yang berlaku.
- Referensi ilmiah yang diwajibkan dan format sitasi.

Kode sumber saja tidak membuktikan peningkatan efisiensi, kepuasan pengguna, akurasi, dampak pelayanan, keberhasilan implementasi, ataupun hasil kuantitatif. Klaim semacam itu harus didukung data penelitian atau dikonfirmasi oleh pemilik proyek.

## Instruksi siap salin untuk AI

> Gunakan dokumen konteks SIGER KAIROS ini sebagai gambaran sistem. Bantu saya menulis **[jenis tulisan]** dengan topik **[topik]** untuk **[tujuan/pembaca]**. Gunakan bahasa Indonesia **[gaya/tingkat formalitas]** dan format **[struktur atau gaya sitasi]**. Bedakan dengan jelas fakta yang tertulis di konteks, interpretasi, dan informasi yang belum diketahui. Jangan mengarang nama gereja, lokasi, jumlah pengguna, metode penelitian, basis data produksi, hasil pengujian, angka, dampak, atau referensi. Jika informasi penting belum ada, tanyakan kepada saya atau tandai sebagai placeholder untuk dikonfirmasi. Jangan memasukkan data pribadi jemaat.
