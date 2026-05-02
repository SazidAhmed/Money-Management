# Expense Tracker — Full Development Plan

> **Stack:** Laravel 13 (API) + MySQL · Nuxt 4 + Pinia + shadcn (Frontend)
> **Version:** 2.0 — Updated after review of `expense-tracker-plan.docx`

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Architecture Overview](#2-architecture-overview)
3. [Database Schema (MySQL)](#3-database-schema-mysql)
4. [Backend — Laravel 13](#4-backend--laravel-13)
5. [Frontend — Nuxt 4 + Pinia + shadcn](#5-frontend--nuxt-4--pinia--shadcn)
6. [UX Principles](#6-ux-principles)
7. [Authentication Flow](#7-authentication-flow)
8. [Development Phases](#8-development-phases)
9. [CORS Configuration](#9-cors-configuration)
10. [Key Design Decisions](#10-key-design-decisions)
11. [Out of Scope — v1](#11-out-of-scope--v1)
12. [Future Roadmap](#12-future-roadmap)

---

## 1. Project Overview

The Expense Tracker is a web-based personal finance management application
designed to replace manual Google Sheets tracking with a faster, more powerful,
purpose-built tool.

The system tracks daily income and expenses across multiple payment sources
(cash, MFS wallets, bank cards), calculates live balances per source, and
provides monthly summaries and visual reports.

### Core Problem Being Solved

Transactions are currently logged manually in a Google Sheet with separate
columns per payment source. This works but is slow to enter, hard to filter,
and provides no visual analytics. The new app will make daily entry fast,
balance tracking automatic, and reporting instant.

### Goals

- Replace Google Sheets with a dedicated, mobile-friendly web app
- Support fully dynamic payment accounts — add/edit/reorder via an admin panel
- Log transactions quickly with purpose, amount, and payment method
- Track inflows (client payments) and outflows (expenses) per account
- Support splitting a single transaction across multiple payment sources
- Display real-time balances for each account at all times
- Generate monthly summaries with visual charts
- Support month-by-month navigation and read-only access to historical data

---

## 2. Architecture Overview

This is a **decoupled SPA architecture** — two separate projects that
communicate over a JSON REST API.

```
┌─────────────────────────────┐        ┌──────────────────────────────┐
│        FRONTEND             │        │          BACKEND             │
│  Nuxt 4 + Pinia + shadcn    │◄──────►│  Laravel 13 + MySQL          │
│  (Port 3000)                │  JSON  │  (Port 8000)                 │
│                             │  API   │                              │
│  - Pages & Components       │        │  - REST API Routes           │
│  - Pinia Stores             │        │  - Eloquent Models           │
│  - Composables              │        │  - Sanctum Token Auth        │
└─────────────────────────────┘        └──────────────────────────────┘
```

### Project Structure

```
exp-tracker/
├── frontend/    ← Nuxt 4 project  (H:\Vue\Exp-Tracker)
└── backend/     ← Laravel 13 project  (H:\laragon\www\Exp-Backend)
```

---

## 3. Database Schema (MySQL)

### `users`

| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | Auto-increment |
| name | VARCHAR(255) | |
| email | VARCHAR(255) | Unique |
| password | VARCHAR(255) | Bcrypt hashed |
| is_active | BOOLEAN | Set true on email verification |
| is_admin | BOOLEAN | Admin flag |
| is_trashed | BOOLEAN | Soft-delete flag |
| remember_token | VARCHAR(100) | Nullable |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

> The users table and full auth system (register, login, email verification,
> password reset, OTP, user management) are **already implemented** in the backend.

---

### `accounts` — Payment methods / wallets

| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| user_id | BIGINT FK | → users |
| name | VARCHAR(255) | e.g. "Bkash", "MTB Debit", "Cash" |
| type | ENUM | cash \| mfs \| bank |
| color | VARCHAR(7) | Hex color chosen via color picker (e.g. #E63946) |
| has_fee | BOOLEAN | True for Bkash, Nogod — shows fee field in transaction form |
| fee_percentage | DECIMAL(5,2) | Nullable — e.g. 1.85 for Bkash cashout fee |
| is_active | BOOLEAN | Inactive accounts hidden from entry forms but kept in history |
| sort_order | INT | User-controlled display order (drag-and-drop in admin) |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

**Default seed rows:** Cash, Bkash, Nogod, Sonali, MTB, IFIC

> **Deletion constraint:** An account cannot be deleted if it has any associated
> `transaction_lines` or `month_balances` records. The API returns a 422 with a
> clear error message. To retire an account, mark it inactive instead — it will
> be hidden from forms but preserved in all historical records.

---

### `months` — One record per calendar month

| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| user_id | BIGINT FK | → users |
| year | SMALLINT | e.g. 2025 |
| month | TINYINT | 1–12 |
| is_closed | BOOLEAN | Locks all editing — past months become read-only |
| notes | TEXT | Optional memo |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

---

### `month_balances` — Opening balance per account per month

| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| month_id | BIGINT FK | → months |
| account_id | BIGINT FK | → accounts |
| opening_balance | DECIMAL(15,2) | Entered at the start of each month |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

> **Unique constraint:** `UNIQUE (month_id, account_id)` — one opening balance
> record per account per month.
>
> **Auto-rollover:** When opening a new month, the API pre-fills each account's
> `opening_balance` from the previous month's computed closing balance.
> The user can manually override any value before saving.

---

### `transactions` — Each daily entry (one row in the sheet)

| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| month_id | BIGINT FK | → months |
| user_id | BIGINT FK | → users |
| date | DATE | The day it happened |
| purpose | TEXT | Free-text description — used for autocomplete suggestions |
| type | ENUM | expense \| income \| transfer |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

---

### `transaction_lines` — Per-account breakdown within one transaction

| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| transaction_id | BIGINT FK | → transactions |
| account_id | BIGINT FK | → accounts |
| amount_in | DECIMAL(15,2) | Nullable |
| amount_out | DECIMAL(15,2) | Nullable |
| fee | DECIMAL(15,2) | Nullable — auto-calculated Bkash/Nogod charges |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

> One transaction can have **multiple lines** — e.g. paying partly in Cash and
> partly via Bkash creates two lines under the same transaction. This mirrors
> the `[Cash: 200]; [Bkash: 170]` pattern in the original spreadsheet rows.
>
> The entire set of lines is wrapped in a `DB::transaction()` — if any line
> fails to insert, the whole transaction is rolled back.

---

### `categories` — Expense tags *(v1.1)*

| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| user_id | BIGINT FK | → users |
| name | VARCHAR(100) | e.g. "Food", "Transport", "Utilities" |
| color | VARCHAR(7) | Hex color for UI badges |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

---

### `category_transaction` — Pivot *(v1.1)*

| Column | Type |
|---|---|
| transaction_id | BIGINT FK → transactions |
| category_id | BIGINT FK → categories |

---

### `fixed_costs` — Recurring monthly expenses *(v1.2)*

| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| user_id | BIGINT FK | → users |
| account_id | BIGINT FK | → accounts |
| name | VARCHAR(255) | e.g. "Internet Bill" |
| amount | DECIMAL(15,2) | |
| day_of_month | TINYINT | 1–31 |
| is_active | BOOLEAN | |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

---

### Entity Relationship Summary

```
User ──< Account
User ──< Month
User ──< Transaction
User ──< Category          (v1.1)
User ──< FixedCost         (v1.2)

Month ──< MonthBalance >── Account
Month ──< Transaction ──< TransactionLine >── Account

Transaction >──< Category  (pivot: category_transaction)  (v1.1)
```

---

## 4. Backend — Laravel 13

### Already Implemented

The following are **fully built** in the existing backend and require no changes:

- User registration with email verification
- Login / Logout (Sanctum personal access token, Bearer-based)
- Password reset (forgot + reset via email)
- Admin OTP password reset with audit logging
- User CRUD (admin-only: create, update, trash, restore, permanent delete)
- `is_active`, `is_admin`, `is_trashed` flags with enforcing middleware
- `EnsureUserIsApproved` and `EnsureUserIsAdmin` middleware
- `UserResource`, `AuthResource` API Resources

---

### Packages to Add

| Package | Purpose |
|---|---|
| `spatie/laravel-query-builder` | Clean filtering/sorting on API list endpoints |

> `laravel/sanctum` is **already installed** (v4.3).

---

### API Routes

All new routes follow the existing pattern:
- Protected by `auth:sanctum`, `abilities:access-api`, `approved` middleware
- Prefixed with `/api`

#### Accounts

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/accounts` | List all accounts (active + inactive) |
| POST | `/api/accounts` | Create a new account |
| GET | `/api/accounts/{id}` | Show single account |
| PUT | `/api/accounts/{id}` | Update name, type, color, fee settings |
| DELETE | `/api/accounts/{id}` | Delete — blocked if has transactions or balances |
| PATCH | `/api/accounts/{id}/toggle` | Toggle `is_active` |
| PATCH | `/api/accounts/reorder` | Update `sort_order` for all accounts at once |

#### Months

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/months` | List all months |
| POST | `/api/months` | Open a new month (pre-fills balances from previous month) |
| GET | `/api/months/{id}` | Month detail |
| GET | `/api/months/{id}/balances` | Get opening balances for all accounts |
| PUT | `/api/months/{id}/balances` | Save opening balances |
| GET | `/api/months/{id}/summary` | Computed summary (in/out/remaining per account) |
| POST | `/api/months/{id}/close` | Lock the month — makes it read-only |

#### Transactions

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/transactions?month_id=` | List transactions (filtered by month, source, type) |
| POST | `/api/transactions` | Create transaction + lines (wrapped in DB::transaction) |
| GET | `/api/transactions/{id}` | Show transaction with all lines |
| PUT | `/api/transactions/{id}` | Update transaction + lines |
| DELETE | `/api/transactions/{id}` | Delete transaction and its lines |
| GET | `/api/transactions/purposes` | Recent distinct purpose strings for autocomplete |
| GET | `/api/transactions/summary/{year}/{month}` | Monthly totals per account |

#### Categories *(v1.1)*

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/categories` | List all categories |
| POST | `/api/categories` | Create category |
| PUT | `/api/categories/{id}` | Update category |
| DELETE | `/api/categories/{id}` | Delete category |

#### Fixed Costs *(v1.2)*

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/fixed-costs` | List fixed costs |
| POST | `/api/fixed-costs` | Create fixed cost |
| PUT | `/api/fixed-costs/{id}` | Update |
| DELETE | `/api/fixed-costs/{id}` | Delete |

#### Dashboard

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/dashboard` | Current balances per account, today's spending summary, recent 15 transactions |

---

### Eloquent Models & Relationships

```php
// User
hasMany → Account
hasMany → Month
hasMany → Transaction
hasMany → Category
hasMany → FixedCost

// Account
belongsTo → User
hasMany   → MonthBalance
hasMany   → TransactionLine
hasMany   → FixedCost

// Month
belongsTo → User
hasMany   → MonthBalance
hasMany   → Transaction

// Transaction
belongsTo      → Month
belongsTo      → User
hasMany        → TransactionLine
belongsToMany  → Category (pivot: category_transaction)  // v1.1

// TransactionLine
belongsTo → Transaction
belongsTo → Account
```

---

### Key Laravel Patterns to Use

- **API Resources** (`TransactionResource`, `AccountResource`, `MonthResource`) — shape JSON responses cleanly
- **Form Requests** (`StoreTransactionRequest`, `UpdateTransactionRequest`, `StoreAccountRequest`) — validation rules separated from controllers
- **DB::transaction()** — wrap all multi-line transaction inserts so if one line fails, all fail (atomicity)
- **Eloquent Accessors** — compute closing balance on `Month` dynamically from transaction history
- **Policies** — `TransactionPolicy`, `AccountPolicy` to ensure users can only access their own data
- **Scopes** — `scopeActive()` on Account, `scopeForMonth()` on Transaction for reusable query filters

---

## 5. Frontend — Nuxt 4 + Pinia + shadcn

### Packages to Install

| Package | Purpose |
|---|---|
| `@pinia/nuxt` | Pinia integration for Nuxt |
| `pinia` | Global state management |
| `@vee-validate/nuxt` | Form validation integration |
| `zod` | Schema-based validation rules |
| `vue-chartjs` + `chart.js` | Dashboard and reports charts |
| `dayjs` | Date formatting and manipulation |
| `@nuxtjs/color-mode` | Dark / light theme toggle |
| `vuedraggable` | Drag-and-drop reorder for accounts admin |

---

### Nuxt Runtime Config

```typescript
// nuxt.config.ts
runtimeConfig: {
  public: {
    apiBase: process.env.NUXT_PUBLIC_API_BASE || 'http://localhost:8000'
  }
}
```

---

### `useApi` Composable — Centralized API Layer

The backend uses **Sanctum personal access tokens** (Bearer token), not
cookie-based session auth. The token is stored in a cookie after login and
attached to every request via the `Authorization` header.

```typescript
// app/composables/useApi.ts
export const useApi = () => {
  const config = useRuntimeConfig()
  const authStore = useAuthStore()

  return $fetch.create({
    baseURL: config.public.apiBase,
    headers: {
      Accept: 'application/json',
      ...(authStore.token && {
        Authorization: `Bearer ${authStore.token}`
      }),
    },
    onResponseError({ response }) {
      if (response.status === 401) {
        authStore.clearSession()
        navigateTo('/login')
      }
    }
  })
}
```

---

### Pinia Stores

#### `useAuthStore`

```
state:   { user, token, isAuthenticated }
actions: login(email, password, deviceName)
         logout()
         fetchUser()
         clearSession()
```

> Token is persisted in a cookie (`useCookie`) so it survives page refresh.
> The login form includes a `device_name` field (required by the existing backend).

#### `useAccountsStore`

```
state:   { accounts[] }
actions: fetchAccounts()
         createAccount(data)
         updateAccount(id, data)
         deleteAccount(id)      — shows error if deletion is blocked
         toggleActive(id)
         reorder(orderedIds)    — sends PATCH /api/accounts/reorder
getters: activeAccounts         — filters is_active = true
         accountById(id)
```

#### `useMonthsStore`

```
state:   { months[], currentMonth, balances{}, summary{} }
actions: fetchMonths()
         openMonth(year, month)    — API pre-fills balances; user can override
         fetchBalances(monthId)
         saveBalances(monthId, data)
         fetchSummary(monthId)
         closeMonth(monthId)       — month becomes read-only
getters: sortedMonths               — newest first
         isCurrentMonthClosed
```

#### `useTransactionsStore`

```
state:   { transactions[], loading }
actions: fetchTransactions(monthId)
         createTransaction(data)
         updateTransaction(id, data)
         deleteTransaction(id)
         fetchPurposeSuggestions()  — for autocomplete
getters: transactionsByDate          — grouped by date for ledger view
         runningBalances              — computed per-account balance after each row
```

#### `useCategoriesStore` *(v1.1)*

```
state:   { categories[] }
actions: fetchCategories()
         createCategory(data)
         updateCategory(id, data)
         deleteCategory(id)
```

---

### Pages & Routes

| Route | Page | Description |
|---|---|---|
| `/` | Dashboard | Three-zone layout: balances, today's summary, recent transactions |
| `/login` | Login | Email + password + device name |
| `/months` | Month List | All months, open new month button |
| `/months/[id]` | Monthly Ledger | Sheet-style table — read-only if month is closed |
| `/months/[id]/setup` | Month Setup | Enter / confirm opening balances |
| `/transactions/new` | Add Transaction | Multi-account form with quick-add mode |
| `/transactions/[id]/edit` | Edit Transaction | Edit existing transaction |
| `/accounts` | Accounts | CRUD + drag-to-reorder + color picker + toggle active |
| `/categories` | Categories | Manage tags *(v1.1)* |
| `/fixed-costs` | Fixed Costs | Manage recurring expenses *(v1.2)* |
| `/reports` | Reports | Charts and monthly analytics |
| `/settings` | Settings | App preferences, theme toggle |

---

### Component Tree

```
app/components/
  layout/
    AppHeader.vue               <- Nav, month selector, user menu
    AccountBalancesBar.vue      <- Top strip: one balance card per account
  dashboard/
    BalanceCard.vue             <- Per-account current balance card
    NetWorthCard.vue            <- Total across all accounts
    TodaySpendingCard.vue       <- Today's income vs expense summary
    SpendingBarChart.vue        <- Daily spending bar chart (vue-chartjs)
    SourceDonutChart.vue        <- Expense share per account donut chart
    RecentTransactions.vue      <- Last 15 transactions with inline edit/delete
  ledger/
    LedgerTable.vue             <- Full monthly table with running balance column
    LedgerRow.vue               <- One transaction row, click to edit inline
    LedgerSummaryFooter.vue     <- Pinned footer: Opening / In / Out / Remaining
    LedgerFilters.vue           <- Filter bar: date range, account, type, search
  transaction/
    TransactionForm.vue         <- Add/edit form with quick-add mode (Enter to submit)
    TransactionLineRow.vue      <- Per-account line (account selector + amount + fee)
    TransferForm.vue            <- Simplified form for account-to-account transfers
    PurposeAutocomplete.vue     <- Suggests recent purpose strings as you type
  account/
    AccountForm.vue             <- Create/edit with color picker
    AccountListItem.vue         <- Draggable row in admin list
  reports/
    MonthComparisonTable.vue    <- Month-over-month summary table
    MonthlySummaryChart.vue     <- Bar chart: income vs expense per month
  shared/
    CurrencyInput.vue           <- Formatted BDT (৳) input field
    CategoryBadge.vue           <- Colored tag pill  (v1.1)
    MonthPicker.vue             <- Year + month selector
    ConfirmDialog.vue           <- Required for all destructive actions
    ReadOnlyBanner.vue          <- Shown when viewing a closed/past month
```

---

### `useRunningBalance` Composable

Core logic — computes the per-account running balance after every transaction
row without ever storing it in the database.

```typescript
// app/composables/useRunningBalance.ts
export const useRunningBalance = (
  openingBalances: Record<number, number>,
  transactions: Transaction[]
) => {
  const balances = { ...openingBalances }

  return transactions.map(tx => {
    const lineBalances: Record<number, number> = {}
    tx.lines.forEach(line => {
      balances[line.account_id] = (balances[line.account_id] ?? 0)
        + (line.amount_in ?? 0)
        - (line.amount_out ?? 0)
        - (line.fee ?? 0)
      lineBalances[line.account_id] = balances[line.account_id]
    })
    return { ...tx, runningBalances: lineBalances }
  })
}
```

---

## 6. UX Principles

These principles come directly from the product spec and must guide every
UI/UX decision during frontend development.

### Speed First
- The Add Transaction screen is always **one tap/click away** from any screen
- **Quick-add mode:** pressing `Enter` on the transaction form submits it and
  immediately opens a fresh blank form — no navigation needed for rapid entry
- The `purpose` field shows **autocomplete suggestions** from recent transaction
  descriptions as you type
- The `date` field defaults to today — never needs to be touched for same-day entry

### Keyboard Friendly
- `Tab` moves between all form fields in logical order
- `Enter` submits the active form
- The first field of every form receives **auto-focus** on open
- No mouse required for a complete transaction entry flow

### Mobile First
- All layouts designed for phone screens first, adapted for desktop
- Balance cards scroll horizontally on small screens
- The ledger table is horizontally scrollable — columns do not collapse
- Touch targets are large enough for thumb use

### Colour Coding
- Every account has a unique hex colour set in the admin panel
- That colour is used **consistently** in balance cards, ledger columns,
  charts, and transaction line rows

### Destructive Action Safety
- Every delete action (transaction, account, month data) shows a
  **`ConfirmDialog`** before proceeding
- The confirm dialog names the item being deleted so the user knows exactly
  what will be removed
- Past/closed months show a **`ReadOnlyBanner`** — no edit or delete controls
  are rendered at all

### Dashboard Layout — Three Zones

```
┌─────────────────────────────────────────────────────┐
│  ZONE 1 — Balance Cards (horizontally scrollable)   │
│  [ Cash: ৳4,500 ]  [ Bkash: ৳2,690 ]  [ MTB: ... ] │
├─────────────────────────────────────────────────────┤
│  ZONE 2 — Today's Summary + Net Worth               │
│  Total: ৳401,153  |  Today In: ৳0  |  Today Out: ৳130│
├─────────────────────────────────────────────────────┤
│  ZONE 3 — Recent Transactions (last 15)             │
│  [date] [purpose] [account] [amount]  [edit][delete]│
│  ...                                                │
│                          [ + Add Transaction ]      │
└─────────────────────────────────────────────────────┘
```

---

## 7. Authentication Flow

The backend uses **Sanctum personal access tokens** (Bearer token strategy),
not cookie-based SPA sessions.

```
1. User submits login form (email, password, device_name)
2. POST /api/login  →  Laravel validates credentials + approved status
3. Laravel returns   →  { token: "...", user: { ... } }
4. Nuxt stores token →  useCookie('auth_token') for persistence across refresh
5. All $fetch calls  →  Authorization: Bearer {token} header via useApi()
6. On 401 response   →  clearSession() + redirect to /login
7. POST /api/logout  →  Laravel deletes the current token
```

### Route Middleware (`app/middleware/auth.ts`)

```typescript
export default defineNuxtRouteMiddleware(() => {
  const auth = useAuthStore()
  if (!auth.isAuthenticated) {
    return navigateTo('/login')
  }
})
```

Apply to all protected pages:

```vue
<script setup>
definePageMeta({ middleware: 'auth' })
</script>
```

### Read-Only Middleware (`app/middleware/month-guard.ts`)

Checks if the viewed month is closed and sets a `readOnly` flag in the month
store. All edit/delete controls check this flag before rendering.

---

## 8. Development Phases

### Phase 1 — Backend: Expense Tracking Core

> Auth system is already done. This phase builds everything on top of it.

- [ ] Migrations: `accounts`, `months`, `month_balances`, `transactions`,
      `transaction_lines` (in that order)
- [ ] Database seeder: default accounts (Cash, Bkash, Nogod, Sonali, MTB, IFIC)
- [ ] Models with relationships, fillable fields, and query scopes
- [ ] API Resources: `AccountResource`, `MonthResource`, `TransactionResource`,
      `TransactionLineResource`
- [ ] Form Requests: `StoreAccountRequest`, `StoreMonthRequest`,
      `StoreTransactionRequest`, `UpdateTransactionRequest`
- [ ] `AccountController` — CRUD + toggle + reorder + deletion constraint check
- [ ] `MonthController` — open, list, balances CRUD, summary, close
- [ ] `TransactionController` — CRUD + purposes autocomplete + monthly summary
- [ ] `DashboardController` — aggregated endpoint
- [ ] Account deletion guard (422 if has transaction_lines or month_balances)
- [ ] CORS config update for Nuxt dev server

### Phase 2 — Frontend: Core Setup & Auth

- [ ] Install Pinia, VeeValidate, Zod, dayjs, vuedraggable
- [ ] `useApi` composable (Bearer token, 401 handler)
- [ ] `useAuthStore` with `useCookie` token persistence
- [ ] Login page (email, password, device_name fields)
- [ ] `auth` route middleware
- [ ] `useRunningBalance` composable

### Phase 3 — Frontend: Accounts & Month Setup

- [ ] `useAccountsStore`
- [ ] Accounts page: list, create, edit, toggle active, delete with confirm dialog
- [ ] Color picker in account form
- [ ] Drag-and-drop reorder with `vuedraggable` → calls PATCH /api/accounts/reorder
- [ ] `useMonthsStore`
- [ ] Month list page with open new month button
- [ ] Month setup page: opening balances form with auto-rollover pre-fill

### Phase 4 — Frontend: Monthly Ledger

- [ ] `useTransactionsStore`
- [ ] `LedgerTable` with running balance column per account
- [ ] `LedgerSummaryFooter` — Opening / Total In / Total Out / Remaining per account
- [ ] Month selector in header
- [ ] `ReadOnlyBanner` for closed months — hides all edit controls
- [ ] `LedgerFilters` — filter by date, account, type; search by purpose text

### Phase 5 — Frontend: Transaction Entry

- [ ] `TransactionForm` with dynamic multi-account `TransactionLineRow` entries
- [ ] Expense / Income types
- [ ] Transfer type (auto-creates paired debit + credit lines)
- [ ] Bkash / Nogod fee auto-calculation from `fee_percentage`
- [ ] `PurposeAutocomplete` — fetches from GET /api/transactions/purposes
- [ ] Quick-add mode — `Enter` submits and re-opens blank form immediately
- [ ] Inline edit in ledger rows
- [ ] Delete with `ConfirmDialog`

### Phase 6 — Dashboard

- [ ] `BalanceCard` per account (color-coded, live remaining balance)
- [ ] `NetWorthCard` — sum of all active accounts
- [ ] `TodaySpendingCard` — today's total in vs out
- [ ] `RecentTransactions` — last 15 with inline edit/delete
- [ ] Sticky "+ Add Transaction" button always visible

### Phase 7 — Reports

- [ ] `SpendingBarChart` — daily spending bar chart for the selected month
- [ ] `SourceDonutChart` — expense share per account as donut chart
- [ ] `MonthlySummaryChart` — bar chart: income vs expense across months
- [ ] `MonthComparisonTable` — tabular month-over-month comparison
- [ ] Month picker on reports page to select any historical month

### Phase 8 — Categories & Fixed Costs *(v1.1 / v1.2)*

- [ ] Category CRUD page (`/categories`)
- [ ] Tag selector in `TransactionForm`
- [ ] Filter ledger by category
- [ ] Spending breakdown by category chart
- [ ] Fixed costs CRUD (`/fixed-costs`)
- [ ] Dashboard widget: which fixed costs are unrecorded this month
- [ ] CSV export for the current month

### Phase 9 — Polish & PWA

- [ ] Dark / light theme toggle (`@nuxtjs/color-mode`)
- [ ] Loading skeletons for all data-fetching states
- [ ] Empty state illustrations (no transactions yet, no months yet)
- [ ] Error boundary handling (network errors, validation toasts)
- [ ] PWA manifest + service worker for offline support and installability
- [ ] Mobile responsive QA pass

---

## 9. CORS Configuration

Since Nuxt (port 3000) and Laravel (port 8000) run on different origins during
development, update `config/cors.php`:

```php
return [
    'paths'                    => ['api/*'],
    'allowed_methods'          => ['*'],
    'allowed_origins'          => ['http://localhost:3000'],
    'allowed_origins_patterns' => [],
    'allowed_headers'          => ['*'],
    'exposed_headers'          => [],
    'max_age'                  => 0,
    'supports_credentials'     => false,  // Token auth — no cookies needed
];
```

Also set in `.env`:

```
FRONTEND_URL=http://localhost:3000
```

> Note: Because we use **Bearer token auth** (not Sanctum SPA cookie sessions),
> `supports_credentials` is `false` and `SESSION_DOMAIN` / `SANCTUM_STATEFUL_DOMAINS`
> are not required.

---

## 10. Key Design Decisions

| Decision | Rationale |
|---|---|
| Transaction + Lines model | One purchase can be paid across multiple accounts — mirrors the sheet exactly |
| Running balance computed, not stored | No sync bugs — balance is always derived from actual transaction history |
| Bearer token (not cookie session) | Matches the existing backend auth system; simpler for cross-origin setup |
| DB::transaction() for inserts | If any line fails, the whole transaction rolls back — no partial data |
| Account deletion guard | Prevents orphaned historical records; retiring = mark inactive, not delete |
| UNIQUE on month_balances | One opening balance per account per month — enforced at DB level |
| Auto-rollover on month open | Pre-fills opening balances from previous month's closing balance to save time |
| Read-only closed months | Past months are locked — historical data is immutable once reconciled |
| Dynamic accounts only | No account is hardcoded anywhere — adding a new bank card requires zero code changes |
| Separate frontend / backend | Can be deployed independently; backend can serve a mobile app in the future |

---

## 11. Out of Scope — v1

The following will **not** be built in the initial version:

- Multi-user / family / team access
- Bank or MFS API integration (Bkash, bank statements) — manual entry only
- Mobile native app — responsive web only
- Receipt scanning or OCR
- Export to Excel or PDF *(may be added as v1.1)*
- Budget targets or spending alerts per account

---

## 12. Future Roadmap

| Version | Feature |
|---|---|
| v1.1 | Transaction tags / categories — tag entries for spending breakdowns |
| v1.1 | CSV export — monthly report download |
| v1.1 | Spending breakdown chart by category |
| v1.2 | Recurring / fixed cost transactions — auto-create on a set day each