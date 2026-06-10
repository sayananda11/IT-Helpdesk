# Helpdesk

Aplikasi web helpdesk IT berbasis Laravel untuk pengelolaan tiket, perangkat, sparepart, access point, maintenance, report harian, dan chat antar pengguna.

## Fitur

- Login role karyawan, IT Support, dan IT Manager
- Manajemen tiket helpdesk
- Chat terkait tiket
- Inventaris perangkat
- Maintenance perangkat
- Data sparepart dan riwayat pemakaian
- Data access point
- Report harian IT
- Dashboard dan notifikasi

## Instalasi

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
