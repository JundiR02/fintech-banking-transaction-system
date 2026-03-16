#  Fintech Banking Transaction System

A full-featured banking transaction system built with Laravel 12, featuring real-time fraud detection, queue-based notifications, and an admin panel for monitoring suspicious activities.

---

##  Table of Contents

- [Features](#features)
- [Tech Stack](#tech-stack)
- [System Architecture](#system-architecture)
- [Security Features](#security-features)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage](#usage)
- [API & Routes](#api--routes)
- [Database Schema](#database-schema)
- [Queue System](#queue-system)
- [Fraud Detection](#fraud-detection)
- [Admin Panel](#admin-panel)
- [Screenshots](#screenshots)

---

##  Features

### Core Banking
-  User registration with automatic bank account creation
-  Top-Up (deposit) with configurable limits
-  Transfer between accounts with dual-entry bookkeeping
-  Withdrawal with balance validation
-  Complete transaction history with pagination

### Security
-  6-digit Transaction PIN (separate from login password)
-  Atomic database transactions with pessimistic locking
-  CSRF protection on all forms
-  Rate limiting (Transfer: 5x/min, Top-Up & Withdraw: 10x/min)
-  Double balance check (before & inside DB lock)

### Fraud Detection & Risk Scoring
-  Rule-based risk scoring engine
-  Automatic account freeze on critical risk score
-  Activity logging for all suspicious events
-  Failed PIN attempt tracking

### Notifications
-  Email notifications via queue for every transaction
-  Beautiful HTML email template
-  Retry mechanism for failed jobs (3x attempts)

### Admin Panel
-  Dashboard with system overview
-  User management with freeze/unfreeze
-  Activity logs with filter by severity & type
-  Per-user transaction & activity detail

---

## 🛠 Tech Stack

| Category | Technology |
|---|---|
| Framework | Laravel 12 |
| Language | PHP 8.3 |
| Database | MySQL (via Laragon) |
| Queue | Laravel Queue (database driver) |
| Email | SMTP via Mailtrap |
| CSS | Tailwind CSS |
| Frontend Build | Vite |

---

##  System Architecture

```
┌─────────────────────────────────────────────────────┐
│                    HTTP Request                      │
└─────────────────┬───────────────────────────────────┘
                  │
         ┌────────▼────────┐
         │  Middleware      │
         │  - Auth          │
         │  - Verified      │
         │  - Throttle      │
         └────────┬────────┘
                  │
         ┌────────▼────────┐
         │   Controller     │
         │  TransactionCtrl │
         └────────┬────────┘
                  │
         ┌────────▼────────┐
         │ FraudDetection   │
         │    Service       │
         │  (Risk Scoring)  │
         └────────┬────────┘
                  │
         ┌────────▼────────┐
         │  Transaction     │
         │    Service       │
         │  DB::transaction │
         │  lockForUpdate() │
         └────────┬────────┘
                  │
         ┌────────▼────────┐
         │  Queue Dispatch  │
         │  Email Job       │
         └────────┬────────┘
                  │
         ┌────────▼────────┐
         │    Response      │
         └─────────────────┘
```

---

##  Security Features

### Atomic Transactions + Pessimistic Locking
```php
DB::transaction(function () {
    $sender = BankAccount::lockForUpdate()->find($id);
    // No race condition possible
});
```

### Risk Scoring Engine
```
Score  0–29  → ALLOW    Transaction proceeds normally
Score 30–69  → WARNING  Transaction logged
Score 70–89  → REVIEW   Account flagged for review
Score 90+    → FREEZE   Account frozen automatically
```

| Rule | Trigger | Score |
|---|---|---|
| Transfer frequency | > 10x / hour | +40 |
| Transfer frequency | > 7x / hour | +20 |
| Unique receivers | > 5 accounts / hour | +35 |
| Unique receivers | > 3 accounts / hour | +15 |
| Total amount | > Rp 20jt / hour | +40 |
| Total amount | > Rp 15jt / hour | +20 |
| Suspicious amount | >= Rp 9jt per transfer | +10 |
| New receiver account | Account < 1 day old | +15 |
| Failed PIN | >= 3x in 10 minutes | Freeze |

### Rate Limiting
```php
RateLimiter::for('transfer', fn() => Limit::perMinute(5)->by($userId));
RateLimiter::for('transactions', fn() => Limit::perMinute(10)->by($userId));
```

---

##  Installation

### Prerequisites
- PHP 8.3+
- Composer
- MySQL
- Node.js 20+
- Laragon (recommended for Windows)

### Steps

```bash
# 1. Clone repository
git clone https://github.com/JundiR02/fintech-banking-transaction-system.git
cd fintech-banking-transaction-system

# 2. Install PHP dependencies
composer install

# 3. Install Node dependencies
npm install

# 4. Copy environment file
cp .env.example .env

# 5. Generate application key
php artisan key:generate

# 6. Run migrations
php artisan migrate

# 7. Build assets
npm run build
```

---

##  Configuration

### `.env` Key Settings

```env
# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=banking_system
DB_USERNAME=root
DB_PASSWORD=

# Queue
QUEUE_CONNECTION=database

# Mail (Mailtrap for development)
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_FROM_ADDRESS="noreply@bankingapp.com"
MAIL_FROM_NAME="Banking App"
```

---

##  Usage

### Running the Application

```bash
# Terminal 1 - Web server
php artisan serve

# Terminal 2 - Queue worker (for email notifications)
php artisan queue:work --tries=3 --timeout=30

# Terminal 3 - Asset watcher (development)
npm run dev
```

### Setting Up Admin Account

```bash
php artisan tinker
App\Models\User::find(1)->update(['is_admin' => true]);
```

### Access URLs

| URL | Description |
|---|---|
| `/register` | Register new user |
| `/login` | Login |
| `/dashboard` | User dashboard |
| `/topup` | Top-up balance |
| `/transfer` | Transfer to another account |
| `/withdraw` | Withdraw funds |
| `/history` | Transaction history |
| `/pin` | Manage transaction PIN |
| `/admin/dashboard` | Admin panel (admin only) |
| `/admin/users` | User management |
| `/admin/activity-logs` | Activity & fraud logs |

---

##  Database Schema

```
users
├── id
├── name
├── email
├── password
├── transaction_pin (hashed)
├── is_admin
└── timestamps

bank_accounts
├── id
├── user_id (FK)
├── account_number (unique, 10 digits)
├── balance (decimal 15,2)
├── status (active/flagged/frozen/closed)
└── timestamps

transactions
├── id
├── reference_number
├── bank_account_id (FK)
├── related_account_id (FK, nullable)
├── type (topup/transfer_in/transfer_out/withdrawal)
├── amount
├── balance_before
├── balance_after
├── status (pending/success/failed)
├── note
└── timestamps

activity_logs
├── id
├── user_id (FK)
├── type (fraud_detected/suspicious_transfer/failed_pin/etc)
├── severity (low/medium/high/critical)
├── description
├── metadata (JSON)
├── ip_address
├── is_resolved
└── timestamps
```

---

##  Queue System

Email notifications are processed asynchronously via Laravel Queue:

```
Transaction completed
       ↓
Job dispatched to database queue (< 1ms)
       ↓
Immediate response to user 
       ↓ (5 seconds later, background)
Queue worker processes job
       ↓
Email sent via Mailtrap SMTP
```

**Failed Job Handling:**
- Max 3 retry attempts
- 30 second timeout per job
- Failed jobs logged to `failed_jobs` table

---

##  Fraud Detection

### How It Works

Every transfer request goes through the fraud engine before processing:

```php
$result = $fraudDetection->checkTransfer($sender, $receiver, $amount);
// Returns: ['score' => 15, 'action' => 'allow', 'reasons' => [...]]
```

### Actions
- **allow** — Transaction proceeds normally
- **warning** — Transaction proceeds, logged to activity_logs
- **review** — Transaction proceeds, account status set to `flagged`
- **freeze** — Transaction blocked, account status set to `frozen`

---

##  Admin Panel

Admin can:
- View system-wide statistics
- Monitor all activity logs filtered by severity/type
- View per-user transaction history
- Manually freeze or unfreeze accounts
- See detailed fraud detection metadata

---

##  Screenshots
> ![alt text](Dashboard.png)
> ![alt text](Topup.png)
> ![alt text](Transfer.png)
> ![alt text](Tariktunai.png)
> ![alt text](RiwayatTransaksi.png)
> ![alt text](AdminPanel.png)
> ![alt text](ActivityLog.png)
> ![alt text](Mailtrap.png)

##  License

This project is open-sourced for portfolio purposes.

---

##  Author

**Muhammad Jundi Robbani**
- GitHub: [@JundiRobbani](https://github.com/JundiR02)

---

> Built using Laravel 12 — for portfolio demonstration purposes.