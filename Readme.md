# TradeDaybook

TradeDaybook is a personal trading journal for planning a trading day, recording trades, and reviewing execution.

The PRD is proposed. The current codebase includes React registration and login screens, Laravel session-based authentication, a Journal-backed dashboard, TradingView charts, and a Precious Metals workspace for Gold Petal and Silver100.

Open **Analysis** in the sidebar or mobile navigation to use **Pre-market**, **Trading Plan**, and **Post-market** for one selected IST trading date. Trading Plan supports multiple setups with manually entered expected profit and automatic setup counts and profit totals. Each tab saves partial entries, displays a readable summary, and supports private chart images. **Journal** records Gold Petal or Silver100 executions, contract/expiry, IST entry and exit times, instrument-specific price units, lots, session, adherence, notes, and multiple private chart images. A linked setup is copied when saved so Plan vs. Actual retains its original values after the plan changes or is removed. Setup associations made with a plan saved after entry are labeled retrospective.

Enter each closed trade's **net P&L manually, after all charges**. Optional charges are informational and are not subtracted again. Open positions are excluded from realized results; closed trades missing a net result make totals incomplete. Win rate uses closed trades with known results, including breakeven in the denominator. Post-market and **Day Overview** use these same Journal trades and totals. With no Journal trades, the previous manual daily P&L remains available. Existing manual daily results are preserved when Journal trades are added. Day Overview shows all three analysis sections together with the day's context, planned profit, actual trades, notes, and chart images. The selected trading date is shared across Analysis, Journal, and Day Overview. Nifty Options and stocks remain future separate workspaces; automatic broker P&L calculations remain planned.

**Calendar** provides a monthly view and trading history for either metal or both combined. Each saved date shows its planning/review status, recorded trade count, known net P&L, open positions, and incomplete results. Click any date to open Day Overview. Use the month picker, previous/next arrows, or Today to navigate. Calendar reads existing analysis and Journal records without creating or changing them.

Journal and Post-market show **daily risk checks** against the selected date's current saved Pre-market maximum daily loss and maximum lots per trade. Checks distinguish within limits, reached/exceeded limits, missing limits, and incomplete results. Open trades do not contribute to realized P&L; missing closed-trade results keep the final loss check incomplete. Oversized trades are flagged individually, including while entering lots, and can still be saved for an accurate review. Editing a trade or the saved limits recalculates the warnings when the section is reopened or saved.

**Setup Playbook** keeps separate reusable setups for Gold Petal and Silver100. Save a setup name, entry conditions, stop-loss/invalidation rule, exit approach, and multiple private example charts. Search names and rules, reopen saved setups, and edit them. Journal offers an optional playbook selection alongside the daily planned setup. Each trade stores a copy of its chosen playbook rules and example-image references, so subsequent library edits do not change that trade's review. Existing trades and unlinked trades remain supported.

**Weekly Review** covers Monday–Sunday in IST. It shows Journal-based weekly net P&L, trade counts, win rate, daily results, session/setup/adherence breakdowns, and reviewed/no-trade day counts. Filter by session, setup, or adherence, then open a matching trade directly in Journal. Daily links open Calendar. Open positions are excluded from realized results and missing closed-trade P&L marks totals incomplete. Older manual daily totals appear separately and do not contribute to Journal-based weekly statistics. Adherence uses fully followed divided by rated trades with a daily plan; unplanned and unrated trades remain separate. Save editable reflections about what went well, what to improve, and one next-week action. Filters do not replace or discard reflection drafts.

Journal trades can be labeled **Intraday** or **Swing**. The type is editable and appears on saved trade cards in Journal and daily reviews. Older trades remain unspecified until you choose their type.

**Notes**, available from the top-bar shortcut, is a private personal note board, independent of trading dates and instruments. Create and edit a title and/or text, choose one of six card colors, search titles and text, and pin important notes. Archive notes to remove them from the main board, or move them to Trash and restore them later. Trash is reversible and has no automatic purge or permanent-delete action. Use Save note to persist edits; closing a changed draft asks before discarding it, and failed saves keep the text in the editor. Conflicting edits from another window are rejected instead of silently overwriting newer content.

Notes also support multiple private JPEG, PNG, or WebP images, including image-only notes. Use Add images in the editor and Save note to upload them. Note cards show an image preview; the editor displays all saved images with an in-app full-size viewer. Upload limits are 2 MB per image, 10 new images and 7 MB total per save. Pinning, archiving, moving to Trash, and restoring preserve attachments.

Journal trade cards and detail views, and Playbook setup cards and detail views, offer Delete with confirmation. Removed trades are excluded from Journal, Calendar, weekly totals, and risk checks. Deleting a playbook entry removes it from future selections while existing linked trades retain their saved rules and example images. Deletes check the current revision and owner; stale browser windows cannot overwrite or recreate a deleted record.

**Dashboard** defaults to current-month Gold Petal Journal data and can filter to Silver100 or both metals, with a month/year picker and a Monthly / Yearly switch: known net P&L, closed/open trade counts, win rate, plan adherence, instrument totals, review coverage, and the five latest trade entries for the selected period. P&L bars show daily results for the month and monthly results for the year. It uses the same calculations as Weekly Review and excludes deleted trades, open positions from realized P&L, and legacy manual daily totals. Missing results stay blank or pending, while incomplete totals are labeled. The prior-month or prior-year comparison is an actual currency difference when both periods have known results. Refresh or reopen Dashboard after changing trades; recent-trade links open the saved trade in Journal.

The top-bar Metal selector keeps Gold Petal and Silver100 plans, trades, reviews, and playbook setups separate. DXY and US 10Y context is shared by date; Gold uses XAUUSD and Silver100 uses XAGUSD. Silver100 is a 100 g contract quoted per 10 g. Dashboard, Calendar, and Weekly Review also offer All metals for combined results; weekly reflections stay per metal.

## Product workflow

1. Open a trading date and choose Gold Petal or Silver100 in the Precious Metals workspace.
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

Gold Petal and Silver100 share the Precious Metals workspace. Nifty Options and stocks remain planned as separate workspaces.

## Technology

- **Frontend:** React and Vite (`frontend/`)
- **Backend:** Laravel 13 and PHP 8.3+ (`backend/`)
- **Local API connection:** Vite proxies `/api` requests to Laravel at `http://127.0.0.1:8000`.
- **Database:** MySQL (`tradedaybook-local` locally), using InnoDB tables.

The frontend calls the Laravel API through Vite's development proxy. Authentication uses Sanctum session cookies and CSRF protection.

## Run locally

Install PHP 8.3 or newer, Composer, Node.js, and npm. Start MySQL in WAMP and make sure the `tradedaybook-local` database exists. The example configuration uses `127.0.0.1:3306`, the `root` user, and a blank password; adjust `backend/.env` to match your local MySQL credentials.

If the database does not exist yet, create it in phpMyAdmin or run:

```sql
CREATE DATABASE `tradedaybook-local` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

From the repository root, prepare Laravel in PowerShell:

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
```

Then start Laravel:

```powershell
php artisan serve
```

In a second terminal, install and start the React frontend:

```powershell
cd frontend
npm install
npm run dev
```

Open the local URL printed by Vite (usually `http://localhost:5173`). Keep both development servers running so the frontend can reach the API.

## Product decisions still open

Before automating P&L from prices and size, confirm how the broker represents Gold Petal lots and Nifty executed quantities. Net results are currently entered manually. The PRD also leaves multiple fills and partial exits for a later decision; the current manual workflow uses one entry and one exit price per trade.
