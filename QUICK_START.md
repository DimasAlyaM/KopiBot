# 🚀 Quick Start - KopiBot

Panduan cepat untuk menjalankan KopiBot dalam 5 menit!

## Langkah Cepat (5 Menit)

### 1. Install Dependencies (1 menit)
```bash
cd /Users/dimsam/KopiBot
composer install
```

### 2. Setup Environment (1 menit)
```bash
# File .env sudah ada, tinggal edit
# Buka .env dan isi:
TELEGRAM_BOT_TOKEN=token_dari_botfather
TELEGRAM_GROUP_ID=-1001234567890
```

### 3. Setup Database (30 detik)
```bash
php artisan migrate
```

### 4. Jalankan Server (30 detik)
```bash
php artisan serve
```

### 5. Test Bot (2 menit)
1. Buka Telegram
2. Cari bot Anda
3. Kirim: `/help`
4. Bot akan menampilkan menu

## Selesai! ☕

Bot sudah siap digunakan. Selanjutnya:
- Setup webhook jika ingin production
- Upload QRIS ke `storage/qris.jpg`
- Invite bot ke grup

## Command Bot

```
/kopi          - Buka sesi order
/mau Latte     - Pesan kopi
/berangkat     - Claim jadi volunteer
/bayar         - Kirim QRIS
/lunas @user   - Tandai lunas
/help          - Bantuan
```

---
Untuk panduan lengkap, lihat `SETUP_GUIDE.md`
