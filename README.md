# PunchoutFrog

Punch-out (OCI / cXML), PEPPOL punch-out, and **PEPPOL BIS Billing 3.0 e-invoicing** integration service for web shops.

A merchant registers, gets an API key, and either calls the stateless API with cart/invoice data or lets PunchoutFrog broker the punch-out session.

## Requirements

- PHP **8.2+** (developed on 8.5; see note below)
- Composer 2
- SQLite (default) or MySQL/PostgreSQL

## Quick start

```bash
# Linux / macOS / containers
./scripts/serve.sh
```
```powershell
# Windows
./scripts/serve.ps1
```
These install dependencies, create `.env` + app key, set up the database, and start the dev server on `http://localhost:8000`.

### Manual

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate          # SQLite file is created automatically
php artisan serve            # or: composer run serve
```

The real entry point (the framework "main") is `public/index.php`. `php artisan serve` runs it via PHP's built-in server for development.

## Running in production

`php artisan serve` is **dev-only**. In production, point a web server at `public/`:

- **Nginx + PHP-FPM** (recommended) — docroot `public/`, all requests to `index.php`.
- Set `APP_ENV=production`, `APP_DEBUG=false`, then `php artisan config:cache route:cache`.
- Or use **Laravel Sail** (Docker) for prod-parity local dev.

## API

All API routes require an `X-API-Key` header (the key is shown on the dashboard).

### Punch-out payload (stateless)

```
POST /api/v1/punchout/{oci|peppol|cxml}/payload
```
Body: `{ buyer, lines[], currency?, return_url?, render? }`. Returns OCI fields, a PEPPOL Catalogue, or a cXML PunchOutOrderMessage. `render` = `fields` (default) | `inputs` | `page`.

### Brokered punch-out (optional)

```
POST /punchout/{public_id}/login/{oci|peppol|cxml}   # procurement system entry point
POST /punchout/checkout/{token}                        # storefront posts the basket
```
OCI/PEPPOL redirect the buyer to the storefront; cXML performs its PunchOutSetupRequest/Response handshake.

### PEPPOL e-invoicing

```
POST /api/v1/invoices/peppol            # → UBL Invoice XML (BIS Billing 3.0)
POST /api/v1/invoices/peppol?format=base64
```
Body: `{ number, issue_date?, due_date?, currency?, buyer{}, lines[], payment?, seller? }`. The seller defaults to the merchant's account identity.

## Architecture

- `app/Services/Punchout/` — per-protocol drivers (`OciDriver`, `PeppolDriver`, `CxmlDriver`) behind a `PunchoutDriver` strategy + `ProtocolManager`. Wire formats live in the `*Formatter` classes. Add a protocol = add a driver.
- `app/Services/Peppol/InvoiceFormatter.php` — PEPPOL BIS Billing 3.0 invoice builder.

## Tests

```bash
php artisan test
```

## PHP 8.5 note

Laravel 12 officially targets PHP 8.2–8.4. To run on 8.5, `nesbot/carbon` is pinned to `3.8.4` (newer Carbon's signature is incompatible with Laravel's subclass under 8.5's stricter checks). Relax the pin once Laravel/Carbon officially support 8.5.
