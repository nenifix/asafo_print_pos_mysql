# Asafo Print POS — PHP/MySQL + React migration

The replacement application lives beside the original Django build so the working POS
remains available during feature-parity work.

## Stack

- `backend/`: PHP 8.4, Laravel 13, Sanctum token authentication, MySQL 8.4
- `frontend/`: React 19, TypeScript, Node.js/Vite, Tailwind CSS 4
- `docker-compose.new-stack.yml`: optional local MySQL service

## Implemented

- Admin/staff/developer user roles and token login
- Clients and subaccounts schema
- Orders, payment state, print calculation JSON and refunds schema
- All 14 legacy products and all 80 legacy material/finish/foil prices
- Retail, digital-press and large-format sale calculations
- Dashboard totals and recent orders
- Responsive React pages for login, dashboard, new sale, orders, receipts, clients and inventory
- Printable receipts, production status changes and audited partial refunds
- Secure legacy SQLite-to-MySQL importer

Payment gateways, receipt PDF/email, CRM messaging, Telegram, Google Drive backup,
detailed analytics and the Windows installer still use the legacy implementation until
their Laravel equivalents are completed and tested.

## Development setup

1. Start MySQL 8.4 and create an `asafo_pos` database and `asafo` user. If Docker is
   available, run `docker compose -f docker-compose.new-stack.yml up -d`.
2. Copy `backend/.env.example` to `backend/.env`, set strong database passwords, then run:

   ```powershell
   .\.tools\php\php.exe backend\artisan migrate --seed
   .\.tools\php\php.exe backend\artisan serve
   ```

3. In a second terminal run:

   ```powershell
   cd frontend
   npm install
   npm run dev
   ```

4. Open `http://localhost:5173`. Initial development login: `neni` / `neni188`.
   Change this password before any deployment.

## Import the existing POS data

After configuring the MySQL connection and running migrations:

```powershell
.\.tools\php\php.exe backend\artisan asafo:import-django data\database.sqlite
```

The importer preserves business records and generates a unique temporary password for
each legacy user because Django and Laravel use different password-hash formats.

## Checks

```powershell
.\.tools\php\php.exe backend\artisan test
cd frontend
npm run build
```
