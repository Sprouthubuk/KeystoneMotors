# Keystone Motor Sales — website

Two apps:

| Folder | What it is | Runs on |
|---|---|---|
| `backend/` | Laravel 13 + Filament 5 admin panel and JSON API | PHP 8.3+, MySQL (or SQLite) |
| `frontend/` | Astro 7 public website, server-rendered | Node 22+ |

The website reads everything from the API on each request (with a few seconds of caching), so anything Nick changes in the admin shows on the site straight away. No rebuilds needed.

```
Visitor ──> Astro (keystonemotorsales.co.uk) ──server-side──> Laravel API (/api/v1)
                │                                                   ▲
                └── forms post from the browser ────────────────────┘
Nick ──> Filament admin (admin.keystonemotorsales.co.uk/admin)
```

---

## Run it locally

**Backend**

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed            # tables + starter warranty FAQs
php artisan db:seed --class=DemoSeeder  # OPTIONAL: example cars and reviews (local only)
php artisan storage:link
php artisan make:filament-user        # create your admin login
php artisan serve                     # http://localhost:8000/admin
```

**Frontend**

```bash
cd frontend
npm install
cp .env.example .env
npm run dev                           # http://localhost:4321
```

**Tests:** `cd backend && php artisan test` (admin screens render, settings save, filters, hidden sold cars, emails, rate limits, creating a car through the admin form).

---

## What Nick can do in the admin (`/admin`)

**Showroom**
- **Cars**: add, edit, duplicate, delete. Drag-and-drop photos (reordered by dragging, first photo is the main one, built-in crop/rotate). Specs, price, "was" price, badge (Just arrived, Premium, Reduced…), description, key features, MOT and history.
  Status: *For sale*, *Reserved* (stays on the site with a Reserved badge), *Sold* (taken off the site), *Draft* (hidden).
  Quick actions on each row: *Mark reserved*, *Mark sold*, *Put back on sale*, *View on website*. Toggle "Home page" to feature a car in Latest Arrivals.
- **Enquiries**: every car enquiry, contact message and sell/part-ex valuation (with photos), with a *New / Contacted / Closed* status and private notes. Badge in the menu shows how many are new. Each one is also emailed to the business.

**Website**
- **Site content & settings**: phone, email, address, socials, opening hours, map, company number; home page hero text and **showroom photo**; "Why Keystone" text, photo and stats; About page; Sell page; warranty length, what's covered and claim steps; Google title/description and share image; where enquiry emails go.
- **Reviews**: add/edit, drag to reorder, show/hide. These feed the home page slider.
- **FAQs**: warranty questions, drag to reorder.

**Account**: admin users, plus *Profile* to change his own password. Password reset by email is enabled.

Dashboard shows cars for sale and stock value, reserved, sold this month, new enquiries, and the latest enquiries.

Photos are automatically resized to fast-loading WebP copies (800px and 1800px) when a car is saved.

---

## The front end

Pages: Home, Showroom (`/showroom`), each car (`/showroom/2021-ford-kuga-…`), Sell / Part Ex, Warranty, About, Contact, Privacy, plus 404 and a fallback page if the API is unreachable.

**Motion**
- Home page opening: the showroom photo settles in while the headline wipes in on the logo's slant, then the buy/sell panel slides in. (Until the showroom photo is uploaded, slow slanted light streaks stand in.)
- Page changes use view transitions; the header stays put.
- A car's photo glides from its showroom card into the gallery on its own page.
- Showroom filters apply instantly and cards move to their new positions.
- Smooth scrolling (Lenis), a header that tucks away when scrolling down, a one-time stat count-up and a metallic sheen on gold buttons.
- All motion is switched off for visitors who ask their device for reduced motion.

**SEO**: per-page titles and descriptions, canonical URLs, Open Graph images, `AutoDealer` structured data, `Car` + `Offer` data on every car page, `FAQPage` on the warranty page, `/sitemap.xml` (includes every car) and `/robots.txt`.

**Forms** post straight to the API: a hidden honeypot field and a minimum time-on-page block bots, and the API limits each visitor to 5 a minute / 40 a day.

---

## Deploying

Recommended layout: `keystonemotorsales.co.uk` → Astro, `admin.keystonemotorsales.co.uk` → Laravel.

### Backend (Laravel)

1. PHP 8.3+ with `intl`, `gd` (with WebP), `pdo_mysql`, `zip`. Point the web root at `backend/public`.
2. `.env`:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://admin.keystonemotorsales.co.uk
   FRONTEND_URL=https://keystonemotorsales.co.uk
   CORS_ALLOWED_ORIGINS=https://keystonemotorsales.co.uk,https://www.keystonemotorsales.co.uk
   DB_CONNECTION=mysql
   DB_HOST=… DB_DATABASE=… DB_USERNAME=… DB_PASSWORD=…
   MAIL_MAILER=smtp
   MAIL_HOST=… MAIL_PORT=587 MAIL_USERNAME=… MAIL_PASSWORD=…
   MAIL_FROM_ADDRESS=noreply@keystonemotorsales.co.uk
   MAIL_FROM_NAME="Keystone Motor Sales"
   ```
3. ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --force --seed
   php artisan storage:link
   php artisan make:filament-user
   php artisan optimize
   php artisan filament:optimize
   ```
   **Don't** run `DemoSeeder` in production.
4. Raise upload limits for car photos: `upload_max_filesize = 16M`, `post_max_size = 128M`.

### Frontend (Astro)

1. `.env` (read at runtime, so it can change without rebuilding):
   ```
   API_URL=https://admin.keystonemotorsales.co.uk/api/v1
   PUBLIC_API_URL=https://admin.keystonemotorsales.co.uk/api/v1
   SITE_URL=https://keystonemotorsales.co.uk
   ```
2. ```bash
   npm ci
   npm run build
   HOST=127.0.0.1 PORT=4321 node dist/server/entry.mjs   # keep alive with pm2 / systemd
   ```
3. Put nginx (or Caddy) in front, proxying to port 4321. Cache `/_astro/*` for a year (the filenames are hashed).

Any Node host works (Forge, Ploi, a VPS, Railway, Render). Laravel Forge can host both apps on one server.

---

## Before launch

- Fill in **Site content & settings** with the real phone, email, address, hours, socials and map.
- Upload the **showroom photo** (home hero), a photo for "Why Keystone" and the About page.
- Replace the warranty cover list and FAQs with Nick's actual terms.
- Add real reviews (the demo ones are examples).
- Add real stock (the demo cars only exist if `DemoSeeder` was run).
