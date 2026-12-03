# FOX APPARELS — Luxury Menswear Storefront, Style Studio & Retail Management System

A complete luxury fashion e-commerce platform built with **PHP 8.2**, **CodeIgniter 4**, **MySQL (`utf8mb4` / InnoDB)**, **HTML5**, **CSS3**, **JavaScript**, **jQuery**, **AJAX**, and **Three.js**.

> **Business Model:** Product browsing, interactive 3-piece outfit styling (FOX Style Studio), cart, customer order submission, inventory management, and order tracking. **No payment integration** is included by design.

---

## Core Experiences

1. **Luxury Fashion Storefront (`/`, `/shop`, `/collections`, `/product/{slug}`)**
   - Brand palette: Obsidian Black (`#10100F`), Deep Charcoal (`#24221E`), Graphite (`#302D28`), Smoked Espresso (`#30251F`), Warm Ivory (`#F2EBDD`), Champagne Stone (`#D8C9AE`), Antique Gold (`#B69A61`), Champagne Gold (`#D6BD85`).
   - Cormorant Garamond + Manrope editorial typography, cinematic intro, infinite brand marquee, paper-unfolding product card reveals, mega-menu, debounced AJAX search, wishlist, and slide-over mini-cart.
   - Subtle Three.js architectural prism in the hero (`public/assets/js/fox-three.js`) with `prefers-reduced-motion` support.

2. **FOX Style Studio (Homepage & `/shop` Hero)**
   - Three independently scrollable garment tracks: **01 — TOP**, **02 — BOTTOM**, **03 — FOOTWEAR**.
   - 36 transparent RGBA `1200×1500` garment cutouts (PNG + WebP) backed by live MySQL products, variants, sizes, and stock.
   - Deterministic **Contrast-Aware Luxury Background** engine across 7 themes (Obsidian, Charcoal, Graphite, Smoked Espresso, Warm Ivory, Champagne Stone, Bronze Editorial) + manual override & `Auto` restore.
   - Smart **Shuffle Look**, per-slot **Shuffle**, **Lock** toggles, **Style Moods**, **Save Look**, and transactional **Add the Look to Bag**.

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
4. Launch the development server:
   ```bash
   php spark serve --port=8080
   ```

### Seeded Accounts (Development Only — Change Before Production)
- **Admin (`/admin/login`):** `admin@foxapparels.com` / `FoxAdmin@2026!`
- **Customer (`/account/login`):** `arjun.mehta@example.com` / `FoxCustomer@2026!`
- **Privilege Codes:** `FOX10` (10% off above ₹2,500), `ATELIER500` (₹500 off above ₹4,999)

### Running Tests
```bash
vendor\bin\phpunit
```
