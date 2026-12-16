# Jember Mart — Company Profile dan Portal Vendor

Implementasi lokal menggunakan CodeIgniter 4, PHP, MySQL/MariaDB, dan Bootstrap 5. Fase 1–8 selesai: website publik, pengajuan vendor, cek status/revisi, dashboard admin, CRUD konten, peran admin, pengujian integrasi, dan penguatan keamanan.

Pada laptop ini, buka **http://localhost:8080/** atau **http://localhost:8080/admin/login**. Startup Windows pengguna saat ini sudah menjalankan Laragon secara otomatis; Apache melayani port 8080 dan 80, dengan MySQL dari instalasi yang ada. Tidak perlu menjalankan `php spark serve` atau server PHP manual. Peluncur `Jalankan Jember Mart.cmd` tersedia jika Laragon sengaja ditutup. Lihat [pengaturan startup dan hasil pemeriksaan](docs/instalasi-dan-operasional.md#pengaturan-laptop-ini--8-desember-2026).

Untuk instalasi baru, ikuti [setup Fase 2](docs/fase-2-setup-lokal.md) dan [login Fase 6](docs/fase-6-admin-dan-preview.md). Arahkan web root ke `public/`.

Panduan: [instalasi dan operasional](docs/instalasi-dan-operasional.md), [modul admin Fase 7](docs/fase-7-crud-dan-manajemen-vendor.md), dan [hasil Fase 8](docs/fase-8-integrasi-keamanan-dan-pengujian.md).

Pemeriksaan hanya baca: `php spark app:check`. Tes: `php -d extension=sqlite3 vendor/phpunit/phpunit/phpunit --no-coverage`. HTTP terisolasi: `python scripts/test-admin-http.py --production`. Integrasi MySQL terpisah: `php scripts/test-mysql.php`. Lihat [laporan pengujian](docs/laporan-pengujian-fase-8.md).

Virtual host Apache Jember Mart mengatur batas unggahan PHP untuk aplikasi ini. Template `env.production` disediakan untuk server HTTPS; `.env` lokal menggunakan baseURL `http://localhost:8080/`. Proyek belum dipublikasikan ke hosting.

## CodeIgniter 4 Application Starter

## What is CodeIgniter?

CodeIgniter is a PHP full-stack web framework that is light, fast, flexible and secure.
More information can be found at the [official site](https://codeigniter.com).

This repository holds a composer-installable app starter.
It has been built from the
[development repository](https://github.com/codeigniter4/CodeIgniter4).

More information about the plans for version 4 can be found in [CodeIgniter 4](https://forum.codeigniter.com/forumdisplay.php?fid=28) on the forums.

You can read the [user guide](https://codeigniter.com/user_guide/)
corresponding to the latest version of the framework.

## Installation & updates

`composer create-project codeigniter4/appstarter` then `composer update` whenever
there is a new release of the framework.

When updating, check the release notes to see if there are any changes you might need to apply
to your `app` folder. The affected files can be copied or merged from
`vendor/codeigniter4/framework/app`.

## Setup

Copy `env` to `.env` and tailor for your app, specifically the baseURL
and any database settings.

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library
