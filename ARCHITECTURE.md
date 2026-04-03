# 🏗️ Architecture - KopiBot

Dokumentasi arsitektur dan design pattern KopiBot.

## System Architecture

```
┌─────────────────┐
│  Telegram App   │
│   (User/Group)  │
└────────┬────────┘
         │
         │ HTTPS/Webhook
         ▼
┌─────────────────┐
│   KopiBot       │
│  Laravel App    │
└────────┬────────┘
         │
         │ Eloquent ORM
         ▼
┌─────────────────┐
│    Database     │
│  (SQLite/MySQL) │
└─────────────────┘
```

## Component Architecture

### 1. **Telegram Bot SDK Layer**
   - Library: `irazasyed/telegram-bot-sdk`
   - Lokasi: `config/telegram.php`
   - Fungsi: Handle incoming updates, send messages

### 2. **Commands Layer**
   Lokasi: `app/Telegram/Commands/`

   ```
   KopiCommand      → /kopi (buka sesi)
   MauCommand       → /mau (order kopi)
   BerangkatCommand → /berangkat (volunteer)
   BayarCommand     → /bayar (kirim QRIS)
   LunasCommand     → /lunas (tandai lunas)
   HelpCommand      → /help (bantuan)
   ```

### 3. **Models Layer**
   Lokasi: `app/Models/`

   ```
   OrderSession     → Sesi order (status, volunteer, waktu)
   Order            → Pesanan individual (user, jenis kopi, harga)
   Payment          → Pembayaran (amount, method, proof)
   ```

### 4. **Database Layer**
   Lokasi: `database/migrations/`

   ```
   order_sessions   → Tabel sesi order
   orders           → Tabel pesanan
   payments         → Tabel pembayaran
   ```

## Data Flow

### Flow 1: Buka Sesi Order (/kopi)

```
User → /kopi command
  ↓
KopiCommand::handle()
  ↓
Check existing session
  ↓
Create new OrderSession
  ↓
Send confirmation message
```

### Flow 2: Daftar Pesanan (/mau)

```
User → /mau Latte
  ↓
MauCommand::handle()
  ↓
Validate active session
  ↓
Check existing order
  ↓
Create/Update Order
  ↓
Send confirmation
```

### Flow 3: Volunteer Claim (/berangkat)

```
User → /berangkat
  ↓
BerangkatCommand::handle()
  ↓
Check volunteer availability
  ↓
Update OrderSession (volunteer + status)
  ↓
Generate order list
  ↓
Send summary
```

### Flow 4: Payment (/bayar)

```
Volunteer → /bayar
  ↓
BayarCommand::handle()
  ↓
Verify sender is volunteer
  ↓
Calculate totals
  ↓
Send QRIS image + payment info
```

### Flow 5: Mark Paid (/lunas)

```
Admin → /lunas @username
  ↓
LunasCommand::handle()
  ↓
Find user's order
  ↓
Update Order (is_paid = true)
  ↓
Create Payment record
  ↓
Send confirmation + stats
```

## Database Schema

### order_sessions
```sql
- id (bigint, primary key)
- status (string: open/closed/completed)
- started_at (timestamp)
- closed_at (timestamp, nullable)
- volunteer_user_id (integer, nullable)
- volunteer_username (string, nullable)
- timestamps
```

### orders
```sql
- id (bigint, primary key)
- order_session_id (foreign key)
- user_id (integer)
- username (string)
- coffee_type (string)
- notes (string, nullable)
- price (decimal)
- is_paid (boolean)
- paid_at (timestamp, nullable)
- timestamps
```

### payments
```sql
- id (bigint, primary key)
- order_id (foreign key)
- amount (decimal)
- payment_method (string, nullable)
- payment_proof (string, nullable)
- timestamps
```

## Design Patterns

### 1. **Command Pattern**
   - Setiap bot command adalah class terpisah
   - Extend `Telegram\Bot\Commands\Command`
   - Method `handle()` sebagai entry point

### 2. **Repository Pattern (Implicit)**
   - Eloquent models sebagai data access layer
   - Relationships defined in models

### 3. **Service Pattern (Future)**
   - Dapat ditambahkan untuk business logic kompleks
   - Memisahkan logic dari commands

## Configuration

### Environment Variables
```env
TELEGRAM_BOT_TOKEN       # Bot authentication
TELEGRAM_GROUP_ID        # Target group
QRIS_IMAGE_PATH          # Path ke QRIS
DB_CONNECTION            # Database driver
```

### Telegram SDK Config
```php
config/telegram.php
- bots[]           # Multiple bots support
- default          # Default bot name
- commands[]       # Registered commands
```

## Security Considerations

1. **Webhook Validation**
   - Telegram webhook signature verification
   - Middleware: `telegram.webhook`

2. **Authorization**
   - Volunteer verification (hanya volunteer yang bisa /bayar)
   - Admin-only commands (dapat ditambahkan)

3. **Input Validation**
   - Command arguments validation
   - Username sanitization

## Extensibility

### Menambah Command Baru

1. Buat class di `app/Telegram/Commands/`
2. Extend `Telegram\Bot\Commands\Command`
3. Implementasi `handle()` method
4. Daftarkan di `config/telegram.php`

### Menambah Model Baru

1. Buat migration: `php artisan make:migration`
2. Buat model: `php artisan make:model`
3. Definisikan relationships
4. Jalankan migration

## Performance Optimization

### Current
- Simple queries dengan Eloquent
- SQLite untuk development

### Future Improvements
- Database indexing untuk kolom yang sering di-query
- Caching untuk order summary
- Queue untuk heavy operations
- MySQL untuk production

## Testing Strategy

### Unit Tests
- Command handling logic
- Model relationships
- Database operations

### Integration Tests
- Full command flow
- Webhook handling
- Database transactions

### Manual Testing
- Test semua command di Telegram
- Verify message formatting
- Test edge cases (no session, duplicate orders, etc.)

---

**Version**: 1.0.0  
**Last Updated**: April 3, 2026
