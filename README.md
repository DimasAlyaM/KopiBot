# ☕ KopiBot - Telegram Bot Order Kopi Bersama

Bot Telegram untuk memudahkan order kopi bersama di kantor/komunitas.

## 🚀 Fitur

- **/kopi** - Buka sesi order baru
- **/mau [jenis kopi]** - Daftar pesanan kopi
- **/berangkat** - Volunteer yang berangkat beli
- **/bayar** - Kirim QRIS untuk pembayaran
- **/lunas @username** - Tandai sudah bayar

## 📋 Flow Penggunaan

1. Admin membuka sesi dengan `/kopi`
2. Member memesan dengan `/mau [jenis kopi]`
3. Volunteer claim dengan `/berangkat`
4. Volunteer mengirim QRIS dengan `/bayar`
5. Admin menandai pembayaran dengan `/lunas @username`

## 🛠️ Instalasi

### 1. Clone atau Setup Project

```bash
cd KopiBot
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Setup Environment

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Konfigurasi Telegram Bot

Edit file `.env` dan isi:

```env
TELEGRAM_BOT_TOKEN=your_bot_token_here
TELEGRAM_GROUP_ID=your_group_id_here
```

**Cara mendapatkan Bot Token:**
1. Buka Telegram, cari [@BotFather](https://t.me/BotFather)
2. Kirim `/newbot`
3. Ikuti instruksi untuk membuat bot
4. Salin token yang diberikan

**Cara mendapatkan Group ID:**
1. Tambahkan bot ke grup Telegram Anda
2. Kirim pesan di grup
3. Cek update dari bot atau gunakan bot seperti [@getmyid_bot](https://t.me/getmyid_bot)

### 5. Setup Database

```bash
# Untuk development, bisa menggunakan SQLite
touch database/database.sqlite

# Jalankan migrasi
php artisan migrate
```

### 6. Setup Webhook

```bash
# Set webhook ke server Anda
php artisan telegram:webhook https://your-domain.com/telegram/webhook
```

Atau untuk development lokal, gunakan [ngrok](https://ngrok.com):

```bash
# Terminal 1: Jalankan ngrok
ngrok http 8000

# Terminal 2: Set webhook dengan URL ngrok
php artisan telegram:webhook https://your-ngrok-url.ngrok.io/telegram/webhook
```

### 7. Jalankan Bot

```bash
# Untuk development
php artisan serve

# Atau gunakan queue worker jika menggunakan async
php artisan queue:work
```

## 📁 Struktur Project

```
KopiBot/
├── app/
│   ├── Models/
│   │   ├── Order.php
│   │   ├── OrderSession.php
│   │   └── Payment.php
│   └── Telegram/Commands/
│       ├── KopiCommand.php
│       ├── MauCommand.php
│       ├── BerangkatCommand.php
│       ├── BayarCommand.php
│       ├── LunasCommand.php
│       └── HelpCommand.php
├── config/
│   └── telegram.php
├── database/
│   └── migrations/
├── routes/
│   └── telegram.php
├── storage/
│   └── qris.jpg (upload QRIS Anda di sini)
└── .env
```

## 🎯 Command List

| Command | Deskripsi |
|---------|-----------|
| `/kopi` | Buka sesi order baru |
| `/mau [jenis]` | Daftar pesanan kopi |
| `/berangkat` | Claim sebagai volunteer |
| `/bayar` | Kirim QRIS payment |
| `/lunas @user` | Tandai sudah bayar |
| `/help` | Tampilkan bantuan |

## 🔧 Konfigurasi Tambahan

### Upload QRIS

Simpan gambar QRIS Anda di `storage/qris.jpg` atau update path di `.env`:

```env
QRIS_IMAGE_PATH=path/to/your/qris.jpg
```

### Testing

```bash
# Jalankan tests
php artisan test
```

## 📝 License

MIT License

## 👨‍💻 Developer

Dibuat untuk memudahkan order kopi bersama! ☕

---

**Happy Coding & Happy Coffee!** ☕🚀
