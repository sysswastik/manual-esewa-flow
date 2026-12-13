<div align="center">

# Manual eSewa Flow

**A free, open-source Paymenter gateway extension for accepting eSewa payments in Nepal**

[![Version](https://img.shields.io/badge/version-2.2.0-brightgreen?style=flat-square)](https://github.com/sysswastik/manual-esewa-flow/releases)
[![License](https://img.shields.io/badge/license-MIT-blue?style=flat-square)](LICENSE)
[![Paymenter](https://img.shields.io/badge/Paymenter-v1+-orange?style=flat-square)](https://paymenter.org)
[![PHP](https://img.shields.io/badge/PHP-8.2+-purple?style=flat-square)](https://php.net)
[![By](https://img.shields.io/badge/by-Ditrey%20Development-1a9b8a?style=flat-square)](https://github.com/sysswastik)

<br/>

> Accept eSewa payments without a Merchant API. Customers upload proof, admins verify it in the Admin Panel — fully plug-and-play.

</div>

---

## Overview

Manual eSewa Flow is a Paymenter gateway extension that enables manual eSewa payment collection for personal eSewa accounts. No API keys, no webhooks, no Merchant account required.

Customers pay via eSewa Send Money or QR scan, upload a screenshot with their Transaction ID, and your team verifies it through the dedicated **eSewa Payment Proof** section in the Admin Panel sidebar — which registers itself automatically with zero core file edits.

---

## Key Features

| | Feature | Detail |
|---|---|---|
| ⚡ | Zero-CMD install | Table, storage directory, and `.htaccess` created automatically on first boot |
| 🔳 | Official QR support | Paste your eSewa app QR image URL — no "Unsupported QR" errors |
| 📋 | eSewa ID copy block | Shown when no QR is set — ID, amount, and remarks each have a 1-click copy button |
| 📸 | 9-layer secure upload | MIME, magic-byte, GD pixel re-encode, dimensions, UUID filename, private storage |
| 🛡️ | Admin proof viewer | Dedicated sidebar page — screenshot modal, approve & reject with reason |
| ♻️ | Re-submission | Customers can re-submit after a rejection with a new screenshot and Transaction ID |
| 🚫 | Zero payment bypass | `ExtensionHelper::addPayment()` is never called — all confirmations are manual |
| 🌙 | Dark / Light theme | Auto-detects system preference |

---

## Installation

**No terminal commands required on fresh installs.**

1. Extract the release ZIP to `/var/www/paymenter/extensions/Gateways/ManualEsewaFlow/`
   - The folder name must be exactly `ManualEsewaFlow`
2. Run `composer dump-autoload` from the Paymenter root
3. Run `php artisan optimize:clear`
4. Go to **Admin → Gateways → Add Gateway → Manual eSewa Flow**
5. Configure your eSewa ID, Merchant Name, and optionally a QR image URL
6. The database table and storage directory are created automatically on the first page load

---

## Configuration

| Setting | Required | Description |
|---|---|---|
| Merchant Name | ✅ | Your name shown to customers on the payment page |
| eSewa ID | ✅ | Your eSewa mobile number e.g. `9800000000` |
| Show QR Code | Optional | Enables the QR section on the payment page |
| Official eSewa QR Image URL | Optional | Direct URL to your eSewa app QR image. If blank, the eSewa ID copy block is shown instead |
| Order ID Prefix | Optional | Prepended to invoice ID in payment remarks, e.g. `INV-` |
| Confirmation ETA | Optional | Estimated review time shown to customers, e.g. `24 hours` |
| Allow Foreign Currency | Optional | Accept non-NPR invoices (amount treated as NPR) |
| Minimum Amount (NPR) | Optional | Hide gateway if invoice total is below this |
| Maximum Amount (NPR) | Optional | Hide gateway if invoice total exceeds this |

---

## How Payment Verification Works

**Customer flow**

1. Customer clicks Pay on a pending invoice
2. Payment page shows eSewa ID with 1-click copy (or official QR if configured)
3. Customer pays via eSewa app → Send Money (or Scan QR)
4. Customer uploads their payment screenshot and enters the eSewa Transaction ID
5. Status shows **Verification Pending**

**Admin flow**

1. Admin opens **Admin Panel → Manual Esewa Flow → Esewa Payment Proof**
2. View full screenshot in a modal with transaction details
3. Click **Approve** to mark the proof as accepted
4. Click **Reject** with a reason — the customer can then re-submit
5. After approving, manually add a Transaction on the Invoice to mark it paid

> Approval never automatically marks the invoice paid. This is intentional — it prevents any payment bypass.

---

## Updating

```bash
cd /var/www/paymenter/extensions/Gateways/ManualEsewaFlow
git pull

cd /var/www/paymenter
composer dump-autoload
php artisan optimize:clear
```

No manual migration needed — the versioned auto-migration handles schema updates on next boot.

---

## Security Highlights

| Layer | Protection |
|---|---|
| Zero payment bypass | `ExtensionHelper::addPayment()` never called anywhere |
| File MIME | Laravel validation + `finfo_file()` magic-byte check |
| File size | 5 KB min — 3 MB max (server + client enforced) |
| Dimensions | 100×100 min — 4096×4096 max (decompression bomb prevention) |
| Payload strip | GD blank canvas + `imagecopyresampled()` destroys all EXIF and embedded code |
| Storage | `storage/app/esewa_proofs/` outside webroot with `.htaccess` deny-all |
| Image URL | 16-char random token — `62^16 ≈ 4.7×10²⁸` combinations |
| Admin access | Proof viewer requires `hasPermission('*')` |
| Rate limiting | GET `20/min` · POST `5/min` |
| CSRF | Present on all forms |

---

## Requirements

- PHP 8.2+
- GD extension enabled
- Paymenter v1+
- MySQL / MariaDB 5.7+

---

## License

MIT © 2024 [SysSwastik](https://github.com/sysswastik) / Ditrey Development

---

<div align="center">
  <sub>Built for Nepal's hosting community 🇳🇵 &nbsp;·&nbsp; Ditrey Development</sub>
</div>
