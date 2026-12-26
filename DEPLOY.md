# Cloud Deployment Guide (Railway — Free / Production PHP 8.2 + MySQL + Gmail SMTP)

Your project is 100% pre-configured for **1-click Docker deployment** on **Railway** (with automatic MySQL schema import on first boot!).

## Step 1: Push to GitHub
Push this folder to a GitHub repository (secrets in `config/local.php` are automatically excluded by `.gitignore`).

## Step 2: Deploy on Railway (railway.app)
1. Sign in to **https://railway.app** with your GitHub account.
2. Click **New Project** → **Deploy from GitHub repo** → select your `coursera-clone` repository.
3. Click **+ New** → **Database** → **Add MySQL** (Railway automatically provisions MySQL).
4. Open your **web service** → **Variables** tab → add:
   - Click **Add Reference** for: `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD` (from the MySQL service).
   - Add your Gmail SMTP variables:
     - `SMTP_HOST` = `smtp.gmail.com`
     - `SMTP_PORT` = `587`
     - `SMTP_USER` = `contactmrzia786@gmail.com`
     - `SMTP_PASSWORD` = `<your Gmail App Password>`
     - `SMTP_FROM_EMAIL` = `contactmrzia786@gmail.com`
5. Go to **Settings → Networking → Generate Domain** to get your live HTTPS URL (e.g., `https://coursera-clone-production.up.railway.app`).

On first boot, `docker-entrypoint.sh` automatically imports `database.sql` (all 5 tables + 6 sample courses + demo accounts) and starts Apache on HTTPS!
