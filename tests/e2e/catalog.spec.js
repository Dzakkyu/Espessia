import { test, expect } from '@playwright/test';

test('seller can open catalog and create a topping', async ({ page }) => {
  await page.goto('/login');
  await page.locator('#email').fill('admin@espessia.com');
  await page.locator('#password').fill('admin123');
  await page.locator('#authSubmit').click();
  await page.waitForURL(/\/admin\/dashboard|\/$/);

  await page.goto('/admin/dashboard');
  await page.getByRole('button', { name: '✨ Topping & Saus' }).click();
  await page.waitForTimeout(500);

  await page.getByRole('button', { name: '+ Tambah topping' }).click();
  await page.locator('#itemName').fill('Browser Test Topping');
  await page.locator('#itemPrice').fill('1500');
  await page.locator('#itemCategory').selectOption('topping');
  const [response] = await Promise.all([
    page.waitForResponse(r => r.url().includes('/api/admin/toppings')),
    page.getByRole('button', { name: 'Simpan' }).click(),
  ]);
  expect(response.status()).toBe(201);
  await response.text();
  await page.waitForTimeout(500);
  await expect(page.locator('#toast')).toContainText('Item disimpan');

  await expect(page.getByText('Browser Test Topping', { exact: true }).first()).toBeVisible();
});
