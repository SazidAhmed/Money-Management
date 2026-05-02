# Expense Tracker Tasks List

This file is the phase-by-phase execution checklist for development.

Use this together with `doc/Development_plan.md`.

## How to Use

- mark a task done only when implementation is complete and verified
- if a phase needs extra work, add the new task under that phase before starting it
- do not start a dependent task before its blocking task is complete

## Phase 1: Backend Foundation

### 1.1 Project Setup

- [x] Confirm Laravel 13 project structure and local environment
- [x] Configure `.env` for database, app URL, session, and Sanctum
- [x] Configure CORS for frontend development origin
- [x] Confirm database connection works

### 1.2 Database Design and Migrations

- [x] Review final schema from `Development_plan.md`
- [x] Create migration for `accounts`
- [x] Create migration for `months`
- [x] Create migration for `month_balances`
- [x] Create migration for `transactions`
- [x] Create migration for `transaction_lines`
- [x] Create migration for `categories`
- [x] Create migration for `category_transaction`
- [x] Create migration for `fixed_costs`
- [x] Add required indexes and unique constraints
- [x] Run migrations successfully

### 1.3 Seeders and Defaults

- [x] Create default account seeder
- [x] Seed initial accounts: Cash, Bkash, Nogod, Sonali, MTB, IFIC
- [x] Verify seed data order and account types

### 1.4 Models and Relationships

- [x] Create/update `Account` model
- [x] Create/update `Month` model
- [x] Create/update `MonthBalance` model
- [x] Create/update `Transaction` model
- [x] Create/update `TransactionLine` model
- [x] Create/update `Category` model
- [x] Create/update `FixedCost` model
- [x] Add all Eloquent relationships
- [x] Set fillable/casts for money, flags, and dates

### 1.5 Authentication

- [x] Install and configure Laravel Sanctum
- [x] Implement login endpoint
- [x] Implement logout endpoint
- [x] Implement current user endpoint
- [x] Verify SPA auth flow with cookies

### 1.6 Requests, Resources, Policies

- [x] Create form request for account create/update
- [x] Create form request for month open/setup/reconcile
- [x] Create form request for transaction create/update
- [x] Create form request for category create/update
- [x] Create form request for fixed cost create/update
- [x] Create API resources for account responses
- [x] Create API resources for month responses
- [x] Create API resources for transaction responses
- [x] Add policies or ownership checks for all user-owned records

### 1.7 Core Backend Endpoints

- [x] Implement account CRUD endpoints
- [x] Implement account reorder endpoint
- [x] Implement account activate/deactivate endpoint
- [x] Enforce "cannot delete account with history" rule
- [x] Implement month list endpoint
- [x] Implement month create/open endpoint
- [x] Implement month balances get/save endpoints
- [x] Implement month summary endpoint
- [x] Implement month reconcile endpoint
- [x] Implement month close endpoint
- [x] Implement transaction list endpoint
- [x] Implement transaction detail endpoint
- [x] Implement transaction create endpoint
- [x] Implement transaction update endpoint
- [x] Implement transaction delete endpoint
- [x] Implement dashboard endpoint

### 1.8 Backend Validation

- [x] Verify transaction create/update uses DB transaction wrapping
- [x] Verify split-source expense works correctly
- [x] Verify transfer transaction updates both source and destination
- [x] Verify fee handling reduces the correct account balance
- [x] Verify summary calculations match the planned rules
- [x] Verify reconciliation difference is returned correctly

## Phase 2: Frontend Foundation

### 2.1 Nuxt Setup

- [x] Confirm Nuxt 4 app structure
- [x] Install and configure Pinia
- [x] Install and configure validation libraries
- [x] Install day/date helpers
- [x] Install and configure shadcn-vue components needed first
- [x] Configure runtime API base URL

### 2.2 Shared Frontend Infrastructure

- [x] Create `useApi` composable
- [x] Add global auth/error handling in API layer
- [x] Create base app layout
- [x] Create header with navigation and month access
- [x] Create shared confirm dialog
- [x] Create shared currency input
- [x] Create shared month picker

### 2.3 Authentication UI

- [x] Create login page
- [x] Create auth store
- [x] Implement login action
- [x] Implement logout action
- [x] Implement fetch current user action
- [x] Add auth route middleware
- [x] Protect authenticated pages

### 2.4 Account Management UI

- [x] Create accounts page
- [x] Create accounts store
- [x] Implement accounts list fetch
- [x] Create account form
- [x] Implement create account flow
- [x] Implement update account flow
- [x] Implement deactivate/reactivate flow
- [x] Implement reorder UI and save flow
- [x] Show account colors and types clearly

### 2.5 Month Management UI

- [x] Create months list page
- [x] Create months store
- [x] Implement month list fetch
- [x] Implement month open flow
- [x] Prompt user to initialize current month when missing
- [x] Create month setup page
- [x] Prefill balances from previous month
- [x] Allow manual override before save
- [x] Save month starting balances

## Phase 3: Ledger and Transactions

### 3.1 Transaction State and Types

- [x] Create transactions store
- [x] Add fetch transactions action
- [x] Add create transaction action
- [x] Add update transaction action
- [x] Add delete transaction action
- [x] Add recent purpose suggestion getter/source

### 3.2 Transaction Entry UI

- [x] Create add transaction page
- [x] Create edit transaction page
- [x] Build main transaction form
- [x] Default transaction date to today
- [x] Add purpose field with recent autocomplete
- [x] Add note field
- [x] Add transaction type selector
- [x] Add dynamic transaction lines UI
- [x] Add account selector in each line
- [x] Add amount-in / amount-out handling
- [x] Add fee input and/or auto-calc support

### 3.3 Expense, Income, and Transfer Flows

- [x] Implement simple expense flow
- [x] Implement income flow
- [x] Implement split-source expense flow
- [x] Implement transfer flow
- [x] Implement transfer-to-cash flow
- [x] Show clear source and destination labels for transfers
- [x] Validate total transaction structure before submit

### 3.4 Ledger UI

- [x] Create monthly ledger page
- [x] Build ledger table
- [x] Build ledger row component
- [x] Sort/group ledger rows by date
- [x] Show running balances per relevant account
- [x] Add quick edit action on rows
- [x] Add quick delete action on rows
- [x] Add read-only behavior for closed months

### 3.5 Running Balance and Summary Footer

- [x] Implement running balance composable
- [x] Verify balance updates after create/edit/delete
- [x] Build monthly summary footer
- [x] Show starting totals in footer
- [x] Show incoming totals in footer
- [x] Show outgoing totals in footer
- [x] Show transfer totals in footer
- [x] Show remaining balances in footer
- [x] Show actual balance and difference where available

### 3.6 Fast Entry Behavior

- [x] Implement submit-and-reset quick-add flow
- [x] Keep focus on primary input after save when appropriate
- [x] Verify keyboard-friendly form navigation

## Phase 4: Dashboard and Reconciliation

### 4.1 Dashboard Data

- [x] Connect dashboard endpoint to frontend
- [x] Define dashboard data structure in store/composable
- [x] Handle empty month/dashboard state

### 4.2 Dashboard UI

- [x] Create dashboard page
- [x] Show live balance card for each account
- [x] Show total balance widget
- [x] Show this month totals widget
- [x] Show today's spending summary
- [x] Show recent transactions list
- [x] Add always-visible or sticky quick-add action

### 4.3 Reconciliation

- [x] Create reconciliation table/component
- [x] Fetch current month computed balances for reconciliation
- [x] Add actual balance input per account
- [x] Show difference per account
- [x] Save reconciliation data
- [x] Show reconciliation values in ledger footer and/or month summary

### 4.4 Month Closing

- [x] Add close month action in UI
- [x] Confirm close-month action before submit
- [x] Lock editing after close
- [x] Verify historical month remains readable

## Phase 5: Categories, Filtering, Reports

### 5.1 Categories

- [x] Create categories page
- [x] Create categories store
- [x] Implement category CRUD flows
- [x] Add category assignment in transaction form
- [x] Display category badges in ledger/detail views

### 5.2 Ledger Filtering and Search

- [x] Add filter by account
- [x] Add filter by transaction type
- [x] Add filter by date range
- [x] Add filter by category
- [x] Add search by purpose text
- [x] Preserve filter state while browsing month data

### 5.3 Account Drill-Down

- [x] Add single-account monthly drill-down view
- [x] Show account-specific running balance history
- [x] Keep drill-down consistent with spreadsheet mental model

### 5.4 Reports

- [x] Create reports page
- [x] Add monthly income vs expense summary
- [x] Add per-account totals view
- [x] Add daily spending chart
- [x] Add account share chart
- [x] Add per-account balance trend chart
- [x] Add month-over-month comparison view

### 5.5 Fixed Costs

- [x] Create fixed costs page
- [x] Create fixed costs CRUD flows
- [x] Show active fixed costs for current month
- [x] Show which fixed costs are not yet recorded this month

## Phase 6: Polish and Release Readiness

### 6.1 UX and Responsiveness

- [x] Review all main screens on desktop
- [x] Review all main screens on mobile
- [x] Improve spacing, overflow, and table behavior
- [x] Verify account colors stay consistent everywhere

### 6.2 Error Handling and Empty States

- [x] Add empty state for no months
- [x] Add empty state for no accounts
- [x] Add empty state for no transactions
- [x] Add loading states for list and form actions
- [x] Add clear validation messages
- [x] Add general request error feedback

### 6.3 Data Integrity Checks

- [x] Verify month setup cannot duplicate an existing month
- [x] Verify closed month cannot be modified
- [x] Verify deleted accounts with history are blocked
- [x] Verify transaction edits keep balances correct
- [x] Verify reconciliation does not overwrite computed ledger logic

### 6.4 Optional V1 Completion Tasks

- [x] Add CSV export if kept in final V1 scope
- [x] Add dark mode if kept in final V1 scope
- [x] Add fixed-cost dashboard reminders if kept in final V1 scope

### 6.5 Final Review

- [x] Review implementation against `Development_plan.md`
- [x] Update `Completed_Features.md`
- [x] Record any deferred items for later phases

## Phase 11: Testing Infrastructure

### 11.1 Unit Test Setup

- [x] Install and configure Vitest
- [x] Install @vue/test-utils for component testing
- [x] Install happy-dom for DOM simulation
- [x] Create vitest.config.ts with proper configuration
- [x] Add test scripts to package.json

### 11.2 Store Unit Tests

- [x] Create auth store tests (state, login, logout, persistence)
- [x] Create accounts store tests (CRUD, getters, reorder)
- [x] Create transactions store tests (CRUD, grouping, retry logic)
- [x] Mock API calls and toast notifications
- [x] Test error handling scenarios

### 11.3 E2E Test Setup

- [x] Install and configure Playwright
- [x] Create playwright.config.ts with browsers and devices
- [x] Configure web server auto-start
- [x] Add E2E test scripts to package.json

### 11.4 E2E Tests

- [x] Create authentication flow tests
- [x] Create transaction CRUD tests
- [x] Create mobile responsive tests
- [x] Test form validation and error handling

### 11.5 API Integration Tests

- [x] Create AccountApiTest.php with full coverage
- [x] Create TransactionApiTest.php with full coverage
- [x] Test authorization and ownership protection
- [x] Test validation errors
- [x] Test closed month protection

## Phase 12: Documentation & Project Completion

### 12.1 Frontend Documentation

- [x] Create comprehensive README.md
- [x] Document all features and tech stack
- [x] Add setup and installation instructions
- [x] Add testing commands
- [x] Add deployment guidelines
- [x] Create .env.example file

### 12.2 Backend Documentation

- [x] Create API-focused README.md
- [x] Document all API endpoints
- [x] Add installation instructions
- [x] Add testing commands
- [x] Document database schema

### 12.3 Project Completion

- [x] Update Completed_Features.md with all phases
- [x] Update Tasks_list.md with all tasks
- [x] Verify all files are properly created
- [x] Create project statistics summary
