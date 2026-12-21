# Teh Erma Snack

Online store and back office for a snack business in Cilacap, Indonesia. It runs in production at https://tehermasnack.id.

Laravel 13, Filament 5, Livewire, Alpine, Tailwind and MySQL. The interface and most code comments are in Indonesian.

## What it does

- **Shop:** catalogue, product pages, cart, checkout and order status for guests.
- **Payments:** Midtrans Snap and QRIS. The webhook checks the signature, and the order state changes in one place (`PaymentService`).
- **Shipping:** courier rates from RajaOngkir, with a daily quota and a cache.
- **Back office (Filament):** orders, stock per location with expiry dates, purchases, production, cash book, consignment, tax and sales reports.
- **Point of sale:** a cashier flow with shifts.
- **Android apps:** an API and push notifications (Firebase Cloud Messaging) for the three apps. The apps are in another repository.

## Where to look first

| Path | What it shows |
|---|---|
| `app/Services/Midtrans`, `app/Services/PaymentService.php` | Payment flow, webhook and cancellation |
| `app/Services/StockService.php` | Row locks, first-expired-first-out stock |
| `app/Services/CheckoutService.php` | One transaction from cart to order |
| `app/Filament` | Admin panel with access rules per role |
| `tests/Feature` | Tests for payments, stock, orders and every admin resource |

## Run it

You need PHP 8.4 or newer, Composer, Node.js 22 or newer, and MySQL.

```bash
composer install
npm install && npm run build
cp .env.example .env          # set APP_ENV=local, APP_URL and the DB_* values
php artisan key:generate
php artisan migrate --seed
php artisan serve
php artisan test              # uses SQLite in memory
```

Payments and courier rates need your own Midtrans sandbox and RajaOngkir keys.

## About this repository

This is a public copy of the Laravel app from a private repository. The commits, dates and code changes are the original ones. I shortened the
commit messages and left out the deployment notes, a few business notes and the Android apps.
