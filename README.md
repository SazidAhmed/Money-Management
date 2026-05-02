# Expense Tracker

A comprehensive personal finance management application for tracking expenses, income, and transfers across multiple accounts with monthly organization.

## Features

### Core Functionality
- **Multi-Account Support**: Manage cash, MFS (Bkash, Nogod), and bank accounts
- **Monthly Organization**: Track finances month-by-month with opening/closing balances
- **Transaction Management**: Record expenses, income, and transfers with split-source support
- **Category Tracking**: Assign categories to transactions for better insights
- **Fixed Costs**: Track recurring monthly expenses
- **Reconciliation**: Compare computed balances with actual counted amounts
- **Dashboard**: Real-time balance overview and spending summary

### Advanced Features
- **Reports & Analytics**: Daily spending charts, category breakdown, account share visualization
- **Month-over-Month Comparison**: Compare financial performance across months
- **Ledger Filtering**: Filter by account, type, category, and search text
- **Account Drill-Down**: View transaction history per account with running balance
- **Dark Mode Support**: Comfortable viewing in any lighting condition
- **Mobile Responsive**: Optimized for desktop and mobile devices

## Tech Stack

- **Frontend**: Nuxt 4, Vue 3, TypeScript, Pinia, Tailwind CSS, shadcn-vue
- **Backend**: Laravel 13, PHP 8.2, MySQL
- **Authentication**: Laravel Sanctum with cookie-based sessions
- **Testing**: Vitest (unit), Playwright (E2E), PHPUnit (API)

## Project Structure

```
app/
├── pages/              # Application routes
├── stores/             # Pinia state management
├── components/         # Vue components
├── composables/        # Reusable logic
├── layouts/            # Page layouts
├── middleware/         # Route middleware
└── tests/              # Test suites
```

## Setup

### Prerequisites
- Node.js 18+ 
- PHP 8.2+
- MySQL 8+
- Composer

### Frontend Setup

```bash
# Install dependencies
npm install

# Configure environment
copy .env.example .env
# Edit .env and set API_BASE_URL=http://localhost:8000

# Start development server
npm run dev
```

### Backend Setup

```bash
# Navigate to backend directory
cd ../Exp-Backend

# Install dependencies
composer install

# Configure environment
copy .env.example .env
# Edit .env with database credentials

# Generate app key
php artisan key:generate

# Run migrations and seeders
php artisan migrate --seed

# Start development server
php artisan serve
```

## Development

### Available Scripts

```bash
# Development
npm run dev              # Start dev server
npm run build            # Build for production
npm run preview          # Preview production build

# Testing
npm run test             # Run unit tests (watch mode)
npm run test:unit        # Run unit tests (once)
npm run test:e2e         # Run E2E tests
npm run test:e2e:ui      # Run E2E tests with UI

# Code Quality
npm run lint             # Run ESLint
npm run type-check       # Run TypeScript checks
```

### Backend Testing

```bash
cd ../Exp-Backend

# Run all tests
php artisan test

# Run specific test suite
php artisan test --filter=AccountApiTest
php artisan test --filter=TransactionApiTest
```

## API Configuration

The frontend connects to the Laravel backend API. Default configuration:

```env
# Frontend .env
API_BASE_URL=http://localhost:8000

# Backend .env (CORS)
FRONTEND_URL=http://localhost:3000
SANCTUM_STATEFUL_DOMAINS=localhost:3000
```

## Testing

### Unit Tests (Vitest)
Tests for Pinia stores covering state management, actions, and error handling.

```bash
npm run test:unit
```

### E2E Tests (Playwright)
Browser automation tests covering authentication flows and transaction CRUD.

```bash
# Install browsers (first time)
npx playwright install

# Run tests
npm run test:e2e

# Run with UI for debugging
npm run test:e2e:ui
```

### API Tests (PHPUnit)
Backend integration tests with database assertions.

```bash
cd ../Exp-Backend
php artisan test
```

## Deployment

### Frontend (Static Hosting)
```bash
npm run generate
# Deploy .output/public to Netlify/Vercel
```

### Backend (VPS/Shared Hosting)
```bash
composer install --optimize-autoloader --no-dev
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Documentation

- `DEVELOPMENT_PLAN.md` - Product requirements and architecture
- `doc/Completed_Features.md` - Detailed feature documentation
- `doc/Tasks_list.md` - Development checklist

## License

MIT License - feel free to use this project for personal or commercial purposes.
