# TradeDaybook

TradeDaybook is a personal trading journal for planning a trading day, recording trades, and reviewing execution. The product requirements are in [MARKET_WORKSPACE_PRD.md](MARKET_WORKSPACE_PRD.md).

The PRD is proposed. The current codebase is an initial React and Laravel scaffold with a working API health endpoint; the trading journal features below are planned, not yet implemented.

## Product workflow

1. Open a trading date and choose Gold Petal, Nifty Options, or both.
2. Record a pre-market plan, key levels, scenarios, risk limits, and a Trade / Wait / Skip decision.
3. Add timestamped session notes and log trades against a plan when applicable.
4. Review actual trades against the plan, record lessons and mistakes, and prepare for the next session.
5. Use weekly summaries to review results and choose one improvement to practice.

The journal uses the explicit trading date and IST for displayed market times. No-trade days can also be reviewed and kept in history.

## Planned capabilities

- A calendar and one saved daily workspace per trading date.
- Versioned pre-market plans and timestamped market observations.
- A shared trade log for the journal and post-market review.
- Plan-versus-actual review, rule checks, mistake tracking, and private chart screenshots.
- Daily and weekly P&L and behavior summaries.
- Carry-forward of preparation notes to a selected future date.
- Broker CSV import as a later convenience, once a sample export and reconciliation rules are available.

Delivery is planned in stages: first the Gold Petal workflow, then Nifty Options and daily improvements, followed by the setup playbook and weekly insights.

## Technology

- **Frontend:** React and Vite (`Frontend/`)
- **Backend:** Laravel 13 and PHP 8.3+ (`Backend/`)
- **Local API connection:** Vite proxies `/api` requests to Laravel at `http://127.0.0.1:8000`.
- **Database:** SQLite by default in the Laravel environment configuration.

The frontend currently calls `GET /api/health` to show whether the Laravel backend is reachable.

## Run locally

Install PHP 8.3 or newer, Composer, Node.js, and npm. From the repository root, prepare Laravel in PowerShell:

```powershell
cd Backend
composer install
Copy-Item .env.example .env
php artisan key:generate
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File -Path database/database.sqlite }
php artisan migrate
```

Then start Laravel:

```powershell
php artisan serve
```

In a second terminal, install and start the React frontend:

```powershell
cd Frontend
npm install
npm run dev
```

Open the local URL printed by Vite (usually `http://localhost:5173`). Keep both development servers running so the frontend can reach the API.

## Product decisions still open

Before implementing trade P&L, confirm how the broker represents Gold Petal lots and Nifty executed quantities. The PRD also leaves multiple fills and partial exits for a later decision; its initial workflow assumes one entry and one exit price per trade.
