import { test, expect } from '@playwright/test'

test.describe('Transactions', () => {
  test.beforeEach(async ({ page }) => {
    // Login before each test
    await page.goto('/login')
    await page.getByLabel('Email').fill('test@example.com')
    await page.getByLabel('Password').fill('password')
    await page.getByRole('button', { name: 'Sign in' }).click()
    await expect(page).toHaveURL('/')
  })

  test('should navigate to add transaction page', async ({ page }) => {
    await page.goto('/transactions/new')

    await expect(page.getByRole('heading', { name: 'New Transaction' })).toBeVisible()
    await expect(page.getByLabel('Purpose')).toBeVisible()
    await expect(page.getByLabel('Date')).toBeVisible()
  })

  test('should create expense transaction', async ({ page }) => {
    await page.goto('/transactions/new')

    // Fill form
    await page.getByLabel('Purpose').fill('Grocery Shopping')
    await page.getByLabel('Note').fill('Weekly groceries')

    // Select month (assuming there's an open month)
    await page.getByLabel('Month').selectOption({ index: 0 })

    // Select account
    await page.getByLabel('Account').selectOption({ index: 0 })

    // Enter amount
    await page.getByRole('spinbutton').first().fill('50.00')

    // Submit
    await page.getByRole('button', { name: 'Save Transaction' }).click()

    // Should redirect to dashboard
    await expect(page).toHaveURL('/')
    await expect(page.getByText('Transaction created successfully')).toBeVisible()
  })

  test('should show validation errors for incomplete form', async ({ page }) => {
    await page.goto('/transactions/new')

    await page.getByRole('button', { name: 'Save Transaction' }).click()

    await expect(page.getByText('Purpose is required')).toBeVisible()
  })

  test('should navigate to month ledger', async ({ page }) => {
    await page.goto('/months')

    // Click on first month
    await page.getByRole('link').first().click()

    await expect(page.getByRole('heading', { name: /Month Details|January|February|March|April|May|June|July|August|September|October|November|December/ })).toBeVisible()
  })

  test('should filter transactions by type', async ({ page }) => {
    await page.goto('/months')

    // Navigate to a month with transactions
    await page.getByRole('link').first().click()

    // Open filters
    await page.getByRole('button', { name: 'Filters' }).click()

    // Select expense filter
    await page.getByLabel('Type').selectOption('expense')

    // Apply filter
    await page.getByRole('button', { name: 'Apply' }).click()

    // Should show filtered results
    await expect(page.getByText('Expense')).toBeVisible()
  })

  test('should delete transaction', async ({ page }) => {
    await page.goto('/months')

    // Navigate to a month with transactions
    await page.getByRole('link').first().click()

    // Get initial transaction count
    const transactions = await page.locator('[data-testid="transaction"]').count()

    if (transactions > 0) {
      // Click delete on first transaction
      await page.getByRole('button', { name: 'Delete' }).first().click()

      // Confirm deletion
      await page.getByRole('button', { name: 'Confirm' }).click()

      // Should show success message
      await expect(page.getByText('Transaction deleted successfully')).toBeVisible()
    }
  })

  test('should edit existing transaction', async ({ page }) => {
    await page.goto('/months')

    // Navigate to a month with transactions
    await page.getByRole('link').first().click()

    // Check if edit button exists
    const editButton = page.getByRole('button', { name: 'Edit' }).first()

    if (await editButton.isVisible().catch(() => false)) {
      await editButton.click()

      // Should be on edit page
      await expect(page).toHaveURL(/\/transactions\/\d+\/edit/)
      await expect(page.getByRole('heading', { name: 'Edit Transaction' })).toBeVisible()

      // Update purpose
      await page.getByLabel('Purpose').fill('Updated Purpose')

      // Save
      await page.getByRole('button', { name: 'Update Transaction' }).click()

      // Should redirect back
      await expect(page.getByText('Transaction updated successfully')).toBeVisible()
    }
  })

  test('should use save and add another', async ({ page }) => {
    await page.goto('/transactions/new')

    // Fill form
    await page.getByLabel('Purpose').fill('Quick Entry 1')
    await page.getByLabel('Month').selectOption({ index: 0 })
    await page.getByLabel('Account').selectOption({ index: 0 })
    await page.getByRole('spinbutton').first().fill('25.00')

    // Click Save & Add Another
    await page.getByRole('button', { name: 'Save & Add Another' }).click()

    // Should stay on page and clear form
    await expect(page.getByLabel('Purpose')).toHaveValue('')

    // Should show success
    await expect(page.getByText('Transaction created successfully')).toBeVisible()
  })
})

test.describe('Transactions - Mobile', () => {
  test.beforeEach(async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 })

    // Login
    await page.goto('/login')
    await page.getByLabel('Email').fill('test@example.com')
    await page.getByLabel('Password').fill('password')
    await page.getByRole('button', { name: 'Sign in' }).click()
    await expect(page).toHaveURL('/')
  })

  test('should display transaction form on mobile', async ({ page }) => {
    await page.goto('/transactions/new')

    await expect(page.getByRole('heading', { name: 'New Transaction' })).toBeVisible()
    await expect(page.getByLabel('Purpose')).toBeVisible()
  })
})
