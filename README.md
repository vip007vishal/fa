# FOX APPARELS — Fashion Storefront, Style Studio & Retail Management

Built with **PHP 8.2**, **CodeIgniter 4**, **MySQL (`utf8mb4` / InnoDB)**, HTML, CSS, vanilla JavaScript, jQuery and AJAX. No front-end build step.

> **Business model:** product browsing, three-piece outfit styling, cart, order submission, inventory and order tracking. **No payment integration** by design.

---

## Core Experiences

1. **Storefront (`/`, `/shop`, `/collections`, `/product/{slug}`)**
   - Ivory and charcoal palette with champagne as an accent; Cormorant Garamond and Manrope.
   - Editorial hero, brand marquee, rails and edits, mega menu, quick view, AJAX search and filters, wishlist, slide-over bag.
   - Styles: `fox-design.css` (shared), `fox-home.css`, `fox-pages.css`, `fox-studio.css`.

2. **FOX Style Studio (homepage and `/shop`)**
   - Three independent garment reels (top, bottom, footwear) driven by drag, touch, arrows, keyboard and horizontal wheel: `fox-reel.js` (movement) and `fox-studio.js` (selection, bag, saved looks).
   - Real product photography only, backed by MySQL products, variants, sizes and stock.
   - Shuffle all or one row, locks, moods, women/men, automatic or manual backdrop (6 themes), **Add the look** (three cart lines) and **Save the look** (signed-in customers).

3. **Administration Application (`/admin`)**
   - Deep charcoal sidebar + warm ivory workspace.
   - Real-time MySQL KPIs (orders, submitted order value, published products, low/out-of-stock variants).
   - Product & category management, variant-level inventory with atomic adjustments, movement logs, and CSV export.
   - Order processing, status history, courier/tracking entry, Style Studio & theme management, Homepage CMS, coupons, newsletter subscribers, and audit logs.

---

## Setup & Deployment Instructions

### Requirements
- PHP 8.1+ (tested on PHP 8.2.12) with `intl`, `mbstring`, `mysqli`, `json`, `openssl`, `fileinfo`
- Composer 2.x
- MySQL 8.0+ / MariaDB 10.4+

### Installation
1. Install PHP dependencies:
   ```bash
   composer install
   ```
2. Configure `.env`:
   - Copy `env` to `.env`
   - Set `app.baseURL = 'http://localhost:8080/'`
   - Set `database.default.*` (`hostname = 127.0.0.1`, `database = fox_apparels`, `username = root`, `password = `, `DBDriver = MySQLi`, `charset = utf8mb4`, `DBCollat = utf8mb4_unicode_ci`)
   - Generate encryption key:
     ```bash
     php spark key:generate
     ```
3. Create database and run migrations & seeders:
   ```bash
   php spark migrate
   php spark db:seed FoxApparelsSeeder
   ```
   On an existing database run `php spark migrate` then `php spark db:seed StockCatalogueSeeder`.
4. Launch the development server:
   ```bash
   php spark serve --port=8080
   ```

### Garment images
Originals live in `stock_images/` and are never modified. `python tools/process_stock_images.py` (Python with Pillow) writes web versions to `public/assets/images/garments/` and the manifest `app/Database/Seeds/garment_manifest.json`. New garments can also be added in **Admin → FOX Style Studio** (transparent PNG or WebP).

**Before launch:** the usage rights for these images are not confirmed, and the seeded prices and stock levels are starting values.

### Seeded Accounts (Development Only — Change Before Production)
- **Admin (`/admin/login`):** `admin@foxapparels.com` / `FoxAdmin@2026!`
- **Customer (`/account/login`):** `arjun.mehta@example.com` / `FoxCustomer@2026!`
- **Privilege Codes:** `FOX10` (10% off above ₹2,500), `ATELIER500` (₹500 off above ₹4,999)

### Running Tests
```bash
vendor\bin\phpunit
```
Tests write orders to the database named by `database.tests.database` in `.env`; point it at a development database.
