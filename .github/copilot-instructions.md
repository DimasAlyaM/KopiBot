# KopiBot - GitHub Copilot Instructions

## Project Overview

KopiBot adalah Telegram bot untuk order kopi bersama menggunakan Laravel dan irazasyed/telegram-bot-sdk.

## Tech Stack

- **Framework**: Laravel 10.x
- **PHP**: 8.1+
- **Telegram SDK**: irazasyed/telegram-bot-sdk ^3.14
- **Database**: SQLite/MySQL

## Project Structure

```
KopiBot/
├── app/
│   ├── Models/              # Database models
│   │   ├── Order.php       # Model pesanan kopi
│   │   ├── OrderSession.php # Model sesi order
│   │   └── Payment.php     # Model pembayaran
│   └── Telegram/Commands/   # Telegram bot commands
│       ├── KopiCommand.php      # /kopi - Buka sesi order
│       ├── MauCommand.php       # /mau - Daftar pesanan
│       ├── BerangkatCommand.php # /berangkat - Volunteer
│       ├── BayarCommand.php     # /bayar - Kirim QRIS
│       ├── LunasCommand.php     # /lunas - Tandai lunas
│       └── HelpCommand.php      # /help - Tampilkan bantuan
├── config/
│   └── telegram.php        # Konfigurasi Telegram SDK
├── database/migrations/    # Database migrations
├── routes/
│   └── telegram.php        # Telegram webhook routes
└── storage/                # File storage (QRIS, dll)
```

## Bot Commands Flow

1. **/kopi** - Admin membuka sesi order baru
2. **/mau [jenis]** - Member daftar pesanan
3. **/berangkat** - Volunteer claim yang berangkat
4. **/bayar** - Volunteer kirim QRIS
5. **/lunas @username** - Admin tandai sudah bayar

## Development Guidelines

### Creating New Commands

1. Buat file baru di `app/Telegram/Commands/`
2. Extend `Telegram\Bot\Commands\Command`
3. Implementasi method `handle()`
4. Daftarkan di `config/telegram.php`

### Database Operations

- Gunakan Eloquent models di `app/Models/`
- Selalu gunakan migration untuk perubahan schema
- Gunakan relationships yang sudah didefinisikan

### Environment Variables

- `TELEGRAM_BOT_TOKEN` - Token bot dari BotFather
- `TELEGRAM_GROUP_ID` - ID grup Telegram
- `QRIS_IMAGE_PATH` - Path ke gambar QRIS

## Common Tasks

### Install Dependencies
```bash
composer install
```

### Run Migrations
```bash
php artisan migrate
```

### Set Webhook
```bash
php artisan telegram:webhook https://your-domain.com/telegram/webhook
```

### Run Development Server
```bash
php artisan serve
```

## Testing Checklist

- [ ] Bot token sudah dikonfigurasi
- [ ] Webhook sudah diset
- [ ] Database sudah di-migrate
- [ ] QRIS image sudah diupload (opsional)
