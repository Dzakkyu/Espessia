import { test, expect } from '@playwright/test';

test('seller can open freezer monitoring dashboard', async ({ page }) => {
  await page.goto('/login');
  await page.locator('#email').fill('admin@espessia.com');
  await page.locator('#password').fill('admin123');
  await page.locator('#authSubmit').click();
  await page.waitForURL(/\/admin\/dashboard|\/$/);

  await page.goto('/admin/dashboard');
  await page.getByRole('button', { name: 'Freezer Box' }).click();

  await expect(page.getByRole('heading', { name: 'Freezer Box' })).toBeVisible();
  await expect(page.getByText('Monitoring ESP32')).toBeVisible();
  await expect(page.getByText('Kontrol Peltier')).toBeVisible();
  await expect(page.locator('#freezerDeviceSelect')).toBeVisible();
});
