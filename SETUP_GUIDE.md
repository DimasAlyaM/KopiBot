# 📖 Setup Guide - KopiBot

Panduan lengkap setup KopiBot dari awal sampai siap digunakan.

## Prerequisites

Pastikan sudah terinstall:
- PHP 8.1 atau lebih baru
- Composer
- Git

## Step-by-Step Setup

### 1. Install Dependencies

```bash
cd /Users/dimsam/KopiBot
composer install
```

### 2. Setup Environment

```bash
# Copy file environment
cp .env.example .env

# Generate application key
php artisan key:generate
```

### 3. Buat Bot Telegram

1. Buka Telegram, cari **@BotFather**
2. Kirim command `/newbot`
3. Beri nama bot: `KopiBot`
4. Beri username: `KopiBot` (harus berakhiran `bot`)
5. **Simpan token** yang diberikan BotFather

### 4. Dapatkan Group ID

1. Tambahkan bot ke grup Telegram Anda
2. Beri bot permission untuk mengirim pesan
3. Untuk mendapatkan Group ID:
   - Option 1: Gunakan bot [@getmyid_bot](https://t.me/getmyid_bot)
   - Option 2: Forward pesan dari grup ke bot [@RawDataBot](https://t.me/RawDataBot)
   - Option 3: Lihat dari webhook update (chat.id)

### 5. Konfigurasi Environment

Edit file `.env`:

```env
# Database (gunakan SQLite untuk development)
DB_CONNECTION=sqlite

# Telegram Bot
TELEGRAM_BOT_TOKEN=1234567890:ABCdefGHIjklMNOpqrsTUVwxyz
TELEGRAM_GROUP_ID=-1001234567890

# QRIS (opsional)
QRIS_IMAGE_PATH=storage/qris.jpg
```

### 6. Setup Database

```bash
# Pastikan file database.sqlite sudah ada
touch database/database.sqlite

# Jalankan migrasi
php artisan migrate
```

### 7. Setup Webhook

#### Option A: Production Server

Jika sudah punya domain:

```bash
php artisan telegram:webhook https://your-domain.com/telegram/webhook
```

#### Option B: Development dengan Ngrok

1. Install ngrok: `brew install ngrok`
2. Jalankan ngrok:
   ```bash
   ngrok http 8000
   ```
3. Copy URL ngrok (misal: `https://abc123.ngrok.io`)
4. Set webhook:
   ```bash
   php artisan telegram:webhook https://abc123.ngrok.io/telegram/webhook
   ```

### 8. Upload QRIS (Opsional)

Simpan gambar QRIS Anda di folder `storage/`:

```bash
# Pastikan ada folder storage
mkdir -p storage

# Copy file QRIS Anda
cp /path/to/qris.jpg storage/qris.jpg
```

### 9. Jalankan Bot

#### Development Mode

```bash
# Terminal 1: Jalankan server Laravel
php artisan serve
```

#### Production Mode

```bash
# Jalankan queue worker (jika menggunakan async)
php artisan queue:work

# Atau gunakan supervisor untuk production
```

### 10. Test Bot

1. Buka grup Telegram Anda
2. Coba command: `/help`
3. Bot akan menampilkan daftar perintah

## Troubleshooting

### Bot tidak merespon

1. Cek apakah webhook sudah diset dengan benar:
   ```bash
   php artisan telegram:webhook:info
   ```

2. Cek log Telegram:
   ```bash
   tail -f storage/logs/laravel.log
   ```

3. Pastikan bot token benar di `.env`

### Error: "Telegram response error"

- Pastikan token valid
- Cek koneksi internet
- Restart server Laravel

### Database error

```bash
# Reset database
rm database/database.sqlite
touch database/database.sqlite
php artisan migrate
```

## Verification Checklist

- [ ] Composer dependencies terinstall
- [ ] File `.env` sudah dikonfigurasi
- [ ] Bot token valid
- [ ] Group ID sudah diset
- [ ] Database sudah di-migrate
- [ ] Webhook sudah aktif
- [ ] Bot merespon command `/help`

## Next Steps

Setelah setup selesai:

1. **Test semua command**: `/kopi`, `/mau`, `/berangkat`, `/bayar`, `/lunas`
2. **Upload QRIS** jika sudah ada
3. **Invite bot** ke grup yang akan digunakan
4. **Beri permission** bot untuk mengirim pesan dan media

## Support

Jika ada masalah, cek:
- Laravel logs: `storage/logs/laravel.log`
- Telegram Bot API: https://core.telegram.org/bots/api
- Telegram SDK Docs: https://telegram-bot-sdk.github.io/

---

**Happy Coding & Happy Coffee!** ☕
