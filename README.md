# Asafo Print POS

Asafo Print POS is a point-of-sale and business-management system built for print businesses. It combines Digital Press, Large Format, DTF Printing, Retail Items and Optional Services in one sale.

Developed by NeniFix.

## Current web stack

- PHP 8.3+ and Laravel 13
- MySQL 8+ for hosted installations
- React 19, TypeScript, Vite and Tailwind CSS 4
- Laravel Sanctum authentication and role-based access
- Dompdf receipt generation

## Core features

- Combined sales across five print-business sections
- Developer, Admin and Staff roles
- Client search, walk-in sales and sales history
- Backend-controlled materials, products and prices
- Receipts, analytics, CRM and protected integrations
- Offline-ready desktop and Android editions

## Default catalog

The source-controlled default catalog is stored at `backend/database/seed-data/default-catalog.json` and contains the current 88 materials and 14 retail items with their default prices.

## Local setup

1. Create a MySQL database and configure `backend/.env` from `backend/.env.example`.
2. Install PHP dependencies:

   ```bash
   cd backend
   composer install
   php artisan key:generate
   php artisan migrate --seed
   ```

3. Build the frontend:

   ```bash
   cd frontend
   npm install
   npm run build
   ```

4. Copy `frontend/dist` into `backend/public/app` for a single hosted Laravel deployment.

## Security

Do not commit `.env` files, SQLite databases, customer records, sales data, API keys, Telegram tokens or generated installers. Use environment variables and the Developer integrations area for private configuration.
