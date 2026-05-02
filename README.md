# Expense Tracker API

Laravel 13 backend API for the Expense Tracker application. Provides RESTful endpoints for managing accounts, transactions, months, categories, and fixed costs with Laravel Sanctum authentication.

## Features

### Core Resources
- **Accounts**: Manage cash, MFS, and bank accounts with color coding
- **Months**: Monthly financial periods with opening/closing balance tracking
- **Transactions**: Expense, income, and transfer recording with multi-line support
- **Categories**: Transaction categorization with color badges
- **Fixed Costs**: Recurring monthly expense tracking
- **Reconciliation**: Compare computed vs actual balances

### Security
- **Authentication**: Laravel Sanctum with cookie-based sessions
- **Authorization**: User-scoped resources with ownership validation
- **Validation**: Request validation for all endpoints
- **Protection**: Closed month modification prevention

## Tech Stack

- **Framework**: Laravel 13
- **PHP**: 8.2+
- **Database**: MySQL 8+
- **Authentication**: Laravel Sanctum
- **Testing**: PHPUnit

## Installation

```bash
# Clone and navigate to project
cd Exp-Backend

# Install dependencies
composer install

# Configure environment
cp .env.example .env
# Edit .env with your database credentials

# Generate application key
php artisan key:generate

# Run migrations
php artisan migrate

# Seed default data (creates test user and default accounts)
php artisan db:seed

# Start development server
php artisan serve
```

## API Endpoints

### Authentication
```
POST /api/login          # Login with credentials
POST /api/logout         # Logout current user
GET  /api/user           # Get current user
```

### Accounts
```
GET    /api/accounts              # List all accounts
POST   /api/accounts              # Create account
GET    /api/accounts/{id}         # Get account details
PUT    /api/accounts/{id}         # Update account
DELETE /api/accounts/{id}         # Delete account
PATCH  /api/accounts/{id}/toggle  # Toggle active status
PATCH  /api/accounts/reorder      # Reorder accounts
```

### Months
```
GET    /api/months                # List all months
POST   /api/months                # Create month
GET    /api/months/{id}           # Get month details
GET    /api/months/{id}/balances  # Get month balances
PUT    /api/months/{id}/balances  # Save starting balances
GET    /api/months/{id}/summary   # Get monthly summary
PUT    /api/months/{id}/reconcile # Save reconciliation
POST   /api/months/{id}/close     # Close month
```

### Transactions
```
GET    /api/transactions          # List transactions
POST   /api/transactions          # Create transaction
GET    /api/transactions/{id}     # Get transaction details
PUT    /api/transactions/{id}     # Update transaction
DELETE /api/transactions/{id}     # Delete transaction
```

### Categories
```
GET    /api/categories            # List categories
POST   /api/categories            # Create category
PUT    /api/categories/{id}       # Update category
DELETE /api/categories/{id}       # Delete category
```

### Fixed Costs
```
GET    /api/fixed-costs           # List fixed costs
POST   /api/fixed-costs           # Create fixed cost
PUT    /api/fixed-costs/{id}      # Update fixed cost
DELETE /api/fixed-costs/{id}      # Delete fixed cost
```

### Dashboard
```
GET    /api/dashboard             # Get dashboard data
```

## Testing

```bash
# Run all tests
php artisan test

# Run specific test suite
php artisan test --filter=AccountApiTest
php artisan test --filter=TransactionApiTest
php artisan test --filter=PasswordResetTest

# Run with coverage
php artisan test --coverage
```

## Database Schema

### Key Tables
- `users` - Application users
- `accounts` - Financial accounts (cash, mfs, bank)
- `months` - Monthly periods with open/closed status
- `month_balances` - Starting and actual balances per month/account
- `transactions` - Transaction headers (date, purpose, type)
- `transaction_lines` - Transaction detail lines (amounts, fees)
- `categories` - Transaction categories
- `category_transaction` - Category assignment pivot
- `fixed_costs` - Recurring monthly expenses

## Configuration

### CORS (for frontend connection)
```env
FRONTEND_URL=http://localhost:3000
SANCTUM_STATEFUL_DOMAINS=localhost:3000
SESSION_DOMAIN=localhost
```

### Default Accounts (Seeded)
- Cash
- Bkash (MFS)
- Nogod (MFS)
- Sonali (Bank)
- MTB (Bank)
- IFIC (Bank)

## Documentation

- `doc/Development_plan.md` - Product requirements and data model
- `doc/Completed_Features.md` - Detailed feature documentation
- `doc/Tasks_list.md` - Development checklist

## License

MIT License
