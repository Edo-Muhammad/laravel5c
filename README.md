<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# Padel Courtside

Marketplace untuk mencari dan memesan lapangan padel dari banyak venue. Dibangun dengan Laravel 13 dan AdminLTE 4.

## Student Information

- Nama: Muhammad Ridho Aqsha
- NPM: 2410010430
- Kelas: TI Reguler 5C

## Fitur

- **Publik:** cari venue menurut kota, jenis lapangan, fasilitas, dan tanggal; lihat kalender slot.
- **Customer:** booking, unggah bukti bayar, e-ticket QR, pindah jadwal, refund, ulasan, favorit, daftar tunggu, main bareng.
- **Owner:** kelola venue, lapangan, jadwal, foto, dan harga jam sibuk; verifikasi pembayaran; check-in; laporan PDF dan CSV; pencairan saldo.
- **Admin:** verifikasi venue, kelola pengguna dan fasilitas, komisi, proses pencairan.

## Menjalankan

Butuh PHP 8.3 atau lebih baru dan Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
php artisan serve
```

Tugas otomatis (batas waktu bayar, jadwal harian): `php artisan schedule:work`. Pengujian: `php artisan test`.

Akun demo (password `password`): `admin@padelcourtside.test`, `yeori@padelcourtside.test` (owner), `customer@padelcourtside.test`.

## Progress

| Assignment | Laporan |
|---|---|
| 2 | [P01 Database design](docs/progress/P01-database-design.md) |
| 3 | [P02 Migrations, models, seeders](docs/progress/P02-application.md) |
| 4 | [P03 UI](docs/progress/P03-ui.md) |
| 5 | [P04 CRUD](docs/progress/P04-crud.md) |
| 6 | [P05 Login, PDF, scheduler](docs/progress/P05-auth-reports-scheduler.md) |
| 7 | [P06 Kalender dan grafik](docs/progress/P06-calendar-and-charts.md) |
| 8 | [P07 Fasilitas dan harga](docs/progress/P07-facilities-and-pricing.md) |
| 9 | [P08 Tiket dan reschedule](docs/progress/P08-tickets-and-reschedule.md) |
| 10 | [P09 Komisi dan pencairan](docs/progress/P09-commission-and-payouts.md) |
| 11 | [P10 Main bareng dan daftar tunggu](docs/progress/P10-open-match-and-waitlist.md) |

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

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
