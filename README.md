<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Asisten Gereja dan aturan perkembangan jemaat

Halaman **Asisten Gereja** tersedia di `/admin/asisten`. Ringkasan hanya menampilkan data yang diizinkan oleh permission pengguna; pengguna yang terhubung ke TIME juga dibatasi pada anggota TIME tersebut. Pencarian akun berdasarkan nama hanya tersedia bagi pengguna dengan permission `view_any_user` dan hanya mengirim hasil yang cocok. Model bahasa tidak mendapat akses SQL.

Pertanyaan umum (jumlah jemaat, kehadiran per periode, pendatang baru, kegiatan, ulang tahun, kelas, rekomendasi kunjungan, aturan status, pencarian nama) dijawab langsung dari database tanpa memanggil layanan AI. Pertanyaan lain dikirim ke model bahasa cloud berformat OpenAI chat completions bersama lembar fakta yang sudah difilter hak akses. Data yang dikirim diminimalkan: tidak ada nomor telepon, alamat, atau email, dan nama jemaat hanya disertakan bila pertanyaan memang meminta nama. Setiap angka di jawaban model diperiksa terhadap lembar fakta.

Atur layanan AI di `.env` (API key hanya disimpan di `.env`, jangan di-commit):

```dotenv
LLM_BASE_URL=https://bankai.web.id/api/chat/completions
LLM_API_KEY=
LLM_MODEL=glm-5.2
LLM_TIMEOUT=45
LLM_MAX_TOKENS=600
# Opsional: LLM_SEED=7 (kosongkan bila penyedia menolak), LLM_LOG_CHANNEL=assistant
```

Gunakan nama model tetap (bukan `auto`) agar hasil pengujian dapat diulang. Setelah mengubah `.env`, jalankan `php artisan config:clear`. Metrik setiap jawaban (jalur langsung/model, nama model, durasi, jumlah token, status) dicatat tanpa isi pertanyaan di `storage/logs/assistant-YYYY-MM-DD.log`. Dashboard ringkasan dan jawaban langsung tetap tersedia saat layanan AI tidak dapat dihubungi.

Aturan otomatis berjalan setiap hari pukul 02.00:

- Pendatang Baru menjadi Simpatisan setelah minimal 8 tanggal kehadiran berbeda berstatus `Present` dalam 84 hari, dan profil wajib lengkap. Data Pendatang Baru lama tetap tersimpan dan ditautkan ke profil Simpatisan.
- Simpatisan aktif menjadi Jemaat Tetap setelah minimal 90 hari sebagai Simpatisan dan minimal 12 tanggal kehadiran berbeda berstatus `Present` dalam 180 hari.
- Rekomendasi kunjungan ditampilkan kepada pengguna yang memiliki permission jemaat, absensi, dan kunjungan jemaat; ambangnya minimal 3 catatan `Absent` dalam 28 hari.
- Tidak ada penurunan status otomatis. Profil Pendatang Baru yang belum lengkap tidak dipindahkan; lengkapi kolom profilnya terlebih dahulu.

Tinjau migrasi lalu jalankan migrasi fitur dengan:

```powershell
php artisan migrate --path=database/migrations/2026_11_02_000000_add_progression_profile_to_newcommers_table.php
```

Jadwal pukul 02.00 mengikuti zona waktu `APP_TIMEZONE` (default Laravel: UTC). Untuk menjalankan aturan otomatis di lingkungan lokal Windows, biarkan `php artisan schedule:work` berjalan. Di server, konfigurasi Laravel Scheduler sesuai dokumentasi deployment.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
