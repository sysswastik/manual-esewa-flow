<div align="center">

<img src="assets/logo.png" alt="Manual eSewa Flow" width="80" />

# Manual eSewa Flow

**A free, open-source Paymenter gateway extension for accepting eSewa payments from Nepal**

[![Version](https://img.shields.io/badge/version-2.0.0-brightgreen?style=flat-square)](https://github.com/sysswastik/manual-esewa-flow/releases)
[![License](https://img.shields.io/badge/license-MIT-blue?style=flat-square)](LICENSE)
[![Paymenter](https://img.shields.io/badge/Paymenter-v1%20Beta%2FStable-orange?style=flat-square)](https://paymenter.org)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-purple?style=flat-square)](https://php.net)
[![Studio](https://img.shields.io/badge/by-Ditrey%20Development-black?style=flat-square)](https://github.com/sysswastik)

<br/>

> Accept eSewa payments manually — no Merchant API needed.
> Customers upload payment proof, admins verify via the invoice panel.

</div>

---

## Features

| Feature | Detail |
|---|---|
| 🟢 eSewa ID + Copy button | Displayed prominently on payment page |
| 📱 Deep-link button | Opens eSewa app pre-filled with amount & remarks |
| 🔳 QR Code | Optional — scan in eSewa app |
| 📸 Proof upload | Customer submits screenshot + Transaction ID |
| 🔒 9-layer file security | MIME, magic-byte, GD re-encode, dimension check, UUID storage |
| 🛡️ Admin proof viewer | Screenshot preview + approve/reject in invoice panel |
| ♻️ EXIF strip | GD pixel re-encode destroys all metadata and polyglot payloads |
| 🔑 Token URLs | 16-char random token — not enumerable (`62^16` combinations) |
| 🚫 Zero payment bypass | `addPayment()` never called — admin-only confirmation |
| 🌙 Dark / Light theme | Auto-detects system preference |

---

## How It Works

```
Customer                        Admin
────────                        ─────
1. Click Pay on invoice
2. See eSewa ID, QR, steps
3. Pay via eSewa app            ← Admin checks eSewa transaction history
4. Upload screenshot + Txn ID
5. "Verification Pending"       ← Admin opens Invoice → eSewa Proofs tab
                                ← Admin views screenshot in modal
                                ← Admin clicks Approve / Reject
                                ← Admin marks invoice as Paid manually
```

---

## Installation

### Option 1 — Git Clone (Recommended)

```bash
git clone https://github.com/sysswastik/manual-esewa-flow.git \
    /var/www/paymenter/extensions/Gateways/ManualEsewaFlow
```

### Option 2 — Download ZIP

1. Download from [Releases](https://github.com/sysswastik/manual-esewa-flow/releases)
2. Extract to `/var/www/paymenter/extensions/Gateways/ManualEsewaFlow/`
3. Folder name must be exactly `ManualEsewaFlow`

---

## Registration

Run these commands after every install or update:

```bash
cd /var/www/paymenter

# 1. Register classes with Composer
composer dump-autoload

# 2. Run database migrations
php artisan migrate --path=extensions/Gateways/ManualEsewaFlow/database/migrations --force

# 3. Clear all caches
php artisan optimize:clear
```

Then go to **Admin → Gateways → Add Gateway → Manual eSewa Flow**.

---

## Configuration

| Setting | Required | Description |
|---|---|---|
| Merchant Name | ✅ | Your name shown to customers |
| eSewa ID | ✅ | Your eSewa mobile number e.g. `9800000000` |
| Show QR Code | Optional | Scannable QR on payment page |
| Order ID Prefix | Optional | e.g. `INV-` |
| Confirmation ETA | Optional | e.g. `24 hours` |
| Allow Foreign Currency | Optional | Accept non-NPR (treated as NPR) |
| Minimum Amount (NPR) | Optional | Hide gateway below this amount |
| Maximum Amount (NPR) | Optional | Hide gateway above this amount |

---

## Security

| Layer | Protection |
|---|---|
| Zero payment bypass | `ExtensionHelper::addPayment()` never called |
| Ownership | `abort(403)` if `user_id !== auth()->id()` |
| File MIME | Laravel validation + `finfo_file()` magic-byte check |
| File size | 5 KB min — 3 MB max (server + client enforced) |
| Dimensions | 100×100 min — 4096×4096 max (decompression bomb block) |
| Payload strip | GD blank canvas + `imagecopyresampled()` re-encode |
| Storage | `storage/app/esewa_proofs/` (outside webroot) |
| Image URL | 16-char random token — `62^16 ≈ 4.7×10²⁸` combinations |
| Rate limiting | GET `20/min` · POST `5/min` |
| CSRF | `@csrf` on all forms |
| Headers | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` |

---

## Admin Proof Viewer

After a customer submits proof:

**Admin → Invoices → [Invoice] → Edit → "eSewa Payment Proofs" tab**

- View full screenshot in modal
- See Transaction ID, customer name, email, amount, timestamp
- **Approve** or **Reject** with reason
- Status badge updates (Pending → Approved / Rejected)
- Record persists permanently

---

## Directory Structure

```
ManualEsewaFlow/
├── ManualEsewaFlow.php                          ← Main gateway class
├── routes.php                                   ← 3 secured routes
├── Models/
│   └── EsewaPaymentProof.php                   ← Proof model
├── Http/Controllers/
│   ├── EsewaPaymentController.php              ← Payment page + submission
│   └── EsewaProofImageController.php           ← Token-based image server
├── Admin/RelationManagers/
│   └── EsewaProofsRelationManager.php          ← Filament admin tab
├── database/migrations/
│   ├── 2026_12_01_..._create_esewa_..._table.php
│   └── 2026_12_02_..._add_access_token_...php
├── resources/views/
│   └── pay.blade.php                           ← Full payment UI
├── assets/
│   ├── payment-page.png                        ← Screenshot
│   └── admin-proof.png                         ← Screenshot
├── README.md
└── LICENSE
```

---

## Requirements

- PHP 8.1+
- GD extension enabled (`php -m | grep -i gd`)
- Paymenter v1 Beta or Stable
- MariaDB / MySQL 5.7+

---

## Updating

```bash
cd /var/www/paymenter/extensions/Gateways/ManualEsewaFlow
git pull

cd /var/www/paymenter
composer dump-autoload
php artisan migrate --path=extensions/Gateways/ManualEsewaFlow/database/migrations --force
php artisan optimize:clear
```

---

## Contributing

Pull requests and issues are welcome.

---

## License

MIT © 2024 [SysSwastik](https://github.com/sysswastik) / Ditrey Development

---

<div align="center">
  <sub>Built for Nepal's hosting community 🇳🇵</sub>
</div>
