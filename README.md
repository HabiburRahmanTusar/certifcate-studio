# Certificate Studio — Multi-Program Certificate Generation & Distribution

A standalone, zero-dependency **PHP + SQLite** platform for generating, verifying, and emailing **KB-sized PDF certificates** across multiple programs, workshops, seminars, and conferences.

---

## Key Features

- **Multi-Program Management**: Create and manage unlimited programs, each with its own certificate title, body copy (supporting `{{name}}`, `{{program}}`, `{{organization}}`, `{{role}}`, `{{date}}`, `{{venue}}`, `{{sl}}`), colors, logos, custom background, serial prefix (`AIQE-26-0001`), and email copy.
- **Dynamic Signatories (1 to 3)**: Add 1, 2, or 3 signatories per program with name, designation, organization, and transparent PNG/JPG signature uploads.
- **KB-Sized PDF Engine (`CertificatePdf`)**: Pure-PHP PDF 1.4 vector generator with FlateDecode compression and Type1 fonts:
  - Built-in vector templates (`classic`, `modern`, `executive`) typically produce **20 KB – 80 KB** PDFs.
  - Uploaded logos/signatures are resized & compressed via GD (`ImageOptimizer`), and custom backgrounds are compressed to compact JPEGs so PDFs remain in KB, never MB.
- **Pure-PHP Vector QR Verification**: Every certificate embeds a scannable vector QR code linking directly to `/verify/{sl_code}` (and optional public PDF download).
- **Participant & Bulk CSV Workflow**: Add participants manually or import via CSV, auto-generate unique SL numbers, approve individually or in bulk, download all approved certificates as a single `.zip`, or send single/bulk emails via SMTP or PHP `mail()`.

---

## Quick Start (Local)

1. Double-click `serve.bat` inside `certificate-studio/`, or run:
   ```bash
   php -S localhost:8090 -t public
   ```
2. Open:
   - **Public Verification Portal**: `http://localhost:8090/`
   - **Admin Studio Login**: `http://localhost:8090/login`
   - **Default Credentials**: `admin` / `admin123` (change immediately under **Change Password**).

---

## Hosting on cPanel / Apache

1. Ensure PHP **7.2 – 8.3+** with `pdo_sqlite`, `gd`, `zlib`, `zip`, `mbstring`, and `openssl` extensions enabled.
2. Upload the `certificate-studio/` contents and point your domain/subdomain document root to `certificate-studio/public/` (recommended) or use the root `.htaccess` forwarder (which also blocks direct HTTP access to `app/` and `storage/`).
3. Ensure `storage/` and `public/uploads/` are writable (`755` or `775`).
4. Configure your SMTP server under **Global & SMTP** in the admin sidebar and run **Send Test Email** before bulk emailing participants.

---

## CSV Import Columns

Supported column headers (case-insensitive):
- `full_name` (required)
- `certificate_name` (optional; defaults to `full_name`)
- `email`
- `phone`
- `organization`
- `designation`
- `role` (defaults to `Participant`)
- `extra_info`
- `sl_code` (optional; auto-generated from the program's prefix if blank)
