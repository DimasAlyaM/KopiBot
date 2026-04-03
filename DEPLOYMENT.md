# 🚀 Deployment Guide - KopiBot

Panduan deploy KopiBot ke berbagai platform.

## Opsi Deploy

### 1. Railway (Recommended) ⭐

**Kelebihan:**
- ✅ Support Laravel out-of-the-box
- ✅ Database included
- ✅ Auto-deploy dari GitHub
- ✅ Setup mudah (< 10 menit)

**Langkah-langkah:**

```bash
# 1. Push code ke GitHub
git init
git add .
git commit -m "Initial commit"
git branch -M main
git remote add origin https://github.com/your-username/KopiBot.git
git push -u origin main

# 2. Buka Railway
# https://railway.app

# 3. Deploy dari GitHub
# - Click "New Project"
# - "Deploy from GitHub repo"
# - Pilih repo KopiBot
# - Railway auto-detect Laravel

# 4. Set Environment Variables
# Di Railway Dashboard -> Variables:
TELEGRAM_BOT_TOKEN=your_token
TELEGRAM_GROUP_ID=your_group_id
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-app.railway.app
```

**Cost:** ~$5/bulan

---

### 2. Render (Free Tier)

**Kelebihan:**
- ✅ Free tier tersedia
- ✅ Auto SSL
- ✅ Easy setup

**Langkah-langkah:**

```bash
# 1. Push ke GitHub (sama seperti Railway)

# 2. Buka Render
# https://render.com

# 3. Create New Web Service
# - Connect GitHub repo
# - Build Command: composer install --no-dev
# - Start Command: php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=$PORT

# 4. Set Environment Variables
# Di Render Dashboard -> Environment:
TELEGRAM_BOT_TOKEN=your_token
TELEGRAM_GROUP_ID=your_group_id
APP_ENV=production
APP_DEBUG=false
```

**Cost:** Free (750 hours/bulan) atau ~$7/bulan untuk unlimited

---

### 3. Vercel (Serverless)

**Kelebihan:**
- ✅ Free tier generous
- ✅ Global CDN
- ✅ Auto scaling

**Kekurangan:**
- ⚠️ Perlu adaptasi untuk serverless
- ⚠️ Webhook perlu konfigurasi khusus

**Langkah-langkah:**

```bash
# 1. Install Vercel CLI
npm install -g vercel

# 2. Install Laravel package untuk Vercel
composer require vercel-laravel/vercel

# 3. Publish Vercel config
php artisan vercel:init

# 4. Deploy
vercel

# 5. Set Environment Variables
# Di Vercel Dashboard -> Settings -> Environment Variables
```

**Cost:** Free untuk personal use

---

### 4. Fly.io

**Kelebihan:**
- ✅ Free tier (3 shared VMs)
- ✅ Global deployment
- ✅ Support Docker

**Langkah-langkah:**

```bash
# 1. Install Fly CLI
brew install flyctl

# 2. Login
flyctl auth login

# 3. Launch app
flyctl launch

# 4. Set secrets
flyctl secrets set TELEGRAM_BOT_TOKEN=your_token
flyctl secrets set TELEGRAM_GROUP_ID=your_group_id

# 5. Deploy
flyctl deploy
```

**Cost:** Free (3 VMs kecil) atau pay-as-you-go

---

### 5. Local + Tunnel (Development Only)

**Untuk testing/development:**

#### Ngrok
```bash
# Install ngrok
brew install ngrok

# Jalankan server
php artisan serve

# Expose ke internet
ngrok http 8000

# Set webhook
php artisan telegram:webhook https://your-ngrok-url.ngrok.io/telegram/webhook
```

#### Cloudflare Tunnel (Better)
```bash
# Install cloudflared
brew install cloudflared

# Jalankan server
php artisan serve

# Expose dengan tunnel persisten
cloudflared tunnel --url http://localhost:8000

# Atau buat tunnel permanen
cloudflared tunnel create kopibot
cloudflared tunnel route dns kopibot kopibot.yourdomain.com
cloudflared tunnel run kopibot
```

**Cost:** Free

---

## 🔧 Setup Webhook Setelah Deploy

Setelah deploy, set webhook dengan URL platform Anda:

```bash
# Railway
php artisan telegram:webhook https://your-app.railway.app/telegram/webhook

# Render
php artisan telegram:webhook https://your-app.onrender.com/telegram/webhook

# Vercel
php artisan telegram:webhook https://your-app.vercel.app/telegram/webhook

# Fly.io
php artisan telegram:webhook https://your-app.fly.dev/telegram/webhook
```

---

## ✅ Checklist Deploy

- [ ] Code sudah di-push ke GitHub
- [ ] Environment variables sudah diset
- [ ] Database migration sudah jalan
- [ ] Webhook sudah diset
- [ ] Bot token valid
- [ ] Test semua command di Telegram
- [ ] Monitoring logs aktif

---

## 🔍 Monitoring & Debugging

### Railway
```bash
# View logs di dashboard
# Atau CLI
railway logs
```

### Render
```bash
# Logs di dashboard
# https://dashboard.render.com -> Logs
```

### Vercel
```bash
# View logs
vercel logs your-deployment-url
```

---

## 💰 Cost Comparison

| Platform | Free Tier | Paid Plan | Best For |
|----------|-----------|-----------|----------|
| Railway  | ❌        | $5/bln    | Production |
| Render   | ✅ 750hrs | $7/bln    | Production |
| Vercel   | ✅        | $20/bln   | Serverless |
| Fly.io   | ✅ 3 VMs  | Pay-as-you-go | Global |
| Ngrok    | ✅        | $8/bln    | Dev/Test |

---

## 🎯 Rekomendasi

**Development:**
- Local + Cloudflare Tunnel (Free)

**Production (Budget Minimal):**
- Render Free Tier (Free, 750 hours)
- Railway ($5/bln, worth it)

**Production (Scale):**
- Fly.io (Pay-as-you-go)
- Vercel (Serverless, auto-scale)

---

**Happy Deploying! 🚀☕**
