# Lunar Cart Demo

A minimal Laravel 11 + Lunar Core storefront that renders products with Blade, plain CSS/JS, and shows the cart as a slide-in drawer. The project skips any admin panel (Filament/Lunar admin) – demo catalog data is created by a seeder.

## Setup

1. Install dependencies:
   ```bash
   composer install
   npm install
   ```
2. Copy `.env.example` to `.env`, set `APP_KEY` and configure your DB (SQLite or MySQL both work).  
   ```bash
   php artisan key:generate
   ```
3. Run migrations (vendor Lunar migrations are auto-loaded):
   ```bash
   php artisan migrate
   ```
4. Seed demo data:
   ```bash
   php artisan db:seed --class=DemoStoreSeeder
   ```

## Running the app

- Serve the app: `php artisan serve`
- Storefront: `GET /` – lists seeded products with “Add to cart” forms.
- Cart drawer API (CSRF-protected, lives under `/api/cart/*`):
  - `POST /api/cart/lines`
  - `PATCH /api/cart/lines/{line}`
  - `DELETE /api/cart/lines/{line}`
  - `DELETE /api/cart`
  - `GET /api/cart/summary`

## Frontend notes

- Markup is pure Blade/HTML (`resources/views/**`), styles live in `public/css/app.css`, and behavior in `public/js/app.js`.
- The cart button in the header opens a right-side drawer that fetches `GET /api/cart/summary`, updates counts/totals, and lets you change quantities or remove lines via fetch calls.
- No CSS/JS frameworks are used.

## Swagger / OpenAPI

- Docs path: `/api/documentation`
- Regenerate after code changes:  
  ```bash
  php artisan l5-swagger:generate
  ```

## Testing

Run the full suite (uses in-memory SQLite by default per `phpunit.xml`):
```bash
php artisan test
```

## What’s included

- Demo catalog seeder with a channel, currency, tax setup, and three products/variants (`database/seeders/DemoStoreSeeder.php`).
- CartService using Lunar `CartSession` for add/update/remove/clear/summary.
- Cart drawer UI with responsive slide-in + overlay, all in plain CSS/JS.
- Feature + unit tests for cart calculations and API endpoints.
