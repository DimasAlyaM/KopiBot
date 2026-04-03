# Contributing to KopiBot

Terima kasih atas minat Anda untuk berkontribusi di KopiBot! ☕

## Cara Berkontribusi

### 1. Report Bug

Jika menemukan bug, silakan buat issue dengan informasi:
- Deskripsi bug
- Langkah untuk reproduce
- Expected behavior
- Screenshots (jika ada)
- Environment (PHP version, Laravel version, dll)

### 2. Feature Request

Ingin fitur baru? Buat issue dengan:
- Deskripsi fitur
- Use case
- Contoh penggunaan

### 3. Pull Request

Ingin contribute code? Ikuti langkah berikut:

#### Fork & Clone
```bash
git clone https://github.com/your-username/KopiBot.git
cd KopiBot
```

#### Buat Branch
```bash
git checkout -b feature/nama-fitur
# atau
git checkout -b fix/nama-bug
```

#### Development
- Install dependencies: `composer install`
- Buat perubahan code
- Test semua command bot
- Pastikan tidak ada breaking changes

#### Commit & Push
```bash
git add .
git commit -m "feat: tambah fitur X"
git push origin feature/nama-fitur
```

#### Buat Pull Request
- Buka repository di GitHub
- Klik "New Pull Request"
- Isi deskripsi perubahan
- Submit PR

## Code Style

KopiBot mengikuti PSR-12 coding standard. Gunakan Laravel Pint:

```bash
composer require laravel/pint --dev
./vendor/bin/pint
```

## Testing

Sebelum submit PR, pastikan:
- Semua command bot berfungsi
- Tidak ada error di log
- Code mengikuti best practices Laravel

## Code of Conduct

- Bersikap sopan dan profesional
- Hormati kontribusi orang lain
- Fokus pada solusi, bukan masalah

## Questions?

Jika ada pertanyaan, silakan:
- Buat issue di GitHub
- Diskusi di Telegram group (jika ada)

---

**Happy Coding & Happy Coffee!** ☕🚀
