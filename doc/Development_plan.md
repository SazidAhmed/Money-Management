# Expense Tracker Development Plan

> Stack baseline: Laravel 13 API, MySQL, Nuxt 4, Pinia, shadcn-vue

## 1. Purpose

This application will replace the current Google Sheets based money tracking workflow with a dedicated web app.

The app is not a generic budgeting tool. It is a monthly, multi-source cashflow tracker where the user:

- starts each month with opening balances for every money source
- records daily expenses with purpose and payment source
- records income received from clients or other sources
- moves money between accounts such as `Bkash -> Cash`
- monitors live remaining balances per source and in total
- reviews monthly history and reconciles computed balances against actual counted amounts

## 2. Problem Statement

The current spreadsheet works, but it has these limitations:

- daily entry is slow
- payment sources are spread across many columns
- transfers and fees are hard to manage cleanly
- running balances are difficult to review on mobile
- filtering, reporting, and reconciliation are manual

The web app must preserve the useful mental model of the sheet while making entry, tracking, and review faster.

## 3. Product Goals

- Replace the monthly Google Sheet workflow without losing any important behavior
- Support multiple payment sources such as cash, Bkash, Nogod, and bank accounts/cards
- Track expense, income, and transfers in a single consistent ledger
- Show live per-account and total balances at all times
- Keep data organized month by month
- Support reconciliation between system balance and real counted balance
- Provide filtering, summaries, and reports
- Work well on both desktop and mobile

## 4. Out of Scope for V1

- Multi-user or team access
- Bank API integration
- OCR or receipt scanning
- Native mobile app
- Automated accounting imports

## 5. Core Workflow

### 5.1 Month Start

At the start of a month, the user opens or initializes that month.

- one month record exists per calendar month
- every active account gets a starting balance
- starting balances should default from the previous month's remaining balances
- the user can override any starting balance manually

### 5.2 Daily Expense Entry

When the user spends money:

- choose the date, defaulting to today
- write the transaction purpose
- select transaction type `expense`
- select one or more payment sources
- record the amount per source
- optionally record notes
- if a source has fees, record them against that source

### 5.3 Income Entry

When the user receives money:

- choose the date
- write the purpose
- select transaction type `income`
- assign the amount to one or more accounts
- save so the affected balances increase

### 5.4 Transfer Entry

When money moves between accounts, such as cash-out from Bkash to Cash:

- select transaction type `transfer`
- choose source account and destination account
- record outgoing amount from the source
- record incoming amount to the destination
- record fees separately if applicable

### 5.5 Month Review

At any time, the user can:

- inspect daily rows in a monthly ledger
- view running balance per source
- review summary totals
- compare computed remaining balances with actual counted balances
- close the month to prevent accidental edits

## 6. Functional Requirements

### 6.1 Authentication

- single-user authenticated access
- login, logout, current user endpoint
- session-based SPA authentication using Laravel Sanctum

### 6.2 Account Management

Accounts represent wallets, MFS services, cash, bank accounts, or cards.

Each account must support:

- name
- type: `cash`, `mfs`, `bank`
- color
- sort order
- active/inactive state
- optional fee configuration

Required behaviors:

- create, update, deactivate, reorder accounts
- prevent deletion if the account has historical usage
- allow inactive accounts to remain visible in history but hidden from new-entry defaults

### 6.3 Monthly Initialization

- create one month record per user per year/month
- store starting balance per account for that month
- prefill from previous month remaining balances
- allow manual override before save
- prevent duplicate month creation

### 6.4 Transactions

Transactions are the main business object.

Each transaction must support:

- date
- purpose
- optional note
- type: `expense`, `income`, `transfer`
- one or more transaction lines
- optional categories

Each transaction line must support:

- account
- amount in
- amount out
- fee

Required behaviors:

- one transaction may affect multiple accounts
- transfer must be represented as debit plus credit lines inside one transaction
- fees must reduce the relevant account balance
- recent purposes should be reusable as autocomplete suggestions
- quick-add should support submit-and-reset flow for rapid daily entry

### 6.5 Ledger

The monthly ledger is the digital version of the spreadsheet.

It must provide:

- row-based transaction history for the selected month
- grouping or sorting by date
- per-row running balance updates
- inline or quick access edit/delete
- read-only mode for closed months

The summary footer should mirror the spreadsheet mindset and show, per account:

- starting balance
- total incoming
- total outgoing
- total transfer movement
- remaining balance
- actual balance
- difference

### 6.6 Dashboard

The dashboard must show the current state at a glance.

Required widgets:

- live balance card per account
- total balance across all accounts
- this month totals
- today's spending summary
- recent transactions
- quick-add entry action

### 6.7 Reconciliation

Reconciliation is required because real counted balances may differ from system balances.

Required behaviors:

- user can enter actual counted balance per account
- system computes difference from remaining balance
- computed balance remains derived from ledger data
- actual balance is stored separately for audit and review

### 6.8 Categories

- create, update, delete categories
- assign categories to transactions
- use categories for filtering and later reporting

### 6.9 Fixed Costs

- manage recurring monthly costs
- mark active/inactive
- show which fixed costs are still unrecorded in the current month

### 6.10 Reports

V1 reporting should include:

- monthly income/expense summary
- per-account totals
- daily spending chart
- per-account balance trend
- account share chart
- month-over-month comparison

## 7. Spreadsheet Behaviors to Preserve

The app should preserve these important behaviors from the current sheet:

- month-first organization
- per-source running balances
- ability to split one transaction across multiple sources
- easy handling of MFS fees
- bottom summary section for quick monthly review
- separate review of one account within a month
- comparison of computed amount vs actual amount

## 8. Data Model

### 8.1 `users`

Standard Laravel user table.

### 8.2 `accounts`

| Column | Type | Notes |
| --- | --- | --- |
| id | BIGINT PK | |
| user_id | BIGINT FK | owner |
| name | VARCHAR(255) | display name |
| type | ENUM | `cash`, `mfs`, `bank` |
| color | VARCHAR(7) | UI color |
| has_fee | BOOLEAN | whether this source can charge fees |
| fee_percentage | DECIMAL(5,2) nullable | fee hint for auto-calc |
| is_active | BOOLEAN | hide from new entries when false |
| sort_order | INT | display order |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### 8.3 `months`

| Column | Type | Notes |
| --- | --- | --- |
| id | BIGINT PK | |
| user_id | BIGINT FK | owner |
| year | SMALLINT | calendar year |
| month | TINYINT | 1-12 |
| is_closed | BOOLEAN | no edits when true |
| notes | TEXT nullable | optional month note |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

Constraint:

- unique per `user_id + year + month`

### 8.4 `month_balances`

| Column | Type | Notes |
| --- | --- | --- |
| id | BIGINT PK | |
| month_id | BIGINT FK | month |
| account_id | BIGINT FK | account |
| starting_balance | DECIMAL(15,2) | opening amount |
| actual_balance | DECIMAL(15,2) nullable | counted amount at review time |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

Constraint:

- unique per `month_id + account_id`

### 8.5 `transactions`

| Column | Type | Notes |
| --- | --- | --- |
| id | BIGINT PK | |
| month_id | BIGINT FK | belongs to month |
| user_id | BIGINT FK | owner |
| date | DATE | transaction date |
| purpose | TEXT | user-entered description |
| note | TEXT nullable | extra detail |
| type | ENUM | `expense`, `income`, `transfer` |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### 8.6 `transaction_lines`

| Column | Type | Notes |
| --- | --- | --- |
| id | BIGINT PK | |
| transaction_id | BIGINT FK | parent transaction |
| account_id | BIGINT FK | affected account |
| amount_in | DECIMAL(15,2) nullable | positive inflow |
| amount_out | DECIMAL(15,2) nullable | positive outflow |
| fee | DECIMAL(15,2) nullable | charge applied to same account |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### 8.7 `categories`

| Column | Type | Notes |
| --- | --- | --- |
| id | BIGINT PK | |
| user_id | BIGINT FK | owner |
| name | VARCHAR(100) | category name |
| color | VARCHAR(7) | badge color |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### 8.8 `category_transaction`

Pivot table between transactions and categories.

### 8.9 `fixed_costs`

| Column | Type | Notes |
| --- | --- | --- |
| id | BIGINT PK | |
| user_id | BIGINT FK | owner |
| account_id | BIGINT FK | default paying account |
| name | VARCHAR(255) | recurring label |
| amount | DECIMAL(15,2) | default amount |
| day_of_month | TINYINT | expected day |
| is_active | BOOLEAN | |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

## 9. Balance Calculation Rules

### 9.1 Remaining Balance

For one account in one month:

`remaining = starting_balance + total_in - total_out - total_fee`

### 9.2 Transfer Handling

- transfer out reduces the source account
- transfer in increases the destination account
- transfer itself does not create or destroy value
- fee reduces value and is treated as expense on the charged account

### 9.3 Reconciliation Difference

`difference = actual_balance - computed_remaining_balance`

### 9.4 Source of Truth

- transaction history is the source of truth for computed balances
- actual balances are stored only for reconciliation, not as replacement for ledger math

## 10. API Plan

All API routes are under `/api` and protected by `auth:sanctum` except auth entry points.

### 10.1 Authentication

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/sanctum/csrf-cookie` | initialize Sanctum |
| POST | `/api/auth/login` | login |
| POST | `/api/auth/logout` | logout |
| GET | `/api/auth/user` | current user |

### 10.2 Accounts

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/api/accounts` | list accounts |
| POST | `/api/accounts` | create account |
| GET | `/api/accounts/{id}` | account detail |
| PUT | `/api/accounts/{id}` | update account |
| DELETE | `/api/accounts/{id}` | delete if no history |
| PATCH | `/api/accounts/{id}/toggle` | activate/deactivate |
| PATCH | `/api/accounts/reorder` | save display order |

### 10.3 Months

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/api/months` | list months |
| POST | `/api/months` | open month |
| GET | `/api/months/{id}` | month detail |
| GET | `/api/months/{id}/balances` | month balances |
| PUT | `/api/months/{id}/balances` | save starting balances |
| GET | `/api/months/{id}/summary` | monthly summary |
| PUT | `/api/months/{id}/reconcile` | save actual balances |
| POST | `/api/months/{id}/close` | close month |

### 10.4 Transactions

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/api/transactions?month_id=` | list transactions |
| POST | `/api/transactions` | create transaction |
| GET | `/api/transactions/{id}` | transaction detail |
| PUT | `/api/transactions/{id}` | update transaction |
| DELETE | `/api/transactions/{id}` | delete transaction |

### 10.5 Categories

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/api/categories` | list categories |
| POST | `/api/categories` | create category |
| PUT | `/api/categories/{id}` | update category |
| DELETE | `/api/categories/{id}` | delete category |

### 10.6 Fixed Costs

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/api/fixed-costs` | list fixed costs |
| POST | `/api/fixed-costs` | create fixed cost |
| PUT | `/api/fixed-costs/{id}` | update fixed cost |
| DELETE | `/api/fixed-costs/{id}` | delete fixed cost |

### 10.7 Dashboard

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/api/dashboard` | balances, monthly summary, recent transactions |

## 11. Frontend Plan

### 11.1 Stores

`useAuthStore`

- user
- isAuthenticated
- login
- logout
- fetchUser

`useAccountsStore`

- accounts
- fetchAccounts
- createAccount
- updateAccount
- deleteAccount
- reorderAccounts
- toggleActive

`useMonthsStore`

- months
- currentMonth
- balances
- fetchMonths
- openMonth
- fetchBalances
- saveBalances
- fetchSummary
- reconcileMonth
- closeMonth

`useTransactionsStore`

- transactions
- loading
- fetchTransactions
- createTransaction
- updateTransaction
- deleteTransaction
- recentPurposes

`useCategoriesStore`

- categories
- fetchCategories
- createCategory
- updateCategory
- deleteCategory

### 11.2 Pages

| Route | Purpose |
| --- | --- |
| `/` | dashboard |
| `/login` | login |
| `/months` | month list |
| `/months/[id]` | monthly ledger |
| `/months/[id]/setup` | month initialization |
| `/transactions/new` | add transaction |
| `/transactions/[id]/edit` | edit transaction |
| `/accounts` | manage accounts |
| `/categories` | manage categories |
| `/fixed-costs` | manage fixed costs |
| `/reports` | reports |
| `/settings` | app settings |

### 11.3 Main Components

- `AppHeader.vue`
- `AccountBalancesBar.vue`
- `LedgerTable.vue`
- `LedgerRow.vue`
- `LedgerSummaryFooter.vue`
- `TransactionForm.vue`
- `TransactionLineRow.vue`
- `TransferForm.vue`
- `BalanceCard.vue`
- `NetWorthCard.vue`
- `RecentTransactions.vue`
- `SpendingChart.vue`
- `ReconciliationTable.vue`
- `CurrencyInput.vue`
- `CategoryBadge.vue`
- `MonthPicker.vue`
- `ConfirmDialog.vue`

### 11.4 UX Requirements

- mobile-first responsive layout
- fast entry flow with minimal taps/clicks
- keyboard-friendly form behavior
- consistent account colors across the app
- summary footer that feels familiar to spreadsheet usage
- confirmation for destructive actions

## 12. Development Phases

### Phase 1: Backend Foundation

- Laravel project setup
- database migrations
- default account seeder
- models and relationships
- form requests
- API resources
- Sanctum auth
- account, month, and transaction controllers
- summary and dashboard endpoints

### Phase 2: Frontend Foundation

- Nuxt setup
- Pinia and validation setup
- central API composable
- auth flow
- account management page
- month list and month setup

### Phase 3: Ledger and Transactions

- transaction form
- split-source entry
- transfer flow
- running balance logic
- ledger view
- inline edit/delete
- quick-add entry

### Phase 4: Dashboard and Reconciliation

- dashboard widgets
- monthly summary footer
- reconciliation entry and difference view
- recent transaction actions

### Phase 5: Categories, Filtering, Reports

- category tagging
- ledger filters
- account drill-down
- charts and comparisons
- fixed cost review

### Phase 6: Polish

- responsive refinement
- empty states
- loading states
- validation and error feedback
- close-month rules
- export if included in final V1 scope

## 13. Key Design Decisions

| Decision | Reason |
| --- | --- |
| Transactions use parent plus lines | supports split payment and transfers cleanly |
| Running balances are computed, not stored | prevents sync bugs after edit/delete |
| Reconciliation is stored separately | preserves audit trail without corrupting ledger math |
| Month is the main organizational unit | matches the existing workflow |
| Accounts are fully dynamic | new payment sources should not require code changes |
| Closed months become read-only | protects historical accuracy |

## 14. Environment Notes

During local development:

- Laravel API runs on port `8000`
- Nuxt frontend runs on port `3000`
- CORS must allow the frontend origin
- Sanctum must be configured for stateful SPA authentication

Suggested environment values:

```env
SESSION_DOMAIN=localhost
SANCTUM_STATEFUL_DOMAINS=localhost:3000
FRONTEND_URL=http://localhost:3000
```

## 15. Document Status

This document is the working development baseline for the expense tracker project.

If scope changes later, this file should be updated before implementation begins for that area.
