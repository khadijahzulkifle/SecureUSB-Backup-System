# SecureUSB — Backup & Encryption System

A web-based file backup and encryption system built with Laravel 13. Users can back up files, encrypt them using hybrid AES-256-CBC + RSA-2048 cryptography, and decrypt them directly to a USB drive via the browser's File System Access API.

---

## Features

- **File Backup** — Upload files and store them securely on the server
- **Hybrid Encryption** — AES-256-CBC session key wrapped with RSA-2048 per-user keypair
- **USB Drive Integration** — Browser-native folder picker (Chrome/Edge) saves files directly to USB
- **Decryption** — Decrypt from the server backup list or upload your own `.enc` file
- **Admin Panel** — Manage users, view backup/encryption/activity logs, lock accounts
- **Account Protection** — Failed login attempt tracking with account lockout
- **CAPTCHA** — Math-based CAPTCHA on login to prevent brute-force
- **Security Headers** — CSP, X-Frame-Options, HSTS, and more via middleware

---

## Requirements

- PHP 8.3+
- MySQL 5.7+ / MariaDB 10.4+
- Composer 2
- Node.js 18+ & npm (for front-end assets)
- Web server: Laragon, XAMPP, or Apache/Nginx
- OpenSSL extension enabled in PHP

---

## Installation

### 1. Clone the repository

```bash
git clone <repository-url> deeja
cd deeja
```

### 2. Install dependencies

```bash
composer install
npm install && npm run build
```

### 3. Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` and set your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_deeja
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Run migrations and seeders

```bash
php artisan migrate --seed
```

### 5. Start the server

```bash
php artisan serve
```

Visit `http://localhost:8000` in your browser.

---

## Default Accounts

| Role  | Username | Password    |
|-------|----------|-------------|
| Staff | staff01  | Staff@1234! |
| Admin | admin    | Admin@1234! |

---

## Usage Workflow

1. **Backup** — Go to *Backup*, select files, click the USB folder picker (Chrome/Edge), then submit. Files are saved to `USB:\SecureUSB\` and to the server.
2. **Encrypt** — Go to *Encrypt*, select pending backup files, and submit. Encrypted `.enc` files are written to `USB:\SecureUSB\Encrypted\` and the plaintext copy on the USB is removed.
3. **Decrypt** — Go to *Decrypt*:
   - **From Backup List** — Pick a file from your backup history, enter your password, and select the folder to save the decrypted file.
   - **Upload .enc File** — Drag and drop (or browse) any `.enc` file from your USB, enter your password, and select the USB folder.

> **Note:** USB folder saving requires Chrome or Edge (File System Access API). Firefox users can still use the server-side USB detection fallback.

---

## Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/              # Admin panel controllers
│   │   ├── AuthController.php
│   │   ├── BackupController.php
│   │   ├── DashboardController.php
│   │   ├── DecryptionController.php
│   │   └── EncryptController.php
│   └── Middleware/
│       ├── AdminMiddleware.php
│       └── SecurityHeaders.php
├── Models/
│   ├── Backup.php
│   ├── EncryptionKey.php
│   ├── EncryptionLog.php
│   └── User.php
└── Services/
    └── EncryptionService.php   # AES-256-CBC + RSA-2048 logic

resources/views/
├── layouts/app.blade.php       # Main layout with sidebar
├── auth/                       # Login & register pages
├── backup/                     # Backup index & history
├── encrypt/                    # Encrypt page
├── decryption/                 # Decrypt page (list + upload tabs)
├── dashboard/                  # Staff dashboard
└── admin/                      # Admin panel views

routes/web.php                  # All application routes
```

---

## Encryption Details

- **Algorithm**: AES-256-CBC for file content + RSA-2048 for key wrapping
- **Key derivation**: RSA private key is protected by a 32-character derivative of the user's password
- **File format**: `.enc` files are JSON blobs containing the encrypted AES key, IV, ciphertext (base64), and the `key_id`
- **Ownership check**: Decryption validates that the `key_id` inside the `.enc` file belongs to the authenticated user (OWASP A01 compliance)

---

## Security

- Passwords hashed with bcrypt
- CSRF protection on all state-changing routes
- Content Security Policy (CSP) via `SecurityHeaders` middleware
- Input validation at all controller boundaries
- SQL injection protection via Eloquent ORM
- Account lockout after repeated failed login attempts

---

## Tech Stack

| Layer      | Technology                               |
|------------|------------------------------------------|
| Framework  | Laravel 13                               |
| Language   | PHP 8.3                                  |
| Database   | MySQL / MariaDB                          |
| Front-end  | Bootstrap 5, Bootstrap Icons             |
| Crypto     | OpenSSL (via PHP `openssl_*` functions)  |
| File saving | File System Access API (browser)         |
| Dev server | Laragon                                  |
